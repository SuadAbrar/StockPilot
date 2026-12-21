<script setup lang="ts">
import { onMounted, ref } from 'vue'
import ReportNavigation from '@/components/reports/ReportNavigation.vue'
import ReportPagination from '@/components/reports/ReportPagination.vue'
import { getApiErrorDetails } from '@/services/apiClient'
import { productService } from '@/services/productService'
import { reportService } from '@/services/reportService'
import type { PaginationMeta } from '@/types/api'
import type { Product } from '@/types/catalog'
import type { ExpiryReportRow } from '@/types/reports'

const rows = ref<ExpiryReportRow[]>([])
const products = ref<Product[]>([])
const pagination = ref<PaginationMeta | null>(null)
const withinDays = ref(30)
const productId = ref<number | undefined>()
const status = ref('')
const page = ref(1)
const loading = ref(false)
const optionsLoading = ref(false)
const error = ref<string | null>(null)
const optionsError = ref<string | null>(null)
const responseWithinDays = ref(30)

onMounted(() => { void loadReport(); void loadProducts() })

async function loadProducts(): Promise<void> {
  optionsLoading.value = true
  optionsError.value = null
  try {
    products.value = (await productService.getProducts({ search: '', per_page: 100, page: 1 })).data
  } catch (requestError: unknown) {
    optionsError.value = getApiErrorDetails(requestError).message
  } finally {
    optionsLoading.value = false
  }
}

async function loadReport(): Promise<void> {
  loading.value = true
  error.value = null
  try {
    const result = await reportService.getExpiry({ status: status.value ? status.value as 'expired' | 'expiring' | 'not_expired' : undefined, within_days: withinDays.value, product_id: productId.value, per_page: 15, page: page.value })
    rows.value = result.data
    pagination.value = result.meta
    responseWithinDays.value = result.within_days
  } catch (requestError: unknown) {
    error.value = getApiErrorDetails(requestError).message
  } finally {
    loading.value = false
  }
}

function applyFilters(): void { page.value = 1; void loadReport() }
function clearFilters(): void { status.value = ''; withinDays.value = 30; productId.value = undefined; page.value = 1; void loadReport() }
function changePage(nextPage: number): void { page.value = nextPage; void loadReport() }
function formatDate(value: string): string { const date = new Date(`${value}T00:00:00`); return Number.isNaN(date.getTime()) ? value : new Intl.DateTimeFormat('en', { day: '2-digit', month: 'short', year: 'numeric' }).format(date) }
function daysLabel(row: ExpiryReportRow): string { if (row.days_until_expiry < 0) { const days = Math.abs(row.days_until_expiry); return `${days} day${days === 1 ? '' : 's'} expired` } return row.days_until_expiry === 0 ? 'Expires today' : `${row.days_until_expiry} days` }
function statusLabel(value: ExpiryReportRow['expiry_status']): string { return value === 'not_expired' ? 'Not expired' : value === 'expiring' ? 'Expiring' : 'Expired' }
</script>

