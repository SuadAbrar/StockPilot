<script setup lang="ts">
import { onMounted, reactive, ref } from 'vue'
import ReportNavigation from '@/components/reports/ReportNavigation.vue'
import ReportPagination from '@/components/reports/ReportPagination.vue'
import { getApiErrorDetails } from '@/services/apiClient'
import { reportService } from '@/services/reportService'
import type { PaginationMeta } from '@/types/api'
import type { StockMovementReportRow } from '@/types/reports'

const rows = ref<StockMovementReportRow[]>([])
const pagination = ref<PaginationMeta | null>(null)
const dateRange = ref<{ from_date: string; to_date: string } | null>(null)
const loading = ref(false)
const error = ref<string | null>(null)
const dateError = ref<string | null>(null)
const query = reactive({ from_date: '', to_date: '', page: 1 })

onMounted(() => void loadReport())

async function loadReport(): Promise<void> {
  loading.value = true
  error.value = null
  try {
    const result = await reportService.getStockMovements({ from_date: query.from_date || undefined, to_date: query.to_date || undefined, per_page: 15, page: query.page })
    rows.value = result.data
    pagination.value = result.meta
    dateRange.value = result.date_range
  } catch (requestError: unknown) {
    error.value = getApiErrorDetails(requestError).message
  } finally {
    loading.value = false
  }
}

function applyFilters(): void {
  dateError.value = null
  if (query.from_date && query.to_date && query.from_date > query.to_date) {
    dateError.value = 'From date must be on or before the to date.'
    return
  }
  query.page = 1
  void loadReport()
}

function clearFilters(): void { query.from_date = ''; query.to_date = ''; query.page = 1; dateError.value = null; void loadReport() }
function changePage(page: number): void { query.page = page; void loadReport() }
function typeLabel(type: StockMovementReportRow['type']): string { return type === 'in' ? 'Stock in' : type === 'out' ? 'Stock out' : 'Adjustment' }
function quantityLabel(row: StockMovementReportRow): string { return row.type === 'adjustment' && row.quantity_total > 0 ? `+${row.quantity_total.toLocaleString()}` : row.quantity_total.toLocaleString() }
function formatDate(value: string): string { const date = new Date(`${value}T00:00:00`); return Number.isNaN(date.getTime()) ? value : new Intl.DateTimeFormat('en', { day: '2-digit', month: 'short', year: 'numeric' }).format(date) }
</script>

<template>
  <section class="report-page">
    <div class="report-heading"><div><p class="page-kicker">INVENTORY REPORTS</p><h2>Stock movement report</h2><p class="page-subtitle">Summarize stock-in, stock-out, and signed adjustment quantities by product.</p></div></div>
    <ReportNavigation />
    <div class="filter-panel"><form class="filter-form" @submit.prevent="applyFilters"><label class="filter-control"><span>From date</span><input v-model="query.from_date" type="date" /></label><label class="filter-control"><span>To date</span><input v-model="query.to_date" type="date" /></label><button class="apply-button" type="submit" :disabled="loading">Apply date range</button><button class="clear-button" type="button" @click="clearFilters">Clear</button></form><p v-if="dateError" class="date-error" role="alert">{{ dateError }}</p><p class="range-note">With no dates, the report uses the last 30 calendar days. From only ends today; To only starts 29 days earlier.</p></div>
    <div v-if="error" class="request-error" role="alert"><strong>Movement report could not be loaded</strong><span>{{ error }}</span><button type="button" @click="loadReport">Try again</button></div>
    <section class="report-card"><div class="table-heading"><div><h3>Movement totals</h3><p v-if="dateRange">{{ formatDate(dateRange.from_date) }} – {{ formatDate(dateRange.to_date) }} · {{ pagination?.total ?? 0 }} grouped rows</p><p v-else>{{ loading ? 'Loading report…' : '' }}</p></div><span class="report-tag">Inclusive dates</span></div><div class="table-scroll"><table><thead><tr><th>PRODUCT</th><th>CATEGORY</th><th>MOVEMENT TYPE</th><th>QUANTITY TOTAL</th></tr></thead>
      <tbody v-if="loading && rows.length === 0"><tr v-for="row in 5" :key="row" class="loading-row"><td v-for="col in 4" :key="col"><span></span></td></tr></tbody>
      <tbody v-else-if="!error && rows.length === 0"><tr><td colspan="4"><div class="empty-state"><span>↻</span><strong>No movement totals in this date range</strong><small>Choose another date range or wait for stock movements to be recorded.</small></div></td></tr></tbody>
      <tbody v-else><tr v-for="(row, index) in rows" :key="`${row.product.id}-${row.type}-${index}`"><td><div class="product-cell"><strong>{{ row.product.name }}</strong><small>{{ row.product.sku }}</small></div></td><td>{{ row.product.category?.name ?? 'Unassigned' }}</td><td><span class="type-pill" :class="`type-pill--${row.type}`">{{ typeLabel(row.type) }}</span></td><td><strong class="quantity-value" :class="`quantity-value--${row.type}`">{{ quantityLabel(row) }}</strong><small class="unit-note">{{ row.type === 'adjustment' ? 'Signed adjustment units' : 'Units' }}</small></td></tr></tbody>
    </table></div><ReportPagination :pagination="pagination" :loading="loading" @page="changePage" /></section>
  </section>
