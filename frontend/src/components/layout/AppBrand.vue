<script setup lang="ts">
withDefaults(
  defineProps<{
    compact?: boolean
    subtitle?: string
  }>(),
  { compact: false, subtitle: 'Pharmacy inventory' },
)
</script>

<template>
  <span class="app-brand" :class="{ 'app-brand--compact': compact }">
    <span class="app-brand__mark" aria-hidden="true">
      <svg viewBox="0 0 32 32" width="100%" height="100%" fill="none">
        <path
          d="M16 6.5 24.2 11v10L16 25.5 7.8 21V12.4L16 6.5Z"
          stroke="currentColor"
          stroke-width="1.7"
          stroke-linejoin="round"
          opacity=".92"
        />
        <path
          d="M16 11.6v8.8 M11.6 16h8.8"
          stroke="currentColor"
          stroke-width="2.4"
          stroke-linecap="round"
        />
      </svg>
    </span>
    <span v-if="!compact" class="app-brand__copy">
      <strong>StockPilot</strong>
      <small>{{ subtitle }}</small>
    </span>
  </span>
</template>

<style scoped>
.app-brand {
  display: inline-flex;
  min-width: 0;
  align-items: center;
  gap: var(--app-brand-gap, 10px);
}

.app-brand__mark {
  display: grid;
  width: var(--app-brand-mark, 36px);
  height: var(--app-brand-mark, 36px);
  flex: 0 0 var(--app-brand-mark, 36px);
  place-items: center;
  padding: 4px;
  border-radius: 10px;
  color: #fff;
  background: linear-gradient(140deg, #2f49c7 0%, #5b4be0 100%);
  box-shadow: 0 4px 12px rgba(47, 73, 199, 0.3);
}

:global([data-theme='dark']) .app-brand__mark {
  background: linear-gradient(140deg, #4f66e8 0%, #7c6df2 100%);
  box-shadow: 0 4px 14px rgba(0, 0, 0, 0.35);
}

.app-brand__copy {
  display: grid;
  min-width: 0;
  gap: 2px;
  line-height: 1.15;
}

.app-brand__copy strong {
  color: inherit;
  font-size: var(--app-brand-title, 18px);
  font-weight: 700;
  letter-spacing: -0.02em;
  white-space: nowrap;
}

.app-brand__copy small {
  color: var(--app-brand-muted, var(--color-muted));
  font-size: var(--app-brand-subtitle, 11px);
  font-weight: 600;
  white-space: nowrap;
}
</style>
