<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { getApiErrorDetails } from '@/services/apiClient'
import { productService } from '@/services/productService'
import { supplierService } from '@/services/supplierService'
import { useBatchStore } from '@/stores/batches'
import type { Product } from '@/types/catalog'
import type { Supplier } from '@/types/suppliers'
import type { InventoryBatch } from '@/types/batches'

const batchStore = useBatchStore()
const products = ref<Product[]>([])
const suppliers = ref<Supplier[]>([])
const optionsLoading = ref(false)
const optionsError = ref<string | null>(null)

const paginationLabel = computed(() => {
  const page = batchStore.pagination
  return page ? `Showing ${page.from ?? 0}–${page.to ?? 0} of ${page.total} batches` : ''
})

onMounted(() => {
  void batchStore.fetchBatches()
  void loadFilterOptions()
})

async function loadFilterOptions(): Promise<void> {
  optionsLoading.value = true
  optionsError.value = null

  try {
    const [productResult, supplierResult] = await Promise.all([
      productService.getProducts({ search: '', per_page: 100, page: 1 }),
      supplierService.getSuppliers({ search: '', per_page: 100, page: 1 }),
    ])
    products.value = productResult.data
    suppliers.value = supplierResult.data
  } catch (error: unknown) {
    optionsError.value = getApiErrorDetails(error).message
  } finally {
    optionsLoading.value = false
  }
}

function applyFilters(): void {
  batchStore.query.page = 1
  void batchStore.fetchBatches()
}

function clearFilters(): void {
  batchStore.query.search = ''
  batchStore.query.product_id = undefined
  batchStore.query.supplier_id = undefined
  batchStore.query.status_filter = ''
  batchStore.query.page = 1
  void batchStore.fetchBatches()
}

function changePage(page: number): void {
  batchStore.query.page = page
  void batchStore.fetchBatches()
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
  return batch.days_until_expiry <= 30 ? `Expiring in ${batch.days_until_expiry} days` : `${batch.days_until_expiry} days remaining`
}

function expiryClass(batch: InventoryBatch): string {
  if (batch.is_expired) return 'expiry-badge--expired'
  if (batch.days_until_expiry <= 30) return 'expiry-badge--soon'
  return 'expiry-badge--ok'
}

function batchStockLabel(batch: InventoryBatch): string {
  if (batch.quantity_on_hand === 0) return 'Depleted'
  return batch.is_expired ? 'Expired stock' : 'Available'
}
</script>

