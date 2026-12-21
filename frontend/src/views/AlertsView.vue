<script setup lang="ts">
import { computed, onMounted, reactive, ref } from 'vue'
import { alertService } from '@/services/alertService'
import { getApiErrorDetails } from '@/services/apiClient'
import { productService } from '@/services/productService'
import { useCategoryStore } from '@/stores/categories'
import type { PaginationMeta } from '@/types/api'
import type { InventoryBatch } from '@/types/batches'
import type { LowStockAlert } from '@/types/alerts'
import type { Product } from '@/types/catalog'

type AlertTab = 'low-stock' | 'expiring' | 'expired'

const categoryStore = useCategoryStore()
const activeTab = ref<AlertTab>('low-stock')
const lowStockItems = ref<LowStockAlert[]>([])
const expiringItems = ref<InventoryBatch[]>([])
const expiredItems = ref<InventoryBatch[]>([])
const lowStockPagination = ref<PaginationMeta | null>(null)
const expiringPagination = ref<PaginationMeta | null>(null)
const expiredPagination = ref<PaginationMeta | null>(null)
const products = ref<Product[]>([])
const loading = ref(false)
const optionsLoading = ref(false)
const error = ref<string | null>(null)
const optionsError = ref<string | null>(null)
const query = reactive({ search: '', category_id: undefined as number | undefined, product_id: undefined as number | undefined, within_days: 30, page: 1 })

const pagination = computed(() => activeTab.value === 'low-stock' ? lowStockPagination.value : activeTab.value === 'expiring' ? expiringPagination.value : expiredPagination.value)
const paginationLabel = computed(() => pagination.value ? `Showing ${pagination.value.from ?? 0}–${pagination.value.to ?? 0} of ${pagination.value.total} alerts` : '')
const tabCount = computed(() => pagination.value?.total ?? null)

onMounted(() => {
  void loadFilterOptions()
  void loadAlerts()
})

async function loadFilterOptions(): Promise<void> {
  optionsLoading.value = true
  optionsError.value = null
  try {
    const [productResult] = await Promise.all([
      productService.getProducts({ search: '', per_page: 100, page: 1 }),
      categoryStore.fetchCategories(),
    ])
    products.value = productResult.data
    if (categoryStore.error) optionsError.value = categoryStore.error
  } catch (requestError: unknown) {
    optionsError.value = getApiErrorDetails(requestError).message
  } finally {
    optionsLoading.value = false
  }
}

async function loadAlerts(): Promise<void> {
  loading.value = true
  error.value = null
  try {
    if (activeTab.value === 'low-stock') {
      const result = await alertService.getLowStock({ search: query.search || undefined, category_id: query.category_id, per_page: 15, page: query.page })
      lowStockItems.value = result.data
      lowStockPagination.value = result.meta
    } else if (activeTab.value === 'expiring') {
      const result = await alertService.getExpiring({ within_days: query.within_days, product_id: query.product_id, per_page: 15, page: query.page })
      expiringItems.value = result.data
      expiringPagination.value = result.meta
    } else {
      const result = await alertService.getExpired({ product_id: query.product_id, per_page: 15, page: query.page })
      expiredItems.value = result.data
      expiredPagination.value = result.meta
    }
  } catch (requestError: unknown) {
    error.value = getApiErrorDetails(requestError).message
  } finally {
    loading.value = false
  }
}

function selectTab(tab: AlertTab): void {
  if (activeTab.value === tab) return
  activeTab.value = tab
  query.page = 1
  void loadAlerts()
}

function applyFilters(): void {
  query.page = 1
  void loadAlerts()
}

function clearFilters(): void {
  query.search = ''
  query.category_id = undefined
  query.product_id = undefined
  query.within_days = 30
  query.page = 1
  void loadAlerts()
}

function changePage(page: number): void {
  query.page = page
  void loadAlerts()
}

function formatDate(value: string): string {
  const date = new Date(`${value}T00:00:00`)
  return Number.isNaN(date.getTime()) ? value : new Intl.DateTimeFormat('en', { day: '2-digit', month: 'short', year: 'numeric' }).format(date)
}

