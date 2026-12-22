<script setup lang="ts">
import { nextTick, onUnmounted, ref, watch } from 'vue'
import AppIcon from '@/components/layout/AppIcon.vue'

const props = withDefaults(
  defineProps<{
    open: boolean
    title: string
    message: string
    confirmLabel?: string
    cancelLabel?: string
    busy?: boolean
    danger?: boolean
    error?: string | null
  }>(),
  {
    confirmLabel: 'Confirm',
    cancelLabel: 'Cancel',
    busy: false,
    danger: false,
    error: null,
  },
)

const emit = defineEmits<{
  confirm: []
  cancel: []
}>()

const cancelButtonRef = ref<HTMLButtonElement | null>(null)
let previouslyFocused: HTMLElement | null = null

function handleKeydown(event: KeyboardEvent): void {
  if (event.key === 'Escape' && props.open && !props.busy) {
    emit('cancel')
  }
}

watch(
  () => props.open,
  async (isOpen) => {
    if (isOpen) {
      previouslyFocused = document.activeElement instanceof HTMLElement ? document.activeElement : null
      window.addEventListener('keydown', handleKeydown)
      await nextTick()
      cancelButtonRef.value?.focus()
    } else {
      window.removeEventListener('keydown', handleKeydown)
      previouslyFocused?.focus()
      previouslyFocused = null
    }
  },
)

onUnmounted(() => {
  window.removeEventListener('keydown', handleKeydown)
})
</script>

<template>
  <Teleport to="body">
    <div v-if="open" class="confirm-backdrop" @click.self="!busy && emit('cancel')">
      <div
        class="confirm-dialog"
        role="alertdialog"
        aria-modal="true"
        aria-labelledby="confirm-dialog-title"
        aria-describedby="confirm-dialog-message"
      >
        <div class="confirm-dialog__header">
          <span class="confirm-dialog__icon" :class="{ 'confirm-dialog__icon--danger': danger }">
            <AppIcon :name="danger ? 'alert-triangle' : 'info'" :size="20" />
          </span>
          <div>
            <h2 id="confirm-dialog-title">{{ title }}</h2>
            <p id="confirm-dialog-message">{{ message }}</p>
          </div>
        </div>
        <p v-if="error" class="confirm-dialog__error" role="alert">{{ error }}</p>
        <div class="confirm-dialog__actions">
          <button
            ref="cancelButtonRef"
            type="button"
            class="btn btn--secondary"
            :disabled="busy"
            @click="emit('cancel')"
          >
            {{ cancelLabel }}
          </button>
          <button
            type="button"
            class="btn"
            :class="danger ? 'btn--danger' : 'btn--primary'"
            :disabled="busy"
            @click="emit('confirm')"
          >
            {{ busy ? 'Working…' : confirmLabel }}
          </button>
        </div>
      </div>
    </div>
  </Teleport>
</template>

<style scoped>
.confirm-dialog__error {
  color: var(--status-danger-text);
  font-size: var(--text-ui);
}

.confirm-backdrop {
  position: fixed;
  inset: 0;
  z-index: 60;
  display: grid;
  place-items: center;
  padding: 16px;
  background: rgba(16, 41, 35, 0.45);
  backdrop-filter: blur(2px);
}

.confirm-dialog {
  width: min(100%, 440px);
  padding: var(--space-panel);
  border: 1px solid var(--color-line);
  border-radius: var(--radius-lg);
  background: var(--color-white);
  box-shadow: var(--shadow-elevated);
}

.confirm-dialog__header {
  display: flex;
  align-items: flex-start;
  gap: 10px;
}

.confirm-dialog__icon {
  display: grid;
  width: 38px;
  height: 38px;
  flex: 0 0 38px;
  place-items: center;
  border-radius: var(--radius-md);
  color: var(--color-emerald);
  background: var(--color-pale);
}

.confirm-dialog__icon--danger {
  color: var(--status-danger-text);
  background: var(--status-danger-bg);
}

.confirm-dialog__header h2 {
  margin: 0;
  color: var(--color-ink);
  font-size: var(--text-section-title);
  font-weight: 700;
}

.confirm-dialog__header p {
  margin: 6px 0 0;
  color: var(--color-muted);
  font-size: var(--text-body);
  line-height: 1.5;
}

.confirm-dialog__actions {
  display: flex;
  justify-content: flex-end;
  gap: 10px;
  margin-top: 14px;
}
</style>