<template>
  <section class="report-page">
    <div class="report-heading"><div><p class="page-kicker">INVENTORY REPORTS</p><h2>Expiry report</h2><p class="page-subtitle">Review expiry dates and remaining quantities for every batch with stock.</p></div></div>
    <ReportNavigation />
    <div class="expiry-note"><span>i</span><p>Depleted batches are excluded. “Not expired” includes batches outside the selected expiring window.</p></div>
    <div class="filter-panel"><form class="filter-form" @submit.prevent="applyFilters"><label class="filter-control"><span>Expiry status</span><select v-model="status"><option value="">All statuses</option><option value="expired">Expired</option><option value="expiring">Expiring</option><option value="not_expired">Not expired</option></select></label><label class="filter-control"><span>Expiring window</span><select v-model.number="withinDays"><option :value="30">Within 30 days</option><option :value="60">Within 60 days</option><option :value="90">Within 90 days</option></select></label><label class="filter-control filter-control--product"><span>Product</span><select v-model.number="productId" :disabled="optionsLoading"><option :value="undefined">All products</option><option v-for="product in products" :key="product.id" :value="product.id">{{ product.name }} · {{ product.sku }}</option></select></label><button class="apply-button" type="submit" :disabled="loading">Apply</button><button class="clear-button" type="button" @click="clearFilters">Clear</button></form><p v-if="optionsError" class="filter-note" role="status">Product options unavailable: {{ optionsError }} <button type="button" @click="loadProducts">Try again</button></p></div>
    <div v-if="error" class="request-error" role="alert"><strong>Expiry report could not be loaded</strong><span>{{ error }}</span><button type="button" @click="loadReport">Try again</button></div>
    <section class="report-card"><div class="table-heading"><div><h3>Batch expiry status</h3><p>{{ loading && !pagination ? 'Loading report…' : pagination ? `${pagination.total} batches · expiring window ${responseWithinDays} days` : '' }}</p></div><span class="report-tag">Positive stock only</span></div><div class="table-scroll"><table><thead><tr><th>BATCH NUMBER</th><th>PRODUCT</th><th>SUPPLIER</th><th>EXPIRY DATE</th><th>TIME TO EXPIRY</th><th>REMAINING</th><th>STATUS</th></tr></thead>
      <tbody v-if="loading && rows.length === 0"><tr v-for="row in 5" :key="row" class="loading-row"><td v-for="col in 7" :key="col"><span></span></td></tr></tbody>
      <tbody v-else-if="!error && rows.length === 0"><tr><td colspan="7"><div class="empty-state"><span>✓</span><strong>No batches match this report</strong><small>Change the expiry status or product filter to see other batches.</small><button type="button" @click="clearFilters">Clear filters</button></div></td></tr></tbody>
      <tbody v-else><tr v-for="batch in rows" :key="batch.id"><td><strong class="batch-number">{{ batch.batch_number }}</strong></td><td><div class="product-cell"><strong>{{ batch.product.name }}</strong><small>{{ batch.product.generic_name || 'Generic name not set' }} · {{ batch.product.sku }}</small></div></td><td>{{ batch.supplier?.name ?? 'Not recorded' }}</td><td>{{ formatDate(batch.expiry_date) }}</td><td><span class="days-label" :class="`days-label--${batch.expiry_status}`">{{ daysLabel(batch) }}</span></td><td><strong>{{ batch.remaining_quantity.toLocaleString() }}</strong></td><td><span class="status-pill" :class="`status-pill--${batch.expiry_status}`">{{ statusLabel(batch.expiry_status) }}</span></td></tr></tbody>
    </table></div><ReportPagination :pagination="pagination" :loading="loading" @page="changePage" /></section>
  </section>
</template>

