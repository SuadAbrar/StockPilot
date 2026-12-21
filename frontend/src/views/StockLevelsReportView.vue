<script setup lang="ts">
import { onMounted, reactive, ref } from 'vue'
import ReportNavigation from '@/components/reports/ReportNavigation.vue'
import ReportPagination from '@/components/reports/ReportPagination.vue'
import { getApiErrorDetails } from '@/services/apiClient'
import { reportService } from '@/services/reportService'
import { useCategoryStore } from '@/stores/categories'
import type { PaginationMeta } from '@/types/api'
import type { StockLevelReportRow } from '@/types/reports'

const categoryStore = useCategoryStore()
const rows = ref<StockLevelReportRow[]>([])
const pagination = ref<PaginationMeta | null>(null)
const loading = ref(false)
const error = ref<string | null>(null)
const query = reactive({ search: '', category_id: undefined as number | undefined, status: '', active: '', page: 1 })

onMounted(() => {
  void loadReport()
  void categoryStore.fetchCategories()
})

async function loadReport(): Promise<void> {
  loading.value = true
  error.value = null
  try {
    const result = await reportService.getStockLevels({
      search: query.search || undefined,
      category_id: query.category_id,
      status: query.status ? query.status as 'out_of_stock' | 'low_stock' | 'in_stock' : undefined,
      active: query.active ? query.active as 'true' | 'false' : undefined,
      per_page: 15,
      page: query.page,
    })
    rows.value = result.data
    pagination.value = result.meta
  } catch (requestError: unknown) {
    error.value = getApiErrorDetails(requestError).message
  } finally {
    loading.value = false
  }
}

function applyFilters(): void { query.page = 1; void loadReport() }
function clearFilters(): void { query.search = ''; query.category_id = undefined; query.status = ''; query.active = ''; query.page = 1; void loadReport() }
function changePage(page: number): void { query.page = page; void loadReport() }
function statusLabel(status: StockLevelReportRow['stock_status']): string { return status === 'out_of_stock' ? 'Out of stock' : status === 'low_stock' ? 'Low stock' : 'In stock' }
</script>

<template>
  <section class="report-page">
    <div class="report-heading"><div><p class="page-kicker">INVENTORY REPORTS</p><h2>Stock levels</h2><p class="page-subtitle">Compare physical, available, and expired quantities against reorder levels.</p></div></div>
    <ReportNavigation />
    <div class="filter-panel"><form class="filter-form" @submit.prevent="applyFilters"><label class="search-control"><span aria-hidden="true">⌕</span><input v-model.trim="query.search" type="search" placeholder="Search product name, generic name or SKU" aria-label="Search stock level report" /></label><label class="filter-control"><span>Category</span><select v-model.number="query.category_id"><option :value="undefined">All categories</option><option v-for="category in categoryStore.categories" :key="category.id" :value="category.id">{{ category.name }}</option></select></label><label class="filter-control"><span>Stock status</span><select v-model="query.status"><option value="">All statuses</option><option value="out_of_stock">Out of stock</option><option value="low_stock">Low stock</option><option value="in_stock">In stock</option></select></label><label class="filter-control"><span>Product status</span><select v-model="query.active"><option value="">All products</option><option value="true">Active</option><option value="false">Inactive</option></select></label><button class="apply-button" type="submit" :disabled="loading">Apply</button><button class="clear-button" type="button" @click="clearFilters">Clear</button></form><p v-if="categoryStore.error" class="filter-note" role="status">Category options unavailable: {{ categoryStore.error }}</p></div>
    <div v-if="error" class="request-error" role="alert"><strong>Stock report could not be loaded</strong><span>{{ error }}</span><button type="button" @click="loadReport">Try again</button></div>
    <section class="report-card"><div class="table-heading"><div><h3>Product stock levels</h3><p>{{ loading && !pagination ? 'Loading report…' : pagination ? `${pagination.total} products` : '' }}</p></div><span class="report-tag">Quantity snapshot</span></div><div class="table-scroll"><table><thead><tr><th>PRODUCT</th><th>CATEGORY</th><th>PHYSICAL</th><th>AVAILABLE</th><th>EXPIRED</th><th>REORDER AT</th><th>STOCK STATUS</th></tr></thead>
      <tbody v-if="loading && rows.length === 0"><tr v-for="row in 5" :key="row" class="loading-row"><td v-for="col in 7" :key="col"><span></span></td></tr></tbody>
      <tbody v-else-if="!error && rows.length === 0"><tr><td colspan="7"><div class="empty-state"><span>✓</span><strong>No products match this report</strong><small>Try changing the category, status, or search filters.</small><button type="button" @click="clearFilters">Clear filters</button></div></td></tr></tbody>
      <tbody v-else><tr v-for="product in rows" :key="product.id"><td><div class="product-cell"><strong>{{ product.name }}</strong><small>{{ product.generic_name || 'Generic name not set' }} · {{ product.sku }}</small></div></td><td>{{ product.category?.name ?? 'Unassigned' }}</td><td>{{ product.physical_stock.toLocaleString() }}</td><td><strong class="available-value">{{ product.available_stock.toLocaleString() }}</strong></td><td><strong :class="product.expired_stock > 0 ? 'expired-value' : 'zero-value'">{{ product.expired_stock.toLocaleString() }}</strong></td><td>{{ product.reorder_level.toLocaleString() }}</td><td><span class="status-pill" :class="`status-pill--${product.stock_status}`">{{ statusLabel(product.stock_status) }}</span></td></tr></tbody>
    </table></div><ReportPagination :pagination="pagination" :loading="loading" @page="changePage" /></section>
  </section>
