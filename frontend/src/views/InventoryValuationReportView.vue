<script setup lang="ts">
import { onMounted, reactive, ref } from 'vue'
import ReportNavigation from '@/components/reports/ReportNavigation.vue'
import ReportPagination from '@/components/reports/ReportPagination.vue'
import { getApiErrorDetails } from '@/services/apiClient'
import { reportService } from '@/services/reportService'
import { useCategoryStore } from '@/stores/categories'
import type { PaginationMeta } from '@/types/api'
import type { InventoryValuationReportRow } from '@/types/reports'

const categoryStore = useCategoryStore()
const rows = ref<InventoryValuationReportRow[]>([])
const pagination = ref<PaginationMeta | null>(null)
const loading = ref(false)
const error = ref<string | null>(null)
const query = reactive({ search: '', category_id: undefined as number | undefined, active: '', page: 1 })

onMounted(() => { void loadReport(); void categoryStore.fetchCategories() })

async function loadReport(): Promise<void> {
  loading.value = true
  error.value = null
  try {
    const result = await reportService.getInventoryValuation({ search: query.search || undefined, category_id: query.category_id, active: query.active ? query.active as 'true' | 'false' : undefined, per_page: 15, page: query.page })
    rows.value = result.data
    pagination.value = result.meta
  } catch (requestError: unknown) {
    error.value = getApiErrorDetails(requestError).message
  } finally {
    loading.value = false
  }
}

function applyFilters(): void { query.page = 1; void loadReport() }
function clearFilters(): void { query.search = ''; query.category_id = undefined; query.active = ''; query.page = 1; void loadReport() }
function changePage(page: number): void { query.page = page; void loadReport() }
function currency(value: string): string { return `${value} ETB` }
</script>

<template>
  <section class="report-page">
    <div class="report-heading"><div><p class="page-kicker">INVENTORY REPORTS</p><h2>Inventory valuation</h2><p class="page-subtitle">Value physical, available, and expired inventory using batch acquisition costs.</p></div></div>
    <ReportNavigation />
    <div class="valuation-note"><span>ETB</span><p>Valuation is quantity on hand multiplied by batch unit cost. Selling prices are not used.</p></div>
    <div class="filter-panel"><form class="filter-form" @submit.prevent="applyFilters"><label class="search-control"><span aria-hidden="true">⌕</span><input v-model.trim="query.search" type="search" placeholder="Search product name, generic name or SKU" aria-label="Search inventory valuation report" /></label><label class="filter-control"><span>Category</span><select v-model.number="query.category_id"><option :value="undefined">All categories</option><option v-for="category in categoryStore.categories" :key="category.id" :value="category.id">{{ category.name }}</option></select></label><label class="filter-control"><span>Product status</span><select v-model="query.active"><option value="">All products</option><option value="true">Active</option><option value="false">Inactive</option></select></label><button class="apply-button" type="submit" :disabled="loading">Apply</button><button class="clear-button" type="button" @click="clearFilters">Clear</button></form><p v-if="categoryStore.error" class="filter-note" role="status">Category options unavailable: {{ categoryStore.error }}</p></div>
    <div v-if="error" class="request-error" role="alert"><strong>Valuation report could not be loaded</strong><span>{{ error }}</span><button type="button" @click="loadReport">Try again</button></div>
    <section class="report-card"><div class="table-heading"><div><h3>Acquisition cost by product</h3><p>{{ loading && !pagination ? 'Loading report…' : pagination ? `${pagination.total} products` : '' }}</p></div><span class="report-tag">Batch cost · ETB</span></div><div class="table-scroll"><table><thead><tr><th>PRODUCT</th><th>PHYSICAL VALUE</th><th>AVAILABLE VALUE</th><th>EXPIRED VALUE</th></tr></thead>
      <tbody v-if="loading && rows.length === 0"><tr v-for="row in 5" :key="row" class="loading-row"><td v-for="col in 4" :key="col"><span></span></td></tr></tbody>
      <tbody v-else-if="!error && rows.length === 0"><tr><td colspan="4"><div class="empty-state"><span>ETB</span><strong>No products match this report</strong><small>Try changing the category, product status, or search filters.</small><button type="button" @click="clearFilters">Clear filters</button></div></td></tr></tbody>
      <tbody v-else><tr v-for="product in rows" :key="product.id"><td><div class="product-cell"><strong>{{ product.name }}</strong><small>{{ product.category?.name ?? 'Unassigned' }} · {{ product.sku }} · {{ product.physical_stock.toLocaleString() }} physical units</small></div></td><td><div class="valuation-cell"><strong>{{ currency(product.physical_valuation) }}</strong><small>{{ product.physical_stock.toLocaleString() }} units · {{ product.physical_unit_cost ? `${currency(product.physical_unit_cost)} per unit` : 'No acquisition cost' }}</small></div></td><td><div class="valuation-cell valuation-cell--available"><strong>{{ currency(product.available_valuation) }}</strong><small>{{ product.available_stock.toLocaleString() }} units · {{ product.available_unit_cost ? `${currency(product.available_unit_cost)} per unit` : 'No acquisition cost' }}</small></div></td><td><div class="valuation-cell" :class="{ 'valuation-cell--expired': product.expired_stock > 0 }"><strong>{{ currency(product.expired_valuation) }}</strong><small>{{ product.expired_stock.toLocaleString() }} units · {{ product.expired_unit_cost ? `${currency(product.expired_unit_cost)} per unit` : 'No acquisition cost' }}</small></div></td></tr></tbody>
    </table></div><ReportPagination :pagination="pagination" :loading="loading" @page="changePage" /></section>
  </section>
