<script setup lang="ts">
import { RouterLink } from 'vue-router'

const reports = [
  { label: 'Stock levels', to: '/reports/stock-levels' },
  { label: 'Inventory valuation', to: '/reports/inventory-valuation' },
  { label: 'Stock movements', to: '/reports/stock-movements' },
  { label: 'Expiry report', to: '/reports/expiry' },
]
</script>

<template>
  <nav class="report-nav" aria-label="Inventory reports"><RouterLink v-for="report in reports" :key="report.to" :to="report.to" active-class="report-nav__link--active">{{ report.label }}</RouterLink></nav>
</template>

<style scoped>
.report-nav { display: flex; width: fit-content; max-width: 100%; gap: 4px; overflow-x: auto; padding: 4px; border: 1px solid #e6ece8; border-radius: 9px; background: white; }
.report-nav a { display: inline-flex; min-height: 31px; flex: 0 0 auto; align-items: center; padding: 0 9px; border-radius: 6px; color: #78867e; font-size: 8px; font-weight: 600; text-decoration: none; white-space: nowrap; }
.report-nav a:hover { color: #35664a; background: #f7faf8; }
.report-nav a.report-nav__link--active { color: #235d3e; background: #eaf5ee; }
</style>