</template>

<style scoped>
.report-page { display: grid; max-width: 1420px; gap: 13px; margin: 0 auto; }
.report-heading { display: flex; align-items: flex-end; justify-content: space-between; }
.page-kicker { margin: 0 0 5px; color: #16865b; font-size: 8px; font-weight: 750; letter-spacing: 1px; }
h2 { margin: 0; color: #172b27; font-size: 26px; font-weight: 730; letter-spacing: -.8px; }
.page-subtitle { margin: 6px 0 0; color: #7d8983; font-size: 9px; }
.filter-panel, .report-card { overflow: hidden; border: 1px solid #e6ece8; border-radius: 11px; background: white; }
.filter-panel { padding: 10px; }
.filter-form { display: grid; grid-template-columns: minmax(190px, 1.2fr) minmax(135px, .8fr) minmax(130px, .75fr) minmax(120px, .7fr) auto auto; align-items: end; gap: 7px; }
.search-control, .filter-control { position: relative; display: grid; height: 35px; align-items: center; }
.search-control > span { position: absolute; left: 9px; color: #98a39d; font-size: 16px; }
.search-control input, .filter-control select { width: 100%; height: 35px; border: 1px solid #e1e8e3; border-radius: 7px; outline: none; color: #394d43; background: white; font-size: 8px; }
.search-control input { padding: 0 8px 0 29px; }
.filter-control { gap: 3px; }
.filter-control > span { color: #819088; font-size: 7px; }
.filter-control select { padding: 0 7px; }
.apply-button, .clear-button { height: 35px; padding: 0 9px; border-radius: 7px; font-size: 8px; font-weight: 650; white-space: nowrap; }
.apply-button { border: 1px solid #dbe9e0; color: #246c49; background: #f3faf5; }
.apply-button:disabled { opacity: .6; }
.clear-button { border: 1px solid transparent; color: #748179; background: transparent; }
.filter-note { margin: 7px 2px 0; color: #a4413a; font-size: 8px; }
.table-heading { display: flex; min-height: 55px; align-items: center; justify-content: space-between; gap: 8px; padding: 10px 13px; border-bottom: 1px solid #edf1ee; }
.table-heading h3 { margin: 0; color: #253c32; font-size: 11px; }
.table-heading p { margin: 4px 0 0; color: #8d9992; font-size: 8px; }
.report-tag { padding: 5px 7px; border-radius: 6px; color: #4e7560; background: #f1f8f3; font-size: 7px; font-weight: 650; }
.table-scroll { overflow-x: auto; }
table { width: 100%; border-collapse: collapse; text-align: left; }
th { height: 34px; padding: 0 8px; color: #91a097; background: #fafcfb; font-size: 7px; font-weight: 750; letter-spacing: .35px; white-space: nowrap; }
th:first-child, td:first-child { padding-left: 13px; }
td { height: 51px; padding: 7px 8px; border-top: 1px solid #f0f3f1; color: #5d6e64; font-size: 8px; white-space: nowrap; }
.product-cell { display: grid; max-width: 220px; gap: 4px; }
.product-cell strong { color: #344a3e; font-size: 8px; }
.product-cell small { color: #97a29b; font-size: 7px; }
.available-value { color: #16865b; }
.expired-value { color: #bd3934; }
.zero-value { color: #a2aca6; }
.status-pill { display: inline-flex; padding: 5px 7px; border-radius: 6px; font-size: 7px; font-weight: 650; }
.status-pill--out_of_stock { color: #b13d37; background: #fff0ee; }
.status-pill--low_stock { color: #987020; background: #fff7e8; }
.status-pill--in_stock { color: #357554; background: #eff8f1; }
.empty-state { display: grid; min-height: 185px; justify-items: center; align-content: center; gap: 6px; color: #89968f; text-align: center; }
.empty-state > span { display: grid; width: 33px; height: 33px; place-items: center; border-radius: 10px; color: #16865b; background: #e8f5ee; font-size: 12px; }
.empty-state strong { color: #40544a; font-size: 10px; }
.empty-state small { max-width: 280px; font-size: 8px; line-height: 1.5; }
.empty-state button { border: 0; color: #16865b; background: transparent; font-size: 8px; }
.request-error { display: flex; align-items: center; justify-content: space-between; gap: 8px; padding: 10px 12px; border: 1px solid #f0d5d2; border-radius: 8px; color: #a4413a; background: #fff8f7; font-size: 8px; }
.request-error strong { font-size: 9px; }
.request-error button { padding: 5px 8px; border: 1px solid #efcdca; border-radius: 6px; color: #a3332d; background: white; font-size: 7px; }
.loading-row td { height: 45px; }
.loading-row span { display: block; width: 65%; height: 7px; border-radius: 4px; background: #eef3ef; }
@media (max-width: 1000px) { .filter-form { grid-template-columns: repeat(3, 1fr); } .search-control { grid-column: 1 / -1; } }
@media (max-width: 620px) { .filter-form { grid-template-columns: 1fr 1fr; } .search-control { grid-column: 1 / -1; } .filter-control { grid-column: 1 / -1; } }
</style>