</template>

<style scoped>
.report-page { display: grid; max-width: 1420px; gap: 13px; margin: 0 auto; }
.report-heading { display: flex; align-items: flex-end; justify-content: space-between; }
.page-kicker { margin: 0 0 5px; color: #16865b; font-size: 8px; font-weight: 750; letter-spacing: 1px; }
h2 { margin: 0; color: #172b27; font-size: 26px; font-weight: 730; letter-spacing: -.8px; }
.page-subtitle { margin: 6px 0 0; color: #7d8983; font-size: 9px; }
.valuation-note { display: flex; align-items: center; gap: 9px; padding: 9px 11px; border: 1px solid #dcece1; border-radius: 8px; color: #668071; background: #f5faf6; }
.valuation-note > span { display: grid; min-width: 28px; height: 22px; place-items: center; border-radius: 5px; color: #357554; background: #e5f3e9; font-size: 7px; font-weight: 750; }
.valuation-note p { margin: 0; font-size: 8px; line-height: 1.4; }
.filter-panel, .report-card { overflow: hidden; border: 1px solid #e6ece8; border-radius: 11px; background: white; }
.filter-panel { padding: 10px; }
.filter-form { display: grid; grid-template-columns: minmax(230px, 1.3fr) minmax(145px, .8fr) minmax(125px, .7fr) auto auto; align-items: end; gap: 7px; }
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
th { height: 34px; padding: 0 10px; color: #91a097; background: #fafcfb; font-size: 7px; font-weight: 750; letter-spacing: .35px; white-space: nowrap; }
th:first-child, td:first-child { padding-left: 14px; }
td { min-width: 190px; height: 56px; padding: 8px 10px; border-top: 1px solid #f0f3f1; color: #5d6e64; font-size: 8px; }
td:first-child { min-width: 210px; }
.product-cell, .valuation-cell { display: grid; gap: 5px; }
.product-cell strong { color: #344a3e; font-size: 9px; }
.product-cell small { color: #97a29b; font-size: 7px; }
.valuation-cell strong { color: #334a3d; font-size: 10px; font-weight: 700; }
.valuation-cell small { color: #929e96; font-size: 7px; }
.valuation-cell--available strong { color: #16865b; }
.valuation-cell--expired strong { color: #bd3934; }
.empty-state { display: grid; min-height: 180px; justify-items: center; align-content: center; gap: 6px; color: #89968f; text-align: center; }
.empty-state > span { display: grid; width: 33px; height: 33px; place-items: center; border-radius: 10px; color: #16865b; background: #e8f5ee; font-size: 8px; font-weight: 750; }
.empty-state strong { color: #40544a; font-size: 10px; }
.empty-state small { max-width: 280px; font-size: 8px; line-height: 1.5; }
.empty-state button { border: 0; color: #16865b; background: transparent; font-size: 8px; }
.request-error { display: flex; align-items: center; justify-content: space-between; gap: 8px; padding: 10px 12px; border: 1px solid #f0d5d2; border-radius: 8px; color: #a4413a; background: #fff8f7; font-size: 8px; }
.request-error strong { font-size: 9px; }
.request-error button { padding: 5px 8px; border: 1px solid #efcdca; border-radius: 6px; color: #a3332d; background: white; font-size: 7px; }
.loading-row td { height: 45px; }
.loading-row span { display: block; width: 65%; height: 7px; border-radius: 4px; background: #eef3ef; }
@media (max-width: 850px) { .filter-form { grid-template-columns: 1fr 1fr auto auto; } .search-control { grid-column: 1 / -1; } }
@media (max-width: 620px) { .filter-form { grid-template-columns: 1fr 1fr; } .search-control, .filter-control { grid-column: 1 / -1; } }
</style>