<template>
  <section class="batches-page">
    <div class="page-toolbar"><div><p class="page-kicker">INVENTORY TRACEABILITY</p><h2>Batches &amp; expiry</h2><p class="page-subtitle">Track medicine lots, remaining quantities, suppliers, and expiry dates.</p></div><span class="fefo-tag">Expiry date · FEFO order</span></div>

    <div class="filter-panel"><form class="filter-form" @submit.prevent="applyFilters">
      <label class="search-control"><span aria-hidden="true">⌕</span><input v-model.trim="batchStore.query.search" type="search" aria-label="Search batch number or product" placeholder="Search batch number, product or SKU" /></label>
      <label class="filter-control"><span>Product</span><select v-model.number="batchStore.query.product_id" :disabled="optionsLoading"><option :value="undefined">All products</option><option v-for="product in products" :key="product.id" :value="product.id">{{ product.name }} · {{ product.sku }}</option></select></label>
      <label class="filter-control"><span>Supplier</span><select v-model.number="batchStore.query.supplier_id" :disabled="optionsLoading"><option :value="undefined">All suppliers</option><option v-for="supplier in suppliers" :key="supplier.id" :value="supplier.id">{{ supplier.name }}</option></select></label>
      <label class="filter-control"><span>Expiry / stock status</span><select v-model="batchStore.query.status_filter"><option value="">All batches</option><option value="available">Available stock</option><option value="expiring_30">Expiring within 30 days</option><option value="expiring_60">Expiring within 60 days</option><option value="expiring_90">Expiring within 90 days</option><option value="expired">Expired stock</option><option value="depleted">Depleted batches</option></select></label>
      <button class="apply-button" type="submit" :disabled="batchStore.loading">Apply filters</button><button class="clear-button" type="button" @click="clearFilters">Clear</button>
    </form><p v-if="optionsError" class="filter-note" role="status">Product or supplier options could not be loaded: {{ optionsError }} <button type="button" @click="loadFilterOptions">Try again</button></p></div>

    <div v-if="batchStore.error" class="request-error" role="alert"><div><strong>Batches could not be loaded</strong><span>{{ batchStore.error }}</span></div><button type="button" @click="batchStore.fetchBatches()">Try again</button></div>

    <section class="batch-table-card"><div class="table-heading"><div><h3>Inventory batches</h3><p>{{ batchStore.loading && !batchStore.pagination ? 'Loading batches…' : paginationLabel }}</p></div><span class="fefo-order">Earliest expiry first</span></div>
      <div class="table-scroll"><table><thead><tr><th>PRODUCT</th><th>BATCH NUMBER</th><th>SUPPLIER</th><th>EXPIRY</th><th>REMAINING</th><th>UNIT COST</th><th>STOCK STATUS</th></tr></thead>
        <tbody v-if="batchStore.loading && batchStore.batches.length === 0"><tr v-for="row in 5" :key="row" class="loading-row"><td v-for="column in 7" :key="column"><span></span></td></tr></tbody>
        <tbody v-else-if="!batchStore.error && batchStore.batches.length === 0"><tr><td colspan="7"><div class="empty-state"><span>Rx</span><strong>No batches match these filters</strong><small>Try a different product, supplier, search term, or expiry status.</small><button type="button" @click="clearFilters">Clear filters</button></div></td></tr></tbody>
        <tbody v-else><tr v-for="batch in batchStore.batches" :key="batch.id">
          <td><div class="product-cell"><strong>{{ batch.product?.name ?? 'Product unavailable' }}</strong><small>{{ batch.product?.sku ?? `Product #${batch.product_id}` }}</small></div></td>
          <td><strong class="batch-number">{{ batch.batch_number }}</strong></td>
          <td>{{ batch.supplier?.name ?? 'Not recorded' }}</td>
          <td><div class="expiry-cell"><strong>{{ formatDate(batch.expiry_date) }}</strong><span class="expiry-badge" :class="expiryClass(batch)"><i></i>{{ expiryLabel(batch) }}</span></div></td>
          <td><strong class="quantity-value">{{ batch.quantity_on_hand.toLocaleString() }}</strong><small class="quantity-unit">{{ batch.product?.unit ?? 'units' }}</small></td>
          <td class="cost-value">ETB {{ Number(batch.unit_cost).toFixed(2) }}</td>
          <td><span class="stock-status" :class="{ 'stock-status--empty': batch.quantity_on_hand === 0, 'stock-status--expired': batch.is_expired && batch.quantity_on_hand > 0 }">{{ batchStockLabel(batch) }}</span></td>
        </tr></tbody>
      </table></div>
      <div v-if="batchStore.pagination && batchStore.pagination.total > 0" class="table-pagination"><span>{{ paginationLabel }}</span><div><button type="button" :disabled="batchStore.loading || batchStore.pagination.current_page <= 1" @click="changePage(batchStore.pagination.current_page - 1)">← Previous</button><span>Page {{ batchStore.pagination.current_page }} of {{ batchStore.pagination.last_page }}</span><button type="button" :disabled="batchStore.loading || batchStore.pagination.current_page >= batchStore.pagination.last_page" @click="changePage(batchStore.pagination.current_page + 1)">Next →</button></div></div>
    </section>
  </section>
</template>