function expiryLabel(batch: InventoryBatch): string {
  if (batch.is_expired) {
    const days = Math.abs(batch.days_until_expiry)
    return `${days} day${days === 1 ? '' : 's'} expired`
  }
  if (batch.days_until_expiry === 0) return 'Expires today'
  return `${batch.days_until_expiry} days remaining`
}

function stockStatus(product: LowStockAlert): string {
  return product.available_stock === 0 ? 'Out of stock' : 'Low stock'
}
</script>

<template>
  <section class="alerts-page">
    <div class="page-heading"><div><p class="page-kicker">INVENTORY HEALTH</p><h2>Alerts</h2><p class="page-subtitle">Review medicines below reorder level and batches approaching or past expiry.</p></div><span class="alert-guide">Each alert includes a clear status and quantity.</span></div>

    <nav class="alert-tabs" aria-label="Inventory alerts"><button type="button" :class="{ 'alert-tab--active': activeTab === 'low-stock' }" :aria-selected="activeTab === 'low-stock'" role="tab" @click="selectTab('low-stock')"><span class="tab-dot tab-dot--low"></span>Low stock<span v-if="activeTab === 'low-stock' && tabCount !== null" class="tab-count">{{ tabCount }}</span></button><button type="button" :class="{ 'alert-tab--active': activeTab === 'expiring' }" :aria-selected="activeTab === 'expiring'" role="tab" @click="selectTab('expiring')"><span class="tab-dot tab-dot--soon"></span>Expiring soon<span v-if="activeTab === 'expiring' && tabCount !== null" class="tab-count">{{ tabCount }}</span></button><button type="button" :class="{ 'alert-tab--active': activeTab === 'expired' }" :aria-selected="activeTab === 'expired'" role="tab" @click="selectTab('expired')"><span class="tab-dot tab-dot--expired"></span>Expired stock<span v-if="activeTab === 'expired' && tabCount !== null" class="tab-count">{{ tabCount }}</span></button></nav>

    <div class="filter-panel"><form v-if="activeTab === 'low-stock'" class="filter-form filter-form--low" @submit.prevent="applyFilters"><label class="search-control"><span aria-hidden="true">⌕</span><input v-model.trim="query.search" type="search" placeholder="Search product name, generic name or SKU" aria-label="Search low-stock products" /></label><label class="filter-control"><span>Category</span><select v-model.number="query.category_id" :disabled="optionsLoading"><option :value="undefined">All categories</option><option v-for="category in categoryStore.categories" :key="category.id" :value="category.id">{{ category.name }}</option></select></label><button class="apply-button" type="submit" :disabled="loading">Apply</button><button class="clear-button" type="button" @click="clearFilters">Clear</button></form>
      <form v-else class="filter-form filter-form--expiry" @submit.prevent="applyFilters"><label v-if="activeTab === 'expiring'" class="filter-control"><span>Expiry window</span><select v-model.number="query.within_days"><option :value="30">Next 30 days</option><option :value="60">Next 60 days</option><option :value="90">Next 90 days</option></select></label><label class="filter-control"><span>Product</span><select v-model.number="query.product_id" :disabled="optionsLoading"><option :value="undefined">All products</option><option v-for="product in products" :key="product.id" :value="product.id">{{ product.name }} · {{ product.sku }}</option></select></label><button class="apply-button" type="submit" :disabled="loading">Apply</button><button class="clear-button" type="button" @click="clearFilters">Clear</button></form>
      <p v-if="optionsError" class="filter-note" role="status">Some filter options are unavailable: {{ optionsError }} <button type="button" @click="loadFilterOptions">Try again</button></p>
    </div>

    <div v-if="error" class="request-error" role="alert"><div><strong>Alerts could not be loaded</strong><span>{{ error }}</span></div><button type="button" @click="loadAlerts">Try again</button></div>

    <section class="alert-card"><div class="table-heading"><div><h3>{{ activeTab === 'low-stock' ? 'Products at or below reorder level' : activeTab === 'expiring' ? `Batches expiring within ${query.within_days} days` : 'Expired batches with stock remaining' }}</h3><p>{{ loading && !pagination ? 'Loading alerts…' : paginationLabel }}</p></div><span class="severity-label" :class="`severity-label--${activeTab}`">{{ activeTab === 'low-stock' ? 'Replenish' : activeTab === 'expiring' ? 'Review soon' : 'Action required' }}</span></div>
      <div class="table-scroll">
        <table v-if="activeTab === 'low-stock'"><thead><tr><th>PRODUCT</th><th>CATEGORY</th><th>AVAILABLE</th><th>REORDER LEVEL</th><th>SHORTAGE</th><th>STATUS</th></tr></thead>
          <tbody v-if="loading && lowStockItems.length === 0"><tr v-for="row in 4" :key="row" class="loading-row"><td v-for="col in 6" :key="col"><span></span></td></tr></tbody>
          <tbody v-else-if="!error && lowStockItems.length === 0"><tr><td colspan="6"><div class="empty-state"><span>✓</span><strong>No low-stock products</strong><small>Active products are currently above their reorder thresholds.</small></div></td></tr></tbody>
          <tbody v-else><tr v-for="product in lowStockItems" :key="product.id"><td><div class="product-cell"><strong>{{ product.name }}</strong><small>{{ product.generic_name || 'Generic name not set' }} · {{ product.sku }}</small></div></td><td>{{ product.category?.name ?? 'Unassigned' }}</td><td><strong>{{ product.available_stock.toLocaleString() }}</strong></td><td>{{ product.reorder_level.toLocaleString() }}</td><td><strong class="shortage-value">{{ product.shortage_quantity.toLocaleString() }}</strong></td><td><span class="alert-status" :class="product.available_stock === 0 ? 'alert-status--critical' : 'alert-status--warning'">{{ stockStatus(product) }}</span></td></tr></tbody>
        </table>
        <table v-else><thead><tr><th>PRODUCT</th><th>BATCH</th><th>SUPPLIER</th><th>EXPIRY DATE</th><th>DAYS</th><th>REMAINING</th><th>STATUS</th></tr></thead>
          <tbody v-if="loading && (activeTab === 'expiring' ? expiringItems.length === 0 : expiredItems.length === 0)"><tr v-for="row in 4" :key="row" class="loading-row"><td v-for="col in 7" :key="col"><span></span></td></tr></tbody>
          <tbody v-else-if="!error && (activeTab === 'expiring' ? expiringItems.length === 0 : expiredItems.length === 0)"><tr><td colspan="7"><div class="empty-state"><span>{{ activeTab === 'expiring' ? '✓' : 'Rx' }}</span><strong>{{ activeTab === 'expiring' ? 'No batches in this expiry window' : 'No expired stock found' }}</strong><small>{{ activeTab === 'expiring' ? 'Positive stock batches are outside the selected window.' : 'There are no expired batches with quantity remaining.' }}</small></div></td></tr></tbody>
          <tbody v-else><tr v-for="batch in activeTab === 'expiring' ? expiringItems : expiredItems" :key="batch.id"><td><div class="product-cell"><strong>{{ batch.product?.name ?? 'Product unavailable' }}</strong><small>{{ batch.product?.sku ?? `Product #${batch.product_id}` }}</small></div></td><td><strong class="batch-number">{{ batch.batch_number }}</strong></td><td>{{ batch.supplier?.name ?? 'Not recorded' }}</td><td>{{ formatDate(batch.expiry_date) }}</td><td><span class="days-label" :class="batch.is_expired ? 'days-label--expired' : batch.days_until_expiry <= 30 ? 'days-label--soon' : 'days-label--ok'">{{ expiryLabel(batch) }}</span></td><td><strong>{{ batch.quantity_on_hand.toLocaleString() }}</strong> <small>{{ batch.product?.unit ?? 'units' }}</small></td><td><span class="alert-status" :class="batch.is_expired ? 'alert-status--critical' : 'alert-status--warning'">{{ batch.is_expired ? 'Expired' : batch.days_until_expiry === 0 ? 'Expires today' : 'Expiring' }}</span></td></tr></tbody>
        </table>
      </div>
      <div v-if="pagination && pagination.total > 0" class="table-pagination"><span>{{ paginationLabel }}</span><div><button type="button" :disabled="loading || pagination.current_page <= 1" @click="changePage(pagination.current_page - 1)">← Previous</button><span>Page {{ pagination.current_page }} of {{ pagination.last_page }}</span><button type="button" :disabled="loading || pagination.current_page >= pagination.last_page" @click="changePage(pagination.current_page + 1)">Next →</button></div></div>
    </section>
  </section>
