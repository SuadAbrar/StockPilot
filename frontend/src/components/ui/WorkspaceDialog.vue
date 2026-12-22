<script setup lang="ts">
import { nextTick, onMounted, ref, watch } from 'vue'
import AppIcon from '@/components/layout/AppIcon.vue'

const props = defineProps<{ open: boolean; title: string }>()
const emit = defineEmits<{ close: []; opened: [] }>()
const dialog = ref<HTMLDialogElement | null>(null)
let previousFocus: HTMLElement | null = null

async function syncDialog() {
  await nextTick()
  const element = dialog.value
  if (!element) return
  if (props.open && !element.open) {
    previousFocus = document.activeElement instanceof HTMLElement ? document.activeElement : null
    element.showModal()
    emit('opened')
  } else if (!props.open && element.open) {
    element.close()
    previousFocus?.focus()
  }
}
watch(() => props.open, () => void syncDialog())
onMounted(() => void syncDialog())
function onClose() {
  if (props.open) emit('close')
  previousFocus?.focus()
}
</script>
<template>
  <dialog ref="dialog" class="workspace-dialog" :aria-label="title" @close="onClose" @cancel.prevent="emit('close')"
    @click="($event.target === dialog) && emit('close')">
    <div class="workspace-dialog__heading">
      <h2>{{ title }}</h2>
      <button type="button" class="workspace-icon-button" aria-label="Close dialog" @click="emit('close')">
        <AppIcon name="close" :size="18" />
      </button>
    </div>
    <slot />
  </dialog>
</template>
<style scoped>
.workspace-dialog { width: min(92vw, 520px); max-height: min(85vh, 720px); padding: var(--space-panel); margin: auto; overflow: auto; border: 0; border-radius: var(--radius-xl); color: var(--color-ink); background: var(--color-white); box-shadow: var(--shadow-elevated); }
.workspace-dialog::backdrop { background: rgba(12, 27, 19, .52); }
.workspace-dialog__heading { display: flex; align-items: center; justify-content: space-between; gap: 10px; margin-bottom: 10px; }
.workspace-dialog__heading h2 { margin: 0; font-size: var(--text-section-title); font-weight: 700; }
</style>
