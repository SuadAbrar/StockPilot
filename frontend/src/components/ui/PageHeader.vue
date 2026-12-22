<script setup lang="ts">
defineProps<{
  kicker: string
  title: string
  subtitle?: string
}>()
</script>

<template>
  <header class="page-header">
    <div class="page-header__copy">
      <p class="page-header__kicker">{{ kicker.toLocaleLowerCase().replace(/^./, (letter) => letter.toLocaleUpperCase()) }}</p>
      <h1 class="page-header__title">{{ title }}</h1>
      <p v-if="subtitle" class="page-header__subtitle">{{ subtitle }}</p>
    </div>
    <div v-if="$slots.actions" class="page-header__actions">
      <slot name="actions" />
    </div>
  </header>
</template>

<style scoped>
.page-header {
  display: flex;
  flex-wrap: wrap;
  align-items: flex-end;
  justify-content: space-between;
  gap: 10px 16px;
}

.page-header__copy {
  min-width: 0;
}

.page-header__kicker {
  margin: 0 0 3px;
  color: var(--color-emerald);
  font-size: var(--text-kicker);
  font-weight: 700;
  letter-spacing: normal;
  text-transform: none;
}

.page-header__title {
  margin: 0;
  color: var(--color-ink);
  font-size: var(--text-page-title);
  font-weight: 700;
  letter-spacing: -0.025em;
  line-height: 1.2;
}

.page-header__subtitle {
  margin: 3px 0 0;
  color: var(--color-muted);
  font-size: var(--text-body);
  line-height: 1.4;
}

.page-header__actions {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 8px;
}
</style>
