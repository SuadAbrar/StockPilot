<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { RouterLink } from 'vue-router'
import { getApiErrorDetails } from '@/services/apiClient'
import { productService } from '@/services/productService'
import { useMovementStore } from '@/stores/movements'
import type { Product } from '@/types/catalog'
import type { StockMovement } from '@/types/movements'

const movementStore = useMovementStore()
const products = ref<Product[]>([])
const productsLoading = ref(false)
const productsError = ref<string | null>(null)
const dateError = ref<string | null>(null)

const paginationLabel = computed(() => {
  const page = movementStore.pagination
  return page ? `Showing ${page.from ?? 0}–${page.to ?? 0} of ${page.total} movements` : ''
})

onMounted(() => {
  void movementStore.fetchMovements()
  void loadProducts()
})

async function loadProducts(): Promise<void> {
  productsLoading.value = true
  productsError.value = null
  try {
    products.value = (await productService.getProducts({ search: '', per_page: 100, page: 1 })).data
  } catch (error: unknown) {
    productsError.value = getApiErrorDetails(error).message
  } finally {
    productsLoading.value = false
  }
}

function applyFilters(): void {
  dateError.value = null
  const { from_date: fromDate, to_date: toDate } = movementStore.query
  if (fromDate && toDate && fromDate > toDate) {
    dateError.value = 'From date must be on or before the to date.'
    return
  }
  movementStore.query.page = 1
  void movementStore.fetchMovements()
}

function clearFilters(): void {
  movementStore.query.product_id = undefined
  movementStore.query.batch_id = undefined
  movementStore.query.type_filter = ''
  movementStore.query.from_date = undefined
  movementStore.query.to_date = undefined
  movementStore.query.page = 1
  dateError.value = null
  void movementStore.fetchMovements()
}

function changePage(page: number): void {
  movementStore.query.page = page
  void movementStore.fetchMovements()
}

