<script setup lang="ts">
import { computed } from 'vue'
import { RouterLink, useRoute } from 'vue-router'
import AppIcon from './AppIcon.vue'
import GlobalSearch from './GlobalSearch.vue'
import NotificationCenter from './NotificationCenter.vue'
import { useAppearance, type Appearance } from '@/composables/useAppearance'

defineProps<{
  menuOpen?: boolean
}>()

const emit = defineEmits<{ toggleMenu: [] }>()
const route = useRoute()
const { appearance, setAppearance } = useAppearance()

const sectionLabel = computed(() => {
  const section = typeof route.meta.section === 'string' ? route.meta.section : 'Inventory'
  return section.toLowerCase().replace(/^./, (letter) => letter.toUpperCase())
})

const formattedDate = new Intl.DateTimeFormat('en', {
  weekday: 'short',
  day: 'numeric',
  month: 'short',
}).format(new Date())
</script>

<template>
  <header class="topbar">
    <div class="topbar__left">
      <button
        class="menu-button"
        type="button"
        aria-label="Toggle navigation menu"
        aria-controls="main-sidebar"
        :aria-expanded="Boolean(menuOpen)"
        @click="emit('toggleMenu')"
      >
        <AppIcon :name="menuOpen ? 'close' : 'menu'" :size="20" />
      </button>
      <div class="page-context">
        <span class="breadcrumb">
          GreenCross Pharmacy <span aria-hidden="true">/</span> {{ sectionLabel }}
        </span>
      </div>
    </div>

    <div class="topbar__right">
      <div class="workspace-tools">
        <GlobalSearch />
        <NotificationCenter />
        <select class="appearance-select" aria-label="Appearance" :value="appearance"
          @change="setAppearance(($event.target as HTMLSelectElement).value as Appearance)">
          <option value="system">System</option>
          <option value="light">Light</option>
          <option value="dark">Dark</option>
        </select>
      </div>
      <div class="date-chip" :title="formattedDate">
          <span>{{ formattedDate }}</span>
      </div>
      <div class="topbar-divider" aria-hidden="true"></div>
      <div class="quick-actions">
        <RouterLink to="/stock/in" class="btn btn--soft btn--sm">
          <AppIcon name="stock-in" :size="15" />
          <span>Receive stock</span>
        </RouterLink>
        <RouterLink to="/stock/out" class="btn btn--primary btn--sm">
          <AppIcon name="stock-out" :size="15" />
          <span>Issue stock</span>
        </RouterLink>
      </div>
    </div>
  </header>
</template>

<style scoped>
.topbar {
  position: sticky;
  top: 0;
  z-index: 15;
  display: flex;
  min-height: 56px;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  padding: 0 var(--space-page);
  border-bottom: 1px solid var(--color-line);
  background: var(--color-topbar);
  backdrop-filter: blur(12px);
}

.topbar__left {
  display: flex;
  min-width: 0;
  align-items: center;
  gap: 12px;
}

.page-context {
  display: grid;
  min-width: 0;
  gap: 2px;
}

.breadcrumb {
  overflow: hidden;
  color: var(--color-muted);
  font-size: var(--text-caption);
  font-weight: 600;
  letter-spacing: 0.05em;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.breadcrumb span {
  padding: 0 4px;
  color: #9eb0a7;
}

.topbar__title {
  overflow: hidden;
  color: var(--color-ink);
  font-size: 15px;
  font-weight: 600;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.workspace-tools { display: flex; align-items: center; gap: 6px; }
.appearance-select { min-height: var(--control-height); padding: 0 8px; border: 0; border-radius: var(--radius-md); color: var(--color-ink-secondary); background: var(--color-surface-subtle); font-size: var(--text-ui); }
.topbar__right {
  display: flex;
  flex: 0 0 auto;
  align-items: center;
  gap: 10px;
}

.date-chip {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  color: var(--color-ink-secondary);
  font-size: var(--text-ui);
  font-weight: 500;
  white-space: nowrap;
}

.date-dot {
  width: 7px;
  height: 7px;
  border-radius: 50%;
  background: var(--color-emerald);
}

.topbar-divider {
  width: 1px;
  height: 24px;
  background: var(--color-line);
}

.quick-actions {
  display: flex;
  align-items: center;
  gap: 8px;
}

.menu-button {
  display: none;
  width: var(--control-height);
  height: var(--control-height);
  flex: 0 0 var(--control-height);
  place-items: center;
  border: 1px solid var(--color-line);
  border-radius: var(--radius-md);
  color: var(--color-ink-secondary);
  background: var(--color-white);
}

.menu-button:hover {
  background: var(--color-surface-subtle);
}

@media (max-width: 1100px) {
  .topbar {
    padding: 0 22px;
  }

  .menu-button {
    display: grid;
  }
}

@media (max-width: 720px) {
  .quick-actions, .date-chip,
  .topbar-divider {
    display: none;
  }
}

@media (max-width: 560px) {
  .topbar {
    padding: 0 14px;
  }

  .topbar { gap: 6px; }
  .topbar__left, .topbar__right, .workspace-tools { gap: 6px; }
  .page-context { display: none; }
}
</style>
