<script setup lang="ts">
import AppIcon, { type AppIconName } from '@/components/layout/AppIcon.vue'

withDefaults(
  defineProps<{
    icon?: AppIconName
    title: string
    description: string
    actionLabel?: string
  }>(),
  {
    icon: 'products',
    actionLabel: undefined,
  },
)

defineEmits<{ action: [] }>()
</script>

<template>
  <div class="empty-state">
    <span class="empty-state__icon">
      <AppIcon :name="icon" :size="22" />
    </span>
    <strong class="empty-state__title">{{ title }}</strong>
    <p class="empty-state__description">{{ description }}</p>
    <button v-if="actionLabel" type="button" class="btn btn--soft btn--sm" @click="$emit('action')">
      {{ actionLabel }}
    </button>
  </div>
</template>

<style scoped>
.empty-state {
  display: grid;
  min-height: 210px;
  justify-items: center;
  align-content: center;
  gap: 8px;
  padding: 28px 20px;
  color: var(--color-muted);
  text-align: center;
  white-space: normal;
}

.empty-state__icon {
  display: grid;
  width: 44px;
  height: 44px;
  place-items: center;
  margin-bottom: 4px;
  border-radius: var(--radius-lg);
  color: var(--color-emerald);
  background: var(--color-pale);
}

.empty-state__title {
  color: var(--color-ink);
  font-size: var(--text-section-title);
  font-weight: 600;
}

.empty-state__description {
  max-width: 340px;
  margin: 0 0 6px;
  color: var(--color-muted);
  font-size: var(--text-ui);
  line-height: 1.5;
}
</style>
