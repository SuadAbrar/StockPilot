<script setup lang="ts">
import { computed } from 'vue'
import AppIcon, { type AppIconName } from './AppIcon.vue'
import { useAppearance, type Appearance } from '@/composables/useAppearance'

interface AppearanceOption {
  value: Appearance
  label: string
  icon: AppIconName
}

const optionByValue: Record<Appearance, AppearanceOption> = {
  system: { value: 'system', label: 'System theme', icon: 'monitor' },
  light: { value: 'light', label: 'Light theme', icon: 'sun' },
  dark: { value: 'dark', label: 'Dark theme', icon: 'moon' },
}
const options: AppearanceOption[] = [optionByValue.system, optionByValue.light, optionByValue.dark]
const nextAppearance: Record<Appearance, Appearance> = {
  system: 'light',
  light: 'dark',
  dark: 'system',
}

const { appearance, setAppearance } = useAppearance()
const currentOption = computed(() => optionByValue[appearance.value])
const nextOption = computed(() => optionByValue[nextAppearance[appearance.value]])

function cycle(): void {
  setAppearance(nextAppearance[appearance.value])
}
</script>

<template>
  <div class="appearance-toggle" role="group" aria-label="Appearance">
    <div class="appearance-toggle__segmented">
      <button
        v-for="option in options"
        :key="option.value"
        type="button"
        class="appearance-toggle__button"
        :class="{ 'appearance-toggle__button--active': appearance === option.value }"
        :aria-pressed="appearance === option.value"
        :aria-label="option.label"
        :title="option.label"
        @click="setAppearance(option.value)"
      >
        <AppIcon :name="option.icon" :size="16" />
      </button>
    </div>
    <button
      type="button"
      class="workspace-icon-button appearance-toggle__cycle"
      :aria-label="`${currentOption.label}. Switch to ${nextOption.label.toLowerCase()}`"
      :title="`${currentOption.label} — switch to ${nextOption.label.toLowerCase()}`"
      @click="cycle"
    >
      <AppIcon :name="currentOption.icon" :size="18" />
    </button>
  </div>
</template>

<style scoped>
.appearance-toggle {
  display: inline-flex;
  align-items: center;
}

.appearance-toggle__segmented {
  display: inline-flex;
  gap: 2px;
  padding: 2px;
  border: 1px solid var(--color-line-subtle);
  border-radius: var(--radius-md);
  background: var(--color-surface-subtle);
}

.appearance-toggle__button {
  display: grid;
  width: 30px;
  height: 30px;
  place-items: center;
  border: 0;
  border-radius: var(--radius-sm);
  color: var(--color-muted);
  background: transparent;
  transition: color 0.15s ease, background-color 0.15s ease;
}

.appearance-toggle__button:hover {
  color: var(--color-ink);
}

.appearance-toggle__button--active {
  color: var(--color-brand);
  background: var(--color-brand-soft);
}

.appearance-toggle__button:focus-visible {
  outline: 2px solid var(--color-brand);
  outline-offset: 1px;
}

.appearance-toggle__cycle {
  display: none;
}

@media (max-width: 559.98px) {
  .appearance-toggle__segmented {
    display: none;
  }

  .appearance-toggle__cycle {
    display: inline-flex;
  }
}

@media (pointer: coarse) {
  .appearance-toggle__button {
    width: 38px;
    height: 38px;
  }
}
</style>