<style scoped>
.batches-page { display: grid; max-width: 1420px; gap: 16px; margin: 0 auto; }
.page-toolbar { display: flex; align-items: flex-end; justify-content: space-between; gap: 14px; }
.page-kicker { margin: 0 0 5px; color: #16865b; font-size: 8px; font-weight: 750; letter-spacing: 1px; }
h2 { margin: 0; color: #172b27; font-size: 27px; font-weight: 730; letter-spacing: -.8px; }
.page-subtitle { margin: 6px 0 0; color: #7d8983; font-size: 10px; }
.fefo-tag, .fefo-order { padding: 6px 9px; border: 1px solid #e2ede6; border-radius: 7px; color: #447a59; background: #f4faf5; font-size: 8px; font-weight: 650; white-space: nowrap; }
.filter-panel, .batch-table-card { overflow: hidden; border: 1px solid #e6ece8; border-radius: 12px; background: white; }
.filter-panel { padding: 12px; }
.filter-form { display: grid; grid-template-columns: minmax(190px, 1.1fr) minmax(150px, 1fr) minmax(155px, 1fr) minmax(155px, 1fr) auto auto; align-items: end; gap: 8px; }
.search-control, .filter-control { position: relative; display: grid; height: 37px; align-items: center; }
.search-control > span { position: absolute; left: 10px; color: #98a39d; font-size: 17px; }
.search-control input, .filter-control select { width: 100%; height: 37px; border: 1px solid #e1e8e3; border-radius: 8px; outline: none; color: #394d43; background: white; font-size: 9px; }
.search-control input { padding: 0 9px 0 31px; }
.filter-control { gap: 3px; }
.filter-control > span { color: #819088; font-size: 8px; }
.filter-control select { padding: 0 7px; }
.search-control input:focus, .filter-control select:focus { border-color: #56a982; box-shadow: 0 0 0 3px #16865b16; }
.filter-control select:disabled { color: #9ba69f; background: #f8faf9; }
.apply-button, .clear-button { height: 37px; padding: 0 10px; border-radius: 8px; font-size: 8px; font-weight: 650; white-space: nowrap; }
.apply-button { border: 1px solid #dbe9e0; color: #246c49; background: #f3faf5; }
.apply-button:disabled { opacity: .6; }
.clear-button { border: 1px solid transparent; color: #748179; background: transparent; }
.filter-note { display: flex; align-items: center; gap: 6px; margin: 8px 2px 0; color: #a4413a; font-size: 8px; }
.filter-note button { padding: 2px 4px; border: 0; color: #a3332d; background: transparent; font-size: 8px; font-weight: 650; }
.request-error { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 12px 14px; border: 1px solid #f0d5d2; border-radius: 9px; color: #a4413a; background: #fff8f7; }
.request-error div { display: grid; gap: 4px; font-size: 9px; }
.request-error strong { font-size: 10px; }
.request-error button { padding: 6px 9px; border: 1px solid #efcdca; border-radius: 7px; color: #a3332d; background: white; font-size: 8px; }
.table-heading { display: flex; min-height: 59px; align-items: center; justify-content: space-between; padding: 11px 16px; border-bottom: 1px solid #edf1ee; }
.table-heading h3 { margin: 0; color: #253c32; font-size: 12px; }
.table-heading p { margin: 4px 0 0; color: #8d9992; font-size: 9px; }
.table-scroll { overflow-x: auto; }
table { width: 100%; border-collapse: collapse; text-align: left; }
th { height: 35px; padding: 0 9px; color: #91a097; background: #fafcfb; font-size: 7px; font-weight: 750; letter-spacing: .4px; white-space: nowrap; }
th:first-child, td:first-child { padding-left: 15px; }
td { height: 59px; padding: 8px 9px; border-top: 1px solid #f0f3f1; color: #5f7066; font-size: 8px; white-space: nowrap; }
.product-cell { display: grid; max-width: 175px; gap: 4px; }
.product-cell strong { overflow: hidden; color: #33493e; font-size: 9px; text-overflow: ellipsis; }
.product-cell small { color: #98a39d; font-size: 7px; }
.batch-number { color: #3e5949; font-size: 8px; font-weight: 650; }
.expiry-cell { display: grid; gap: 5px; }
.expiry-cell strong { color: #4a5e52; font-size: 8px; font-weight: 600; }
.expiry-badge { display: inline-flex; align-items: center; gap: 4px; font-size: 7px; font-weight: 650; }
.expiry-badge i { width: 5px; height: 5px; border-radius: 50%; background: currentColor; }
.expiry-badge--ok { color: #397b56; }
.expiry-badge--soon { color: #a37112; }
.expiry-badge--expired { color: #bd3934; }
.quantity-value { color: #334a3d; font-size: 10px; }
.quantity-unit { padding-left: 3px; color: #98a39d; font-size: 7px; }
.cost-value { color: #42584a; font-weight: 600; }
.stock-status { display: inline-flex; padding: 5px 7px; border-radius: 6px; color: #357554; background: #eff8f1; font-size: 7px; font-weight: 650; }
.stock-status--empty { color: #68776e; background: #f1f4f2; }
.stock-status--expired { color: #b13d37; background: #fff0ee; }
.empty-state { display: grid; min-height: 210px; justify-items: center; align-content: center; gap: 7px; color: #89968f; text-align: center; white-space: normal; }
.empty-state > span { display: grid; width: 37px; height: 37px; place-items: center; border-radius: 11px; color: #16865b; background: #e8f5ee; font-size: 12px; font-weight: 750; }
.empty-state strong { color: #40544a; font-size: 11px; }
.empty-state small { max-width: 300px; font-size: 9px; line-height: 1.5; }
.empty-state button { border: 0; color: #16865b; background: transparent; font-size: 9px; font-weight: 650; }
.table-pagination { display: flex; min-height: 49px; align-items: center; justify-content: space-between; gap: 10px; padding: 8px 15px; border-top: 1px solid #edf1ee; color: #8a9690; font-size: 8px; }
.table-pagination > div { display: flex; align-items: center; gap: 9px; }
.table-pagination button { padding: 6px 8px; border: 1px solid #e0e8e3; border-radius: 6px; color: #496055; background: white; font-size: 8px; }
.table-pagination button:disabled { opacity: .4; }
.loading-row td { height: 50px; }
.loading-row span { display: block; width: 65%; height: 7px; border-radius: 4px; background: #eef3ef; }
@media (max-width: 1100px) { .filter-form { grid-template-columns: repeat(3, minmax(140px, 1fr)); } .search-control { grid-column: span 2; } }
@media (max-width: 700px) { .page-toolbar { align-items: flex-start; flex-direction: column; } .filter-form { grid-template-columns: 1fr 1fr; } .search-control { grid-column: 1 / -1; } .filter-control { grid-column: 1 / -1; } th:nth-child(3), td:nth-child(3), th:nth-child(6), td:nth-child(6) { display: none; } .table-pagination { align-items: flex-start; flex-direction: column; } .table-pagination > div { width: 100%; justify-content: space-between; } }
</style>