</template>

<style scoped>
.report-page { display: grid; max-width: 1420px; gap: 13px; margin: 0 auto; }
.page-kicker { margin: 0 0 5px; color: #16865b; font-size: 8px; font-weight: 750; letter-spacing: 1px; }
h2 { margin: 0; color: #172b27; font-size: 26px; font-weight: 730; letter-spacing: -.8px; }
.page-subtitle { margin: 6px 0 0; color: #7d8983; font-size: 9px; }
.filter-panel, .report-card { overflow: hidden; border: 1px solid #e6ece8; border-radius: 11px; background: white; }
.filter-panel { padding: 10px; }
.filter-form { display: flex; align-items: end; gap: 8px; }
.filter-control { display: grid; min-width: 160px; gap: 4px; color: #7d8b83; font-size: 7px; }
.filter-control input { width: 100%; height: 35px; padding: 0 8px; border: 1px solid #e1e8e3; border-radius: 7px; outline: none; color: #394d43; background: white; font-size: 8px; }
.apply-button, .clear-button { height: 35px; padding: 0 9px; border-radius: 7px; font-size: 8px; font-weight: 650; white-space: nowrap; }
.apply-button { border: 1px solid #dbe9e0; color: #246c49; background: #f3faf5; }
.apply-button:disabled { opacity: .6; }
.clear-button { border: 1px solid transparent; color: #748179; background: transparent; }
.date-error { margin: 7px 2px 0; color: #a4413a; font-size: 8px; }
.range-note { margin: 7px 2px 0; color: #8a9790; font-size: 8px; line-height: 1.45; }
.table-heading { display: flex; min-height: 55px; align-items: center; justify-content: space-between; gap: 8px; padding: 10px 13px; border-bottom: 1px solid #edf1ee; }
.table-heading h3 { margin: 0; color: #253c32; font-size: 11px; }
.table-heading p { margin: 4px 0 0; color: #8d9992; font-size: 8px; }
.report-tag { padding: 5px 7px; border-radius: 6px; color: #4e7560; background: #f1f8f3; font-size: 7px; font-weight: 650; }
.table-scroll { overflow-x: auto; }
table { width: 100%; border-collapse: collapse; text-align: left; }
th { height: 34px; padding: 0 9px; color: #91a097; background: #fafcfb; font-size: 7px; font-weight: 750; letter-spacing: .35px; }
th:first-child, td:first-child { padding-left: 14px; }
td { height: 51px; padding: 7px 9px; border-top: 1px solid #f0f3f1; color: #5d6e64; font-size: 8px; }
.product-cell { display: grid; gap: 4px; }
.product-cell strong { color: #344a3e; font-size: 8px; }
.product-cell small { color: #97a29b; font-size: 7px; }
.type-pill { display: inline-flex; padding: 5px 7px; border-radius: 6px; font-size: 7px; font-weight: 650; }
.type-pill--in { color: #357554; background: #eff8f1; }
.type-pill--out { color: #a56220; background: #fff7e9; }
.type-pill--adjustment { color: #586d87; background: #f0f4f9; }
.quantity-value { font-size: 10px; }
.quantity-value--in { color: #16865b; }
.quantity-value--out { color: #a56220; }
.quantity-value--adjustment { color: #596f88; }
.unit-note { padding-left: 5px; color: #98a39d; font-size: 7px; }
.empty-state { display: grid; min-height: 180px; justify-items: center; align-content: center; gap: 6px; color: #89968f; text-align: center; }
.empty-state > span { display: grid; width: 33px; height: 33px; place-items: center; border-radius: 10px; color: #16865b; background: #e8f5ee; font-size: 14px; }
.empty-state strong { color: #40544a; font-size: 10px; }
.empty-state small { max-width: 280px; font-size: 8px; line-height: 1.5; }
.request-error { display: flex; align-items: center; justify-content: space-between; gap: 8px; padding: 10px 12px; border: 1px solid #f0d5d2; border-radius: 8px; color: #a4413a; background: #fff8f7; font-size: 8px; }
.request-error strong { font-size: 9px; }
.request-error button { padding: 5px 8px; border: 1px solid #efcdca; border-radius: 6px; color: #a3332d; background: white; font-size: 7px; }
.loading-row td { height: 45px; }
.loading-row span { display: block; width: 65%; height: 7px; border-radius: 4px; background: #eef3ef; }
@media (max-width: 600px) { .filter-form { align-items: stretch; flex-direction: column; } .filter-control { min-width: 0; } .apply-button, .clear-button { align-self: flex-start; } }
</style>
