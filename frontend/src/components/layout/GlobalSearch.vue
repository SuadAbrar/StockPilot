<script setup lang="ts">
import { computed, nextTick, onMounted, onUnmounted, ref, watch } from 'vue'
import { useRouter } from 'vue-router'
import WorkspaceDialog from '@/components/ui/WorkspaceDialog.vue'
import AppIcon from '@/components/layout/AppIcon.vue'
import { productService } from '@/services/productService'
import { batchService } from '@/services/batchService'
import { supplierService } from '@/services/supplierService'
import { categoryService } from '@/services/categoryService'
import { useAuthStore } from '@/stores/auth'

type Result = { label: string; detail?: string; path: string }
type Group = { label: string; results: Result[] }
const router = useRouter()
const auth = useAuthStore()
const open = ref(false)
const query = ref('')
const input = ref<HTMLInputElement | null>(null)
const results = ref<Group[]>([])
const loading = ref(false)
const message = ref('')
const active = ref(0)
let request = 0
let timer: ReturnType<typeof setTimeout> | undefined

const pages = computed<Result[]>(() => router.getRoutes()
  .filter((route) => {
    if (!route.name || typeof route.meta.title !== 'string') return false
    if (route.meta.public || route.name === 'unauthorized' || route.name === 'not-found') return false
    if (route.path.includes(':') || route.path === '/reports') return false

    const required = route.meta.permissions ?? []

    return required.length === 0 || auth.satisfies(required, route.meta.permissionMode ?? 'all')
  })
  .map((route) => ({
    label: String(route.meta.title),
    path: route.path,
    detail: `${String(route.meta.section ?? '')}${route.meta.planned ? ' · Planned' : ''}`,
  })))

const groups = computed<Group[]>(() => {
  const term = query.value.trim().toLowerCase()
  const matchingPages = pages.value.filter((page) => !term || (page.label + ' ' + page.detail).toLowerCase().includes(term))
  return [...(matchingPages.length ? [{ label: 'Pages', results: matchingPages }] : []), ...results.value]
})
const flat = computed(() => groups.value.flatMap((group) => group.results))

async function search(term: string, current: number) {
  const canViewProducts = auth.can('products.view')
  const canViewBatches = auth.can('batches.view')
  const canViewSuppliers = auth.can('suppliers.view')
  const canViewCategories = auth.can('categories.view') && canViewProducts

  const [products, batches, suppliers, categories] = await Promise.allSettled([
    canViewProducts ? productService.getProducts({ search: term, page: 1, per_page: 8 }) : Promise.resolve(null),
    canViewBatches ? batchService.getBatches({ search: term, page: 1, per_page: 8 }) : Promise.resolve(null),
    canViewSuppliers ? supplierService.getSuppliers({ search: term, page: 1, per_page: 8 }) : Promise.resolve(null),
    canViewCategories ? categoryService.getCategories() : Promise.resolve(null),
  ])
  if (current !== request) return
  const next: Group[] = []
  if (products.status === 'fulfilled' && products.value) next.push({ label: 'Products', results: products.value.data.map((p) => ({ label: p.name, detail: p.sku, path: '/products/' + p.id })) })
  if (batches.status === 'fulfilled' && batches.value) next.push({ label: 'Batches', results: batches.value.data.map((b) => ({ label: b.batch_number, detail: b.product?.name, path: '/batches?search=' + encodeURIComponent(b.batch_number) })) })
  if (suppliers.status === 'fulfilled' && suppliers.value) next.push({ label: 'Suppliers', results: suppliers.value.data.map((s) => ({ label: s.name, detail: s.contact_person ?? undefined, path: '/suppliers/' + s.id })) })
  if (categories.status === 'fulfilled' && categories.value) next.push({ label: 'Categories', results: categories.value.filter((c) => c.name.toLowerCase().includes(term.toLowerCase())).map((c) => ({ label: c.name, path: '/products?category_id=' + c.id })) })
  message.value = [products, batches, suppliers, categories].some((r) => r.status === 'rejected') ? 'Some results could not be loaded.' : ''
  results.value = next.filter((group) => group.results.length)
  loading.value = false
}
watch([open, query], () => {
  clearTimeout(timer)
  const current = ++request
  results.value = []
  active.value = 0
  message.value = ''
  loading.value = false
  const term = query.value.trim()
  if (!open.value || term.length < 2) return
  loading.value = true
  timer = setTimeout(() => void search(term, current), 250)
})
function show() { query.value = ''; open.value = true }
function close() { open.value = false }
async function focusInput() { await nextTick(); input.value?.focus() }
function navigate(result: Result) { close(); void router.push(result.path) }
function keydown(event: KeyboardEvent) {
  if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'k') {
    event.preventDefault()
    if (!open.value) show()
  }
}
function onInputKey(event: KeyboardEvent) {
  if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
    event.preventDefault()
    if (flat.value.length) active.value = (active.value + (event.key === 'ArrowDown' ? 1 : -1) + flat.value.length) % flat.value.length
    document.getElementById('global-result-' + active.value)?.scrollIntoView({ block: 'nearest' })
  } else if (event.key === 'Enter') {
    event.preventDefault()
    const result = flat.value[active.value]
    if (result) navigate(result)
  }
}
onMounted(() => window.addEventListener('keydown', keydown))
onUnmounted(() => { window.removeEventListener('keydown', keydown); clearTimeout(timer); request++ })
</script>
<template>
  <button type="button" class="workspace-icon-button" aria-label="Search workspace" title="Search workspace (Ctrl+K)" @click="show">
    <AppIcon name="search" :size="19" />
  </button>
  <WorkspaceDialog :open="open" title="Search workspace" @close="close" @opened="focusInput">
    <input ref="input" v-model="query" class="ui-input" placeholder="Search products, batches, suppliers or pages"
      role="combobox" aria-label="Search workspace" aria-autocomplete="list" aria-haspopup="listbox" :aria-expanded="flat.length > 0"
      aria-controls="global-results" :aria-activedescendant="flat.length ? 'global-result-' + active : undefined" @keydown="onInputKey" />
    <p class="search-hint" role="status">{{ loading ? 'Searching…' : message || (query.trim().length === 1 ? 'Enter at least two characters to search records.' : '') }}</p>
    <div id="global-results" class="global-results" role="listbox">
      <div v-for="group in groups" :key="group.label" role="group" :aria-label="group.label">
        <p class="result-heading">{{ group.label }}</p>
        <button v-for="result in group.results" :id="'global-result-' + flat.indexOf(result)" :key="result.path"
          type="button" role="option" tabindex="-1" :aria-selected="flat[active] === result"
          class="global-result" :class="{ 'global-result--active': flat[active] === result }"
          @mouseenter="active = flat.indexOf(result)" @click="navigate(result)">
          <strong>{{ result.label }}</strong><small v-if="result.detail">{{ result.detail }}</small>
        </button>
      </div>
      <p v-if="!flat.length && !loading" class="search-hint">No matching results.</p>
    </div>
  </WorkspaceDialog>
</template>
<style scoped>
.global-results { max-height: 52vh; overflow: auto; }
.result-heading { margin: 14px 8px 4px; color: var(--color-muted); font-size: var(--text-caption); font-weight: 700; }
.global-result { display: grid; width: 100%; gap: 2px; padding: 9px 10px; border: 0; border-radius: var(--radius-md); color: var(--color-ink); background: transparent; text-align: left; }
.global-result--active { background: var(--color-hover); }
.global-result small, .search-hint { color: var(--color-muted); font-size: var(--text-caption); }
.search-hint:empty { display: none; }
</style>
