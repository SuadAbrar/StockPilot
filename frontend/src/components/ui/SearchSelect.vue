<script setup lang="ts">
import { computed, onBeforeUnmount, ref, watch } from 'vue'

export interface SelectOption {
  id: number
  label: string
  description?: string
}

const props = withDefaults(defineProps<{
  modelValue?: number
  load: (search: string, page: number) => Promise<{ options: SelectOption[]; hasMore: boolean }>
  resolve?: (id: number) => Promise<SelectOption>
  placeholder?: string
  required?: boolean
  invalid?: boolean
  allowClear?: boolean
  ariaLabel?: string
}>(), { placeholder: 'Search…', allowClear: true })

const emit = defineEmits<{
  'update:modelValue': [value: number | undefined]
  select: [option: SelectOption | null]
}>()
const search = ref('')
const selected = ref<SelectOption | null>(null)
const options = ref<SelectOption[]>([])
const open = ref(false)
const loading = ref(false)
const error = ref('')
const page = ref(1)
const hasMore = ref(false)
const highlighted = ref(-1)
const input = ref<HTMLInputElement | null>(null)
const listId = 'select-' + Math.random().toString(36).slice(2)
let timer: ReturnType<typeof setTimeout> | undefined
let request = 0
const display = computed(() => open.value ? search.value : selected.value?.label ?? '')

async function fetchOptions(nextPage = 1): Promise<void> {
  const current = ++request
  loading.value = true
  error.value = ''
  try {
    const result = await props.load(search.value, nextPage)
    if (current !== request) return
    options.value = nextPage === 1 ? result.options : [...options.value, ...result.options]
    page.value = nextPage
    hasMore.value = result.hasMore
    highlighted.value = -1
  } catch {
    if (current === request) error.value = 'Options could not be loaded. Try searching again.'
  } finally {
    if (current === request) loading.value = false
  }
}
function show(): void {
  if (open.value) return
  open.value = true
  search.value = ''
  void fetchOptions()
}
function choose(option: SelectOption | null): void {
  selected.value = option
  emit('update:modelValue', option?.id)
  emit('select', option)
  open.value = false
  search.value = ''
}
function onInput(event: Event): void {
  search.value = (event.target as HTMLInputElement).value
  open.value = true
  ++request
  options.value = []
  highlighted.value = -1
  loading.value = true
  clearTimeout(timer)
  timer = setTimeout(() => void fetchOptions(), 250)
}
function onKeydown(event: KeyboardEvent): void {
  if (event.key === 'Escape') { open.value = false; return }
  if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
    event.preventDefault()
    if (!open.value) show()
    const delta = event.key === 'ArrowDown' ? 1 : -1
    highlighted.value = Math.max(0, Math.min(options.value.length - 1, highlighted.value + delta))
  } else if (event.key === 'Enter' && open.value) {
    event.preventDefault()
    const option = options.value[highlighted.value]
    if (option) choose(option)
  }
}
function onFocusOut(event: FocusEvent): void {
  const root = event.currentTarget as HTMLElement
  if (!root.contains(event.relatedTarget as Node | null)) open.value = false
}
watch(() => props.modelValue, async (id) => {
  if (!id) { selected.value = null; return }
  if (selected.value?.id === id) return
  const existing = options.value.find((option) => option.id === id)
  if (existing) { selected.value = existing; emit('select', existing); return }
  if (props.resolve) {
    try {
      const option = await props.resolve(id)
      if (props.modelValue === id) { selected.value = option; emit('select', option) }
    } catch { /* The selection can be searched again. */ }
  }
}, { immediate: true })
onBeforeUnmount(() => { clearTimeout(timer); ++request })
</script>

<template>
  <div class="search-select" @focusout="onFocusOut">
    <div class="search-select__field">
      <input ref="input" class="ui-input" :value="display" :placeholder="placeholder"
        role="combobox" :aria-label="ariaLabel" aria-autocomplete="list" :aria-expanded="open" :aria-controls="listId"
        :aria-activedescendant="highlighted >= 0 && open ? listId + '-' + highlighted : undefined"
        :aria-required="required" :aria-invalid="invalid" autocomplete="off"
        @focus="show" @click="show" @input="onInput" @keydown="onKeydown" />
      <button v-if="selected && allowClear" class="search-select__clear" type="button" aria-label="Clear selection" @click="choose(null)">×</button>
    </div>
    <div v-if="open" class="search-select__popup">
      <div :id="listId" role="listbox">
        <button v-for="(option, index) in options" :id="listId + '-' + index" :key="option.id"
          type="button" role="option" tabindex="-1" :aria-selected="option.id === modelValue"
          class="search-select__option" :class="{ 'search-select__option--active': index === highlighted }"
          @mousedown.prevent @click="choose(option)">
          <span>{{ option.label }}</span><small v-if="option.description">{{ option.description }}</small>
        </button>
      </div>
      <p v-if="loading || error || !options.length" class="search-select__message">{{ loading ? 'Searching…' : error || 'No matching results' }}</p>
      <button v-if="hasMore && !loading" type="button" class="search-select__more" @mousedown.prevent @click="fetchOptions(page + 1)">Load more</button>
    </div>
  </div>
</template>

<style scoped>
.search-select { position: relative; min-width: 0; width: 100%; font-weight: 400; }
.search-select__field { position: relative; }
.search-select__field input { padding-right: 36px; }
.search-select__clear { position: absolute; right: 8px; top: 50%; transform: translateY(-50%); border: 0; background: transparent; color: var(--color-muted); }
.search-select__popup { position: absolute; z-index: 20; top: calc(100% + 4px); left: 0; right: 0; max-height: 260px; overflow-y: auto; border: 1px solid var(--color-line); border-radius: var(--radius-md); background: var(--color-white); box-shadow: var(--shadow-elevated); }
.search-select__option, .search-select__more { display: grid; width: 100%; padding: 9px 12px; border: 0; background: transparent; color: var(--color-ink); text-align: left; }
.search-select__option:hover, .search-select__option--active, .search-select__more:hover { background: var(--color-pale); }
.search-select__option small, .search-select__message { color: var(--color-muted); font-size: var(--text-caption); }
.search-select__message { padding: 8px 12px; margin: 0; }
.search-select__more { color: var(--color-emerald); }
</style>
