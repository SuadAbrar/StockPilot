<script setup lang="ts">
import AppIcon, { type AppIconName } from '@/components/layout/AppIcon.vue'

withDefaults(
  defineProps<{
    tone?: 'error' | 'warning' | 'success' | 'info'
    title?: string
    message: string
    actionLabel?: string
  }>(),
  {
    tone: 'error',
    title: undefined,
    actionLabel: undefined,
  },
)

defineEmits<{ action: [] }>()

const iconMap: Record<'error' | 'warning' | 'success' | 'info', AppIconName> = {
  error: 'alert-triangle',
  warning: 'alert-triangle',
  success: 'check',
  info: 'info',
}
</script>

<template>
  <div
    class="state-banner"
    :class="`state-banner--${tone}`"
    :role="tone === 'error' ? 'alert' : 'status'"
  >
    <span class="state-banner__icon">
      <AppIcon :name="iconMap[tone]" :size="18" />
    </span>
    <div class="state-banner__body">
      <strong v-if="title">{{ title }}</strong>
      <span>{{ message }}</span>
      <slot />
    </div>
    <div v-if="actionLabel || $slots.action" class="state-banner__actions">
      <slot name="action">
        <button type="button" class="btn btn--secondary btn--sm" @click="$emit('action')">
          {{ actionLabel }}
        </button>
      </slot>
    </div>
  </div>
</template>

<style scoped>
.state-banner {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 12px 16px;
  border: 1px solid transparent;
  border-radius: var(--radius-md);
  font-size: var(--text-ui);
}

.state-banner__icon {
  display: grid;
  width: 30px;
  height: 30px;
  flex: 0 0 30px;
  place-items: center;
  border-radius: var(--radius-md);
}

.state-banner__body {
  display: flex;
  min-width: 0;
  flex: 1;
  flex-direction: column;
  gap: 2px;
}

.state-banner__body strong {
  font-size: var(--text-body);
  font-weight: 600;
}

.state-banner__actions {
  flex: 0 0 auto;
}

.state-banner--error {
  border-color: var(--status-danger-border);
  color: var(--status-danger-text);
  background: var(--status-danger-bg);
}

.state-banner--error .state-banner__icon {
  background: rgba(179, 38, 30, 0.1);
}

.state-banner--warning {
  border-color: var(--status-warning-border);
  color: var(--status-warning-text);
  background: var(--status-warning-bg);
}

.state-banner--warning .state-banner__icon {
  background: rgba(138, 82, 0, 0.1);
}

.state-banner--success {
  border-color: var(--status-success-border);
  color: var(--status-success-text);
  background: var(--status-success-bg);
}

.state-banner--success .state-banner__icon {
  background: rgba(17, 100, 66, 0.12);
}

.state-banner--info {
  border-color: var(--color-line);
  color: var(--color-ink-secondary);
  background: var(--color-white);
}

.state-banner--info .state-banner__icon {
  color: var(--color-emerald);
  background: var(--color-pale);
}

@media (max-width: 600px) {
  .state-banner {
    flex-wrap: wrap;
  }

  .state-banner__actions {
    width: 100%;
    display: flex;
    justify-content: flex-end;
  }
}
</style>