function formatDateTime(value: string | null): string {
  if (!value) return '—'
  const date = new Date(value)
  return Number.isNaN(date.getTime()) ? value : new Intl.DateTimeFormat('en', { day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' }).format(date)
}

function movementTypeLabel(type: StockMovement['type']): string {
  return type === 'in' ? 'Stock in' : type === 'out' ? 'Stock out' : 'Adjustment'
}

function quantityLabel(movement: StockMovement): string {
  if (movement.type === 'adjustment' && movement.quantity > 0) return `+${movement.quantity.toLocaleString()}`
  return movement.quantity.toLocaleString()
}
</script>

<template>
  <section class="movements-page">
    <div class="page-toolbar"><div><p class="page-kicker">INVENTORY AUDIT</p><h2>Stock movement history</h2><p class="page-subtitle">Review the immutable ledger of receipts, issues, and batch adjustments.</p></div><div class="toolbar-links"><RouterLink to="/stock/in">＋ Receive stock</RouterLink><RouterLink to="/stock/out">Issue stock →</RouterLink></div></div>

    <div class="filter-panel"><form class="filter-form" @submit.prevent="applyFilters">
      <label class="filter-control"><span>Product</span><select v-model.number="movementStore.query.product_id" :disabled="productsLoading"><option :value="undefined">All products</option><option v-for="product in products" :key="product.id" :value="product.id">{{ product.name }} · {{ product.sku }}</option></select></label>
      <label class="filter-control"><span>Batch ID</span><input v-model.number="movementStore.query.batch_id" type="number" min="1" step="1" placeholder="Any batch" /></label>
      <label class="filter-control"><span>Movement type</span><select v-model="movementStore.query.type_filter"><option value="">All types</option><option value="in">Stock in</option><option value="out">Stock out</option><option value="adjustment">Adjustment</option></select></label>
      <label class="filter-control"><span>From date</span><input v-model="movementStore.query.from_date" type="date" /></label>
      <label class="filter-control"><span>To date</span><input v-model="movementStore.query.to_date" type="date" /></label>
      <button class="apply-button" type="submit" :disabled="movementStore.loading">Apply filters</button><button class="clear-button" type="button" @click="clearFilters">Clear</button>
    </form><p v-if="dateError" class="date-error" role="alert">{{ dateError }}</p><p v-if="productsError" class="filter-note" role="status">Product options could not be loaded: {{ productsError }} <button type="button" @click="loadProducts">Try again</button></p></div>

    <div v-if="movementStore.error" class="request-error" role="alert"><div><strong>Movement history could not be loaded</strong><span>{{ movementStore.error }}</span></div><button type="button" @click="movementStore.fetchMovements()">Try again</button></div>

    <section class="movement-card"><div class="table-heading"><div><h3>Audit ledger</h3><p>{{ movementStore.loading && !movementStore.pagination ? 'Loading movement history…' : paginationLabel }}</p></div><span class="newest-tag">Newest first</span></div>
      <div class="table-scroll"><table><thead><tr><th>DATE &amp; TIME</th><th>PRODUCT / BATCH</th><th>TYPE</th><th>QUANTITY</th><th>BALANCE CHANGE</th><th>REFERENCE / NOTES</th></tr></thead>
        <tbody v-if="movementStore.loading && movementStore.movements.length === 0"><tr v-for="row in 5" :key="row" class="loading-row"><td v-for="column in 6" :key="column"><span></span></td></tr></tbody>
        <tbody v-else-if="!movementStore.error && movementStore.movements.length === 0"><tr><td colspan="6"><div class="empty-state"><span>↻</span><strong>No movements found</strong><small>Ledger entries will appear here after stock is received, issued, or adjusted.</small><button type="button" @click="clearFilters">Clear filters</button></div></td></tr></tbody>
        <tbody v-else><tr v-for="movement in movementStore.movements" :key="movement.id">
          <td class="date-cell">{{ formatDateTime(movement.created_at) }}</td>
          <td><div class="product-cell"><strong>{{ movement.batch?.product?.name ?? `Product #${movement.batch?.product_id ?? '—'}` }}</strong><small>{{ movement.batch?.batch_number ?? `Batch #${movement.batch_id}` }}</small></div></td>
          <td><span class="movement-type" :class="`movement-type--${movement.type}`">{{ movementTypeLabel(movement.type) }}</span></td>
          <td><strong class="movement-quantity" :class="`movement-quantity--${movement.type}`">{{ quantityLabel(movement) }}</strong><small v-if="movement.batch?.product?.unit" class="quantity-unit">{{ movement.batch.product.unit }}{{ movement.quantity === 1 ? '' : 's' }}</small></td>
          <td class="balance-cell"><strong>{{ movement.quantity_before.toLocaleString() }} → {{ movement.quantity_after.toLocaleString() }}</strong><small>Before → after</small></td>
          <td><div class="reference-cell"><strong>{{ movement.reference || 'No reference' }}</strong><small>{{ movement.notes || 'No notes' }}</small></div></td>
        </tr></tbody>
      </table></div>
      <div v-if="movementStore.pagination && movementStore.pagination.total > 0" class="table-pagination"><span>{{ paginationLabel }}</span><div><button type="button" :disabled="movementStore.loading || movementStore.pagination.current_page <= 1" @click="changePage(movementStore.pagination.current_page - 1)">← Previous</button><span>Page {{ movementStore.pagination.current_page }} of {{ movementStore.pagination.last_page }}</span><button type="button" :disabled="movementStore.loading || movementStore.pagination.current_page >= movementStore.pagination.last_page" @click="changePage(movementStore.pagination.current_page + 1)">Next →</button></div></div>
    </section>
  </section>
</template>

<style scoped>
.movements-page { display: grid; max-width: 1420px; gap: 15px; margin: 0 auto; }
.page-toolbar { display: flex; align-items: flex-end; justify-content: space-between; gap: 12px; }
.page-kicker { margin: 0 0 5px; color: #16865b; font-size: 8px; font-weight: 750; letter-spacing: 1px; }
h2 { margin: 0; color: #172b27; font-size: 27px; font-weight: 730; letter-spacing: -.8px; }
.page-subtitle { margin: 6px 0 0; color: #7d8983; font-size: 10px; }
.toolbar-links { display: flex; gap: 7px; }
.toolbar-links a { display: inline-flex; min-height: 34px; align-items: center; padding: 0 10px; border: 1px solid #dce9e0; border-radius: 7px; color: #2b754f; background: white; font-size: 8px; font-weight: 650; text-decoration: none; white-space: nowrap; }
.toolbar-links a:first-child { border-color: #16865b; color: white; background: #16865b; }
.filter-panel, .movement-card { overflow: hidden; border: 1px solid #e6ece8; border-radius: 12px; background: white; }
.filter-panel { padding: 11px; }
.filter-form { display: grid; grid-template-columns: minmax(160px, 1fr) minmax(105px, .65fr) minmax(125px, .8fr) minmax(130px, .8fr) minmax(130px, .8fr) auto auto; align-items: end; gap: 8px; }
.filter-control { display: grid; gap: 4px; color: #7d8b83; font-size: 8px; }
.filter-control input, .filter-control select { width: 100%; height: 36px; padding: 0 8px; border: 1px solid #e1e8e3; border-radius: 7px; outline: none; color: #394d43; background: white; font-size: 8px; }
.filter-control input:focus, .filter-control select:focus { border-color: #56a982; box-shadow: 0 0 0 3px #16865b16; }
.apply-button, .clear-button { height: 36px; padding: 0 9px; border-radius: 7px; font-size: 8px; font-weight: 650; white-space: nowrap; }
.apply-button { border: 1px solid #dbe9e0; color: #246c49; background: #f3faf5; }
.apply-button:disabled { opacity: .6; }
.clear-button { border: 1px solid transparent; color: #748179; background: transparent; }
.date-error, .filter-note { margin: 8px 2px 0; color: #a4413a; font-size: 8px; }
.filter-note button { border: 0; color: #a3332d; background: transparent; font-size: inherit; font-weight: 650; }
.request-error { display: flex; align-items: center; justify-content: space-between; gap: 10px; padding: 11px 13px; border: 1px solid #f0d5d2; border-radius: 9px; color: #a4413a; background: #fff8f7; }
.request-error div { display: grid; gap: 4px; font-size: 9px; }
.request-error strong { font-size: 10px; }
.request-error button { padding: 6px 9px; border: 1px solid #efcdca; border-radius: 7px; color: #a3332d; background: white; font-size: 8px; }
.table-heading { display: flex; min-height: 58px; align-items: center; justify-content: space-between; padding: 11px 15px; border-bottom: 1px solid #edf1ee; }
.table-heading h3 { margin: 0; color: #253c32; font-size: 12px; }
.table-heading p { margin: 4px 0 0; color: #8d9992; font-size: 8px; }
.newest-tag { padding: 5px 7px; border-radius: 6px; color: #4e7560; background: #f1f8f3; font-size: 7px; font-weight: 650; }
.table-scroll { overflow-x: auto; }
table { width: 100%; border-collapse: collapse; text-align: left; }
th { height: 35px; padding: 0 9px; color: #91a097; background: #fafcfb; font-size: 7px; font-weight: 750; letter-spacing: .4px; white-space: nowrap; }
th:first-child, td:first-child { padding-left: 15px; }
td { height: 58px; padding: 8px 9px; border-top: 1px solid #f0f3f1; color: #627168; font-size: 8px; }
.date-cell { min-width: 124px; color: #687970; white-space: nowrap; }
.product-cell, .reference-cell { display: grid; max-width: 190px; gap: 4px; }
.product-cell strong, .reference-cell strong { overflow: hidden; color: #354b3f; font-size: 8px; font-weight: 650; text-overflow: ellipsis; white-space: nowrap; }
.product-cell small, .reference-cell small { overflow: hidden; color: #96a19b; font-size: 7px; text-overflow: ellipsis; white-space: nowrap; }
.movement-type { display: inline-flex; padding: 5px 7px; border-radius: 6px; font-size: 7px; font-weight: 650; white-space: nowrap; }
.movement-type--in { color: #357554; background: #eff8f1; }
.movement-type--out { color: #a56220; background: #fff7e9; }
.movement-type--adjustment { color: #586d87; background: #f0f4f9; }
.movement-quantity { font-size: 10px; }
.movement-quantity--in { color: #16865b; }
.movement-quantity--out { color: #a56220; }
.movement-quantity--adjustment { color: #596f88; }
.quantity-unit { padding-left: 3px; color: #98a39d; font-size: 7px; }
.balance-cell { min-width: 105px; }
.balance-cell strong { display: block; color: #465a4e; font-size: 8px; font-weight: 600; white-space: nowrap; }
.balance-cell small { display: block; margin-top: 4px; color: #9aa59f; font-size: 7px; }
.empty-state { display: grid; min-height: 215px; justify-items: center; align-content: center; gap: 7px; color: #89968f; text-align: center; }
.empty-state > span { display: grid; width: 37px; height: 37px; place-items: center; border-radius: 11px; color: #16865b; background: #e8f5ee; font-size: 17px; }
.empty-state strong { color: #40544a; font-size: 11px; }
.empty-state small { max-width: 300px; font-size: 9px; line-height: 1.5; }
.empty-state button { border: 0; color: #16865b; background: transparent; font-size: 9px; font-weight: 650; }
.table-pagination { display: flex; min-height: 47px; align-items: center; justify-content: space-between; gap: 9px; padding: 8px 14px; border-top: 1px solid #edf1ee; color: #8a9690; font-size: 8px; }
.table-pagination > div { display: flex; align-items: center; gap: 8px; }
.table-pagination button { padding: 6px 8px; border: 1px solid #e0e8e3; border-radius: 6px; color: #496055; background: white; font-size: 8px; }
.table-pagination button:disabled { opacity: .4; }
.loading-row td { height: 49px; }
.loading-row span { display: block; width: 65%; height: 7px; border-radius: 4px; background: #eef3ef; }
@media (max-width: 1100px) { .filter-form { grid-template-columns: repeat(4, minmax(130px, 1fr)); } }
@media (max-width: 700px) { .page-toolbar { align-items: flex-start; flex-direction: column; } .filter-form { grid-template-columns: 1fr 1fr; } th:nth-child(5), td:nth-child(5) { display: none; } .table-pagination { align-items: flex-start; flex-direction: column; } .table-pagination > div { width: 100%; justify-content: space-between; } }
</style>