<style scoped>
.report-page { display: grid; max-width: 1420px; gap: 13px; margin: 0 auto; }
.page-kicker { margin: 0 0 5px; color: #16865b; font-size: 8px; font-weight: 750; letter-spacing: 1px; }
h2 { margin: 0; color: #172b27; font-size: 26px; font-weight: 730; letter-spacing: -.8px; }
.page-subtitle { margin: 6px 0 0; color: #7d8983; font-size: 9px; }
.expiry-note { display: flex; align-items: center; gap: 8px; padding: 8px 10px; border: 1px solid #e6ece8; border-radius: 8px; color: #738078; background: white; }
.expiry-note span { display: grid; width: 17px; height: 17px; flex: 0 0 17px; place-items: center; border-radius: 50%; color: #4d8060; background: #e8f5ee; font-family: Georgia, serif; font-size: 11px; font-style: italic; }
.expiry-note p { margin: 0; font-size: 8px; line-height: 1.4; }
.filter-panel, .report-card { overflow: hidden; border: 1px solid #e6ece8; border-radius: 11px; background: white; }
.filter-panel { padding: 10px; }
.filter-form { display: grid; grid-template-columns: minmax(130px, .7fr) minmax(140px, .7fr) minmax(230px, 1.2fr) auto auto; align-items: end; gap: 7px; }
.filter-control { display: grid; gap: 3px; color: #819088; font-size: 7px; }
.filter-control select { width: 100%; height: 35px; padding: 0 7px; border: 1px solid #e1e8e3; border-radius: 7px; outline: none; color: #394d43; background: white; font-size: 8px; }
.filter-control select:focus { border-color: #56a982; box-shadow: 0 0 0 3px #16865b16; }
.filter-control select:disabled { color: #9ba69f; background: #f8faf9; }
.apply-button, .clear-button { height: 35px; padding: 0 9px; border-radius: 7px; font-size: 8px; font-weight: 650; white-space: nowrap; }
.apply-button { border: 1px solid #dbe9e0; color: #246c49; background: #f3faf5; }
.apply-button:disabled { opacity: .6; }
.clear-button { border: 1px solid transparent; color: #748179; background: transparent; }
.filter-note { margin: 7px 2px 0; color: #a4413a; font-size: 8px; }
.filter-note button { border: 0; color: #a3332d; background: transparent; font-size: inherit; font-weight: 650; }
.table-heading { display: flex; min-height: 55px; align-items: center; justify-content: space-between; gap: 8px; padding: 10px 13px; border-bottom: 1px solid #edf1ee; }
.table-heading h3 { margin: 0; color: #253c32; font-size: 11px; }
.table-heading p { margin: 4px 0 0; color: #8d9992; font-size: 8px; }
.report-tag { padding: 5px 7px; border-radius: 6px; color: #4e7560; background: #f1f8f3; font-size: 7px; font-weight: 650; }
.table-scroll { overflow-x: auto; }
table { width: 100%; border-collapse: collapse; text-align: left; }
th { height: 34px; padding: 0 8px; color: #91a097; background: #fafcfb; font-size: 7px; font-weight: 750; letter-spacing: .3px; white-space: nowrap; }
th:first-child, td:first-child { padding-left: 13px; }
td { height: 51px; padding: 7px 8px; border-top: 1px solid #f0f3f1; color: #5d6e64; font-size: 8px; white-space: nowrap; }
.batch-number { color: #40584a; font-size: 8px; }
.product-cell { display: grid; max-width: 210px; gap: 4px; }
.product-cell strong { overflow: hidden; color: #344a3e; font-size: 8px; text-overflow: ellipsis; }
.product-cell small { overflow: hidden; color: #97a29b; font-size: 7px; text-overflow: ellipsis; }
.days-label { font-size: 8px; font-weight: 650; }
.days-label--expired { color: #bd3934; }
.days-label--expiring { color: #a37112; }
.days-label--not_expired { color: #397b56; }
.status-pill { display: inline-flex; padding: 5px 7px; border-radius: 6px; font-size: 7px; font-weight: 650; }
.status-pill--expired { color: #b13d37; background: #fff0ee; }
.status-pill--expiring { color: #987020; background: #fff7e8; }
.status-pill--not_expired { color: #357554; background: #eff8f1; }
.empty-state { display: grid; min-height: 180px; justify-items: center; align-content: center; gap: 6px; color: #89968f; text-align: center; }
.empty-state > span { display: grid; width: 33px; height: 33px; place-items: center; border-radius: 10px; color: #16865b; background: #e8f5ee; font-size: 12px; }
.empty-state strong { color: #40544a; font-size: 10px; }
.empty-state small { max-width: 280px; font-size: 8px; line-height: 1.5; }
.empty-state button { border: 0; color: #16865b; background: transparent; font-size: 8px; }
.request-error { display: flex; align-items: center; justify-content: space-between; gap: 8px; padding: 10px 12px; border: 1px solid #f0d5d2; border-radius: 8px; color: #a4413a; background: #fff8f7; font-size: 8px; }
.request-error strong { font-size: 9px; }
.request-error button { padding: 5px 8px; border: 1px solid #efcdca; border-radius: 6px; color: #a3332d; background: white; font-size: 7px; }
.loading-row td { height: 45px; }
.loading-row span { display: block; width: 65%; height: 7px; border-radius: 4px; background: #eef3ef; }
@media (max-width: 900px) { .filter-form { grid-template-columns: 1fr 1fr auto auto; } .filter-control--product { grid-column: 1 / -1; } }
@media (max-width: 620px) { .filter-form { grid-template-columns: 1fr 1fr; } .filter-control { grid-column: 1 / -1; } }
</style>
