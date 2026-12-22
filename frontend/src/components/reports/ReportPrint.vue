<script setup lang="ts">
import { computed } from 'vue'
import { formatCurrency } from '@/utils/formatters'

const props = defineProps<{
  title: string
  columns: string[]
  rows: (string | number | boolean | null | undefined)[][]
  filters: object
}>()
const applied = computed(() => Object.entries(props.filters as Record<string, unknown>)
  .filter(([key, value]) => !['page', 'per_page'].includes(key) && value !== '' && value !== null && value !== undefined)
  .map(([key, value]) => key.replaceAll('_', ' ') + ': ' + String(value)))
function display(value: string | number | boolean | null | undefined, index: number) {
  if (props.columns[index]?.includes('(ETB)') && typeof value === 'number') return formatCurrency(value)
  return value === null || value === undefined || value === '' ? '—' : String(value)
}
</script>
<template>
  <section class="report-print">
    <h1>{{ title }}</h1>
    <p>StockPilot · GreenCross Pharmacy</p>
    <p>Filters: {{ applied.length ? applied.join(' · ') : 'All records' }}</p>
    <p>{{ rows.length }} records · Printed {{ new Date().toLocaleDateString() }}</p>
    <table>
      <thead><tr><th v-for="column in columns" :key="column">{{ column }}</th></tr></thead>
      <tbody><tr v-for="(row, index) in rows" :key="index"><td v-for="(value, col) in row" :key="col">{{ display(value, col) }}</td></tr></tbody>
    </table>
  </section>
</template>
<style scoped>
.report-print { display: none; }
@media print {
  .report-print { display: block; color: #000; background: #fff; }
  .report-print table { width: 100%; border-collapse: collapse; }
  .report-print thead { display: table-header-group; }
  .report-print th, .report-print td { padding: 6px; border-bottom: 1px solid #bbb; text-align: left; }
  .report-print tr { break-inside: avoid; }
}
</style>
