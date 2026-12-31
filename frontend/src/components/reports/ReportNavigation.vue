<script setup lang="ts">
import { computed } from 'vue'
import { RouterLink } from 'vue-router'
import { useAuthStore } from '@/stores/auth'

const auth = useAuthStore()
const reports = [
  { label: 'Stock levels', to: '/reports/stock-levels', permission: 'reports.stock-levels.view' },
  { label: 'Inventory valuation', to: '/reports/inventory-valuation', permission: 'reports.valuation.view' },
  { label: 'Stock movements', to: '/reports/stock-movements', permission: 'reports.movements.view' },
  { label: 'Expiry report', to: '/reports/expiry', permission: 'reports.expiry.view' },
]
const visibleReports = computed(() => reports.filter((report) => auth.can(report.permission)))
</script>

<template>
  <nav v-if="visibleReports.length" class="report-nav" aria-label="Inventory reports">
    <RouterLink
      v-for="report in visibleReports"
      :key="report.to"
      :to="report.to"
      active-class="report-nav__link--active"
    >
      {{ report.label }}
    </RouterLink>
  </nav>
</template>

<style scoped>
.report-nav {
  display: flex;
  width: fit-content;
  max-width: 100%;
  gap: 6px;
  overflow-x: auto;
  padding: 6px;
  border: 1px solid var(--color-line);
  border-radius: var(--radius-lg);
  background: var(--color-white);
  box-shadow: var(--shadow-card);
}

.report-nav a {
  display: inline-flex;
  min-height: 36px;
  flex: 0 0 auto;
  align-items: center;
  padding: 0 14px;
  border: 1px solid transparent;
  border-radius: var(--radius-md);
  color: var(--color-muted);
  font-size: var(--text-ui);
  font-weight: 600;
  text-decoration: none;
  white-space: nowrap;
  transition: background-color 0.15s ease, color 0.15s ease, border-color 0.15s ease;
}

.report-nav a:hover {
  color: var(--color-ink);
  background: var(--color-surface-subtle);
}

.report-nav a.report-nav__link--active {
  border-color: var(--status-success-border);
  color: var(--status-success-text);
  background: var(--status-success-bg);
}
</style>