</template>

<style scoped>
.alerts-page { display: grid; max-width: 1420px; gap: 14px; margin: 0 auto; }
.page-heading { display: flex; align-items: flex-end; justify-content: space-between; gap: 12px; }
.page-kicker { margin: 0 0 5px; color: #16865b; font-size: 8px; font-weight: 750; letter-spacing: 1px; }
h2 { margin: 0; color: #172b27; font-size: 27px; font-weight: 730; letter-spacing: -.8px; }
.page-subtitle { margin: 6px 0 0; color: #7d8983; font-size: 10px; }
.alert-guide { padding: 7px 9px; border: 1px solid #e5ece7; border-radius: 7px; color: #708078; background: white; font-size: 8px; white-space: nowrap; }
.alert-tabs { display: flex; gap: 5px; padding: 5px; border: 1px solid #e6ece8; border-radius: 10px; background: white; }
.alert-tab { display: inline-flex; min-height: 34px; align-items: center; gap: 7px; padding: 0 10px; border: 1px solid transparent; border-radius: 7px; color: #75837b; background: transparent; font-size: 9px; font-weight: 600; }
.alert-tab--active { border-color: #e1ece4; color: #285940; background: #f4faf5; }
.tab-dot { width: 6px; height: 6px; border-radius: 50%; }
.tab-dot--low { background: #f0aa2b; }
.tab-dot--soon { background: #f59e0b; }
.tab-dot--expired { background: #dc2626; }
.tab-count { display: grid; min-width: 17px; height: 17px; place-items: center; padding: 0 4px; border-radius: 9px; color: #4c6556; background: #e7f1ea; font-size: 7px; }
.filter-panel, .alert-card { overflow: hidden; border: 1px solid #e6ece8; border-radius: 11px; background: white; }
.filter-panel { padding: 10px; }
.filter-form { display: grid; grid-template-columns: minmax(230px, 1fr) minmax(160px, .7fr) auto auto; align-items: end; gap: 8px; }
.filter-form--expiry { grid-template-columns: minmax(170px, .55fr) minmax(230px, 1fr) auto auto; }
.search-control, .filter-control { position: relative; display: grid; height: 35px; align-items: center; }
.search-control > span { position: absolute; left: 9px; color: #98a39d; font-size: 16px; }
.search-control input, .filter-control select { width: 100%; height: 35px; border: 1px solid #e1e8e3; border-radius: 7px; outline: none; color: #394d43; background: white; font-size: 8px; }
.search-control input { padding: 0 9px 0 29px; }
.filter-control { gap: 3px; }
.filter-control > span { color: #819088; font-size: 7px; }
.filter-control select { padding: 0 8px; }
.apply-button, .clear-button { height: 35px; padding: 0 10px; border-radius: 7px; font-size: 8px; font-weight: 650; white-space: nowrap; }
.apply-button { border: 1px solid #dbe9e0; color: #246c49; background: #f3faf5; }
.apply-button:disabled { opacity: .6; }
.clear-button { border: 1px solid transparent; color: #748179; background: transparent; }
.filter-note { margin: 7px 2px 0; color: #a4413a; font-size: 8px; }
.filter-note button { border: 0; color: #a3332d; background: transparent; font-size: inherit; font-weight: 650; }
.request-error { display: flex; align-items: center; justify-content: space-between; gap: 10px; padding: 11px 13px; border: 1px solid #f0d5d2; border-radius: 9px; color: #a4413a; background: #fff8f7; }
.request-error div { display: grid; gap: 4px; font-size: 9px; }
.request-error strong { font-size: 10px; }
.request-error button { padding: 6px 9px; border: 1px solid #efcdca; border-radius: 7px; color: #a3332d; background: white; font-size: 8px; }
.table-heading { display: flex; min-height: 56px; align-items: center; justify-content: space-between; gap: 8px; padding: 10px 14px; border-bottom: 1px solid #edf1ee; }
.table-heading h3 { margin: 0; color: #253c32; font-size: 11px; }
.table-heading p { margin: 4px 0 0; color: #8d9992; font-size: 8px; }
.severity-label { padding: 5px 7px; border-radius: 6px; font-size: 7px; font-weight: 650; white-space: nowrap; }
.severity-label--low-stock { color: #987020; background: #fff7e8; }
.severity-label--expiring { color: #9a6d13; background: #fff7e8; }
.severity-label--expired { color: #b13d37; background: #fff0ee; }
.table-scroll { overflow-x: auto; }
table { width: 100%; border-collapse: collapse; text-align: left; }
th { height: 34px; padding: 0 8px; color: #91a097; background: #fafcfb; font-size: 7px; font-weight: 750; letter-spacing: .35px; white-space: nowrap; }
th:first-child, td:first-child { padding-left: 14px; }
td { height: 53px; padding: 7px 8px; border-top: 1px solid #f0f3f1; color: #627168; font-size: 8px; white-space: nowrap; }
.product-cell { display: grid; max-width: 230px; gap: 4px; }
.product-cell strong { overflow: hidden; color: #354b3f; font-size: 8px; text-overflow: ellipsis; }
.product-cell small { overflow: hidden; color: #96a19b; font-size: 7px; text-overflow: ellipsis; }
.batch-number { color: #40584a; font-size: 8px; }
.shortage-value { color: #ad6d1b; font-size: 9px; }
.days-label { font-size: 8px; font-weight: 650; }
.days-label--ok { color: #397b56; }
.days-label--soon { color: #a37112; }
.days-label--expired { color: #bd3934; }
.alert-status { display: inline-flex; padding: 5px 7px; border-radius: 6px; font-size: 7px; font-weight: 650; }
.alert-status--warning { color: #987020; background: #fff7e8; }
.alert-status--critical { color: #b13d37; background: #fff0ee; }
.empty-state { display: grid; min-height: 190px; justify-items: center; align-content: center; gap: 7px; color: #89968f; text-align: center; }
.empty-state > span { display: grid; width: 34px; height: 34px; place-items: center; border-radius: 10px; color: #16865b; background: #e8f5ee; font-size: 13px; font-weight: 750; }
.empty-state strong { color: #40544a; font-size: 10px; }
.empty-state small { max-width: 290px; font-size: 8px; line-height: 1.5; }
.table-pagination { display: flex; min-height: 46px; align-items: center; justify-content: space-between; gap: 9px; padding: 7px 13px; border-top: 1px solid #edf1ee; color: #8a9690; font-size: 8px; }
.table-pagination > div { display: flex; align-items: center; gap: 8px; }
.table-pagination button { padding: 5px 7px; border: 1px solid #e0e8e3; border-radius: 6px; color: #496055; background: white; font-size: 7px; }
.table-pagination button:disabled { opacity: .4; }
.loading-row td { height: 45px; }
.loading-row span { display: block; width: 65%; height: 7px; border-radius: 4px; background: #eef3ef; }
@media (max-width: 1000px) { .filter-form, .filter-form--expiry { grid-template-columns: 1fr 1fr auto auto; } .search-control { grid-column: 1 / -1; } }
@media (max-width: 680px) { .page-heading { align-items: flex-start; flex-direction: column; } .alert-guide { white-space: normal; } .alert-tabs { overflow-x: auto; } .alert-tab { flex: 0 0 auto; } .filter-form, .filter-form--expiry { grid-template-columns: 1fr 1fr; } .search-control { grid-column: 1 / -1; } .filter-control { grid-column: 1 / -1; } .table-pagination { align-items: flex-start; flex-direction: column; } .table-pagination > div { width: 100%; justify-content: space-between; } }
</style>
