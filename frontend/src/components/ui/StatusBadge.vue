<script setup lang="ts">
import AppIcon from '@/components/layout/AppIcon.vue'
export type StatusTone = 'success' | 'warning' | 'danger' | 'info' | 'neutral'

withDefaults(
  defineProps<{
    label: string
    tone?: StatusTone
    showDot?: boolean
  }>(),
  {
    tone: 'neutral',
    showDot: true,
  },
)
</script>

<template>
  <span class="status-badge" :class="`status-badge--${tone}`">
    <AppIcon v-if="showDot && (tone === 'danger' || tone === 'warning')" name="alert-triangle" :size="13" />
    <span v-else-if="showDot" class="status-badge__dot" aria-hidden="true"></span>
    <span>{{ label }}</span>
  </span>
</template>

<style scoped>
.status-badge {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 4px 10px;
  border: 0;
  border-radius: var(--radius-sm);
  font-size: var(--text-caption);
  font-weight: 600;
  line-height: 1.25;
  white-space: nowrap;
}

.status-badge__dot {
  width: 6px;
  height: 6px;
  flex: 0 0 6px;
  border-radius: 50%;
  background: currentColor;
}

.status-badge--success {
  border-color: var(--status-success-border);
  color: var(--status-success-text);
  background: var(--status-success-bg);
}

.status-badge--warning {
  border-color: var(--status-warning-border);
  color: var(--status-warning-text);
  background: var(--status-warning-bg);
}

.status-badge--danger {
  border-color: var(--status-danger-border);
  color: var(--status-danger-text);
  background: var(--status-danger-bg);
}

.status-badge--info {
  border-color: var(--status-info-border);
  color: var(--status-info-text);
  background: var(--status-info-bg);
}

.status-badge--neutral {
  border-color: var(--status-neutral-border);
  color: var(--status-neutral-text);
  background: var(--status-neutral-bg);
}
</style>
