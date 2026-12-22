<script setup lang="ts">
import AppIcon, { type AppIconName } from '@/components/layout/AppIcon.vue'

withDefaults(
  defineProps<{
    label: string
    value: number | string
    note: string
    icon: AppIconName
    tone?: 'forest' | 'emerald' | 'amber' | 'red'
  }>(),
  { tone: 'emerald' },
)
</script>

<template>
  <article class="stat-card">
    <span class="stat-icon" :class="`stat-icon--${tone}`">
      <AppIcon :name="icon" :size="20" />
    </span>
    <div class="stat-copy">
      <span class="stat-label">{{ label }}</span>
      <strong class="tabular-nums">{{ typeof value === 'number' ? value.toLocaleString() : value }}</strong>
      <small>{{ note }}</small>
    </div>
  </article>
</template>

<style scoped>
.stat-card {
  display: grid;
  min-width: 0;
  min-height: 88px;
  grid-template-columns: 34px minmax(0, 1fr);
  align-items: center;
  gap: 10px;
  padding: 12px 14px;
  border: 0;
  border-radius: var(--radius-lg);
  background: var(--color-white);
}

.stat-icon {
  display: grid;
  width: 34px;
  height: 34px;
  align-self: start;
  place-items: center;
  border-radius: var(--radius-md);
}

.stat-icon--forest {
  color: var(--color-forest);
  background: var(--color-pale);
}

.stat-icon--emerald {
  color: var(--status-success-text);
  background: var(--status-success-bg);
}

.stat-icon--amber {
  color: var(--status-warning-text);
  background: var(--status-warning-bg);
}

.stat-icon--red {
  color: var(--status-danger-text);
  background: var(--status-danger-bg);
}

.stat-copy {
  display: grid;
  min-width: 0;
  gap: 2px;
}

.stat-label {
  min-width: 0;
  color: var(--color-muted);
  font-size: var(--text-ui);
  font-weight: 600;

}

.stat-copy strong {
  overflow-wrap: anywhere;
  color: var(--color-ink);
  font-size: 22px;
  font-weight: 700;
  letter-spacing: -0.025em;
  line-height: 1.15;
}

.stat-copy small {
  color: var(--color-muted-soft);
  font-size: var(--text-caption);
  line-height: 1.35;
}
</style>
