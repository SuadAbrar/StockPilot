<script setup lang="ts">
import { computed, onMounted, watch } from 'vue'
import { RouterLink, useRoute, useRouter } from 'vue-router'
import ProductStockStatus from '@/components/catalog/ProductStockStatus.vue'
import { useCategoryStore } from '@/stores/categories'
import { useProductStore } from '@/stores/products'
import type { Product } from '@/types/catalog'

const route = useRoute()
const router = useRouter()
const productsStore = useProductStore()
const categoryStore = useCategoryStore()

const initialCategoryId = Number(route.query.category_id)
productsStore.query.category_id = Number.isInteger(initialCategoryId) && initialCategoryId > 0 ? initialCategoryId : undefined
productsStore.query.search = typeof route.query.search === 'string' ? route.query.search : ''

const paginationLabel = computed(() => {
  const page = productsStore.pagination

  return page ? `Showing ${page.from ?? 0}–${page.to ?? 0} of ${page.total} products` : ''
})

onMounted(() => {
  void categoryStore.fetchCategories()
  void productsStore.fetchProducts()
})

watch(
  () => route.query.category_id,
  (value) => {
    const parsed = Number(value)
    const categoryId = Number.isInteger(parsed) && parsed > 0 ? parsed : undefined
    if (productsStore.query.category_id === categoryId) return

    productsStore.query.category_id = categoryId
    productsStore.query.page = 1
    void productsStore.fetchProducts()
  },
)

function applyFilters(): void {
  productsStore.query.page = 1
  void productsStore.fetchProducts()
}

function clearFilters(): void {
  productsStore.query.search = ''
  productsStore.query.category_id = undefined
  productsStore.query.is_active = undefined
  productsStore.query.page = 1
  if (route.query.category_id !== undefined || route.query.search !== undefined) {
    void router.replace({ path: '/products', query: {} })
  }
  void productsStore.fetchProducts()
}

function changePage(page: number): void {
  productsStore.query.page = page
  void productsStore.fetchProducts()
}

function formatPrice(product: Product): string {
  return new Intl.NumberFormat('en-ET', {
    style: 'currency',
    currency: 'ETB',
    maximumFractionDigits: 2,
  }).format(Number(product.selling_price))
}
</script>

<template>
  <section class="catalog-page">
    <div class="page-toolbar">
      <div><p class="page-kicker">MEDICINE CATALOG</p><h2>Products</h2><p class="page-subtitle">Manage medicines, prices, and stock health across the pharmacy.</p></div>
      <RouterLink to="/products/new" class="primary-action"><span>＋</span> Add product</RouterLink>
    </div>

    <div class="filter-panel">
      <form class="filter-form" @submit.prevent="applyFilters">
        <label class="search-control"><span class="search-symbol" aria-hidden="true">⌕</span><input v-model.trim="productsStore.query.search" type="search" placeholder="Search name, generic name or SKU" aria-label="Search products" /></label>
        <label class="filter-control"><span>Category</span><select v-model.number="productsStore.query.category_id"><option :value="undefined">All categories</option><option v-for="category in categoryStore.categories" :key="category.id" :value="category.id">{{ category.name }}</option></select></label>
        <label class="filter-control filter-control--status"><span>Status</span><select v-model="productsStore.query.is_active"><option :value="undefined">All products</option><option :value="true">Active</option><option :value="false">Inactive</option></select></label>
        <button class="apply-button" type="submit" :disabled="productsStore.loading">Apply filters</button>
        <button class="clear-button" type="button" @click="clearFilters">Clear</button>
      </form>
      <p v-if="categoryStore.error" class="filter-note" role="status">Category filters are unavailable: {{ categoryStore.error }}</p>
    </div>

    <div v-if="productsStore.error" class="request-error" role="alert">
      <div><strong>Products could not be loaded</strong><span>{{ productsStore.error }}</span></div>
      <button type="button" @click="productsStore.fetchProducts()">Try again</button>
    </div>

    <section class="product-table-card">
      <div class="table-heading"><div><h3>Product list</h3><p>{{ productsStore.loading && !productsStore.pagination ? 'Loading products…' : paginationLabel }}</p></div><span class="catalog-tag">Catalog</span></div>
      <div class="table-scroll">
        <table>
          <thead><tr><th>PRODUCT</th><th>CATEGORY</th><th>SELLING PRICE</th><th>AVAILABLE STOCK</th><th>STOCK STATUS</th><th>RECORD</th><th></th></tr></thead>
          <tbody v-if="productsStore.loading && productsStore.products.length === 0">
            <tr v-for="row in 5" :key="row" class="loading-row"><td><span></span><span></span></td><td><i></i></td><td><i></i></td><td><i></i></td><td><i></i></td><td><i></i></td><td></td></tr>
          </tbody>
          <tbody v-else-if="!productsStore.error && productsStore.products.length === 0">
            <tr><td colspan="7"><div class="empty-products"><span>Rx</span><strong>No products match these filters</strong><small>Try a different search or clear the filters to see the full catalog.</small><button type="button" @click="clearFilters">Clear filters</button></div></td></tr>
          </tbody>
          <tbody v-else>
            <tr v-for="product in productsStore.products" :key="product.id">
              <td><RouterLink :to="`/products/${product.id}`" class="product-cell-link"><strong>{{ product.name }}</strong><small>{{ product.generic_name || 'Generic name not set' }} · {{ product.sku }}</small></RouterLink></td>
              <td><span class="category-pill">{{ product.category?.name ?? 'Unassigned' }}</span></td>
              <td class="price-cell">{{ formatPrice(product) }}</td>
              <td><strong class="stock-count">{{ product.available_stock.toLocaleString() }}</strong><small class="stock-unit">{{ product.unit }}s</small></td>
              <td><ProductStockStatus :available-stock="product.available_stock" :reorder-level="product.reorder_level" /></td>
              <td><span class="active-label" :class="{ 'active-label--inactive': !product.is_active }"><i></i>{{ product.is_active ? 'Active' : 'Inactive' }}</span></td>
              <td><RouterLink :to="`/products/${product.id}`" class="row-action" :aria-label="`View ${product.name}`">View <span>→</span></RouterLink></td>
            </tr>
          </tbody>
        </table>
      </div>
      <div v-if="productsStore.pagination && productsStore.pagination.total > 0" class="table-pagination">
        <span>{{ paginationLabel }}</span>
        <div class="pagination-buttons">
          <button type="button" :disabled="productsStore.loading || productsStore.pagination.current_page <= 1" @click="changePage(productsStore.pagination.current_page - 1)">← Previous</button>
          <span>Page {{ productsStore.pagination.current_page }} of {{ productsStore.pagination.last_page }}</span>
          <button type="button" :disabled="productsStore.loading || productsStore.pagination.current_page >= productsStore.pagination.last_page" @click="changePage(productsStore.pagination.current_page + 1)">Next →</button>
        </div>
      </div>
    </section>
  </section>
</template>

<style scoped>
.catalog-page { display: grid; max-width: 1420px; gap: 17px; margin: 0 auto; }
.page-toolbar { display: flex; align-items: flex-end; justify-content: space-between; gap: 15px; }
.page-kicker { margin: 0 0 5px; color: #16865b; font-size: 8px; font-weight: 750; letter-spacing: 1px; }
h2 { margin: 0; color: #172b27; font-size: 27px; font-weight: 730; letter-spacing: -.8px; }
.page-subtitle { margin: 6px 0 0; color: #7d8983; font-size: 10px; }
.primary-action { display: inline-flex; min-height: 37px; align-items: center; gap: 7px; padding: 0 13px; border: 1px solid #16865b; border-radius: 8px; color: white; background: #16865b; font-size: 10px; font-weight: 650; text-decoration: none; white-space: nowrap; }
.primary-action:hover { background: #126d49; }
.primary-action span { font-size: 16px; line-height: .8; }
.filter-panel { padding: 13px; border: 1px solid #e6ece8; border-radius: 12px; background: white; }
.filter-form { display: grid; grid-template-columns: minmax(200px, 1.5fr) minmax(145px, 1fr) minmax(125px, .8fr) auto auto; align-items: end; gap: 9px; }
.search-control, .filter-control { display: grid; height: 37px; align-items: center; }
.search-control { position: relative; }
.search-symbol { position: absolute; left: 10px; color: #9ba69f; font-size: 17px; transform: rotate(-20deg); }
.search-control input, .filter-control select { width: 100%; height: 37px; border: 1px solid #e1e8e3; border-radius: 8px; outline: none; color: #394d43; background: #fff; font-size: 10px; }
.search-control input { padding: 0 10px 0 32px; }
.filter-control { gap: 4px; }
.filter-control > span { color: #819088; font-size: 8px; }
.filter-control select { padding: 0 9px; }
.search-control input:focus, .filter-control select:focus { border-color: #56a982; box-shadow: 0 0 0 3px #16865b16; }
.apply-button, .clear-button { height: 37px; padding: 0 12px; border-radius: 8px; font-size: 9px; font-weight: 650; white-space: nowrap; }
.apply-button { border: 1px solid #dbe9e0; color: #246c49; background: #f3faf5; }
.apply-button:disabled { cursor: wait; opacity: .6; }
.clear-button { border: 1px solid transparent; color: #748179; background: transparent; }
.clear-button:hover { color: #254a37; background: #f4f7f5; }
.filter-note { margin: 9px 2px 0; color: #a4413a; font-size: 9px; }
.request-error { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 13px 15px; border: 1px solid #f0d5d2; border-radius: 10px; color: #a4413a; background: #fff8f7; }
.request-error div { display: grid; gap: 4px; font-size: 9px; }
.request-error strong { font-size: 10px; }
.request-error button { padding: 6px 9px; border: 1px solid #efcdca; border-radius: 7px; color: #a3332d; background: white; font-size: 9px; }
.product-table-card { overflow: hidden; border: 1px solid #e6ece8; border-radius: 12px; background: white; box-shadow: 0 5px 17px #17382a05; }
.table-heading { display: flex; min-height: 64px; align-items: center; justify-content: space-between; padding: 12px 17px; border-bottom: 1px solid #edf1ee; }
.table-heading h3 { margin: 0; color: #253c32; font-size: 12px; font-weight: 700; }
.table-heading p { margin: 4px 0 0; color: #8d9992; font-size: 9px; }
.catalog-tag { padding: 5px 8px; border: 1px solid #e1eee5; border-radius: 6px; color: #438460; background: #f3faf5; font-size: 8px; font-weight: 650; }
.table-scroll { overflow-x: auto; }
table { width: 100%; border-collapse: collapse; text-align: left; }
th { height: 37px; padding: 0 10px; color: #91a097; background: #fafcfb; font-size: 7px; font-weight: 750; letter-spacing: .55px; white-space: nowrap; }
th:first-child, td:first-child { padding-left: 17px; }
td { height: 62px; padding: 8px 10px; border-top: 1px solid #f0f3f1; color: #57675f; font-size: 9px; white-space: nowrap; }
.product-cell-link { display: grid; max-width: 250px; gap: 4px; text-decoration: none; }
.product-cell-link strong { overflow: hidden; color: #2b4137; font-size: 10px; font-weight: 650; text-overflow: ellipsis; }
.product-cell-link:hover strong { color: #16865b; }
.product-cell-link small { overflow: hidden; color: #96a19b; font-size: 8px; text-overflow: ellipsis; }
.category-pill { display: inline-block; padding: 5px 7px; border-radius: 6px; color: #5a7063; background: #f3f6f4; font-size: 8px; }
.price-cell { color: #344b3e; font-size: 9px; font-weight: 650; }
.stock-count { color: #31473b; font-size: 11px; font-weight: 700; }
.stock-unit { padding-left: 4px; color: #94a099; font-size: 8px; }
.active-label { display: inline-flex; align-items: center; gap: 5px; color: #357554; font-size: 8px; }
.active-label i { width: 5px; height: 5px; border-radius: 50%; background: #16865b; }
.active-label--inactive { color: #838d87; }
.active-label--inactive i { background: #a5aea8; }
.row-action { color: #16865b; font-size: 9px; font-weight: 650; text-decoration: none; }
.row-action:hover { color: #0d633f; }
.row-action span { padding-left: 3px; }
.empty-products { display: grid; min-height: 240px; justify-items: center; align-content: center; gap: 8px; color: #8b9890; text-align: center; white-space: normal; }
.empty-products > span { display: grid; width: 37px; height: 37px; place-items: center; margin-bottom: 3px; border-radius: 12px; color: #16865b; background: #e8f5ee; font-size: 13px; font-weight: 750; }
.empty-products strong { color: #40544a; font-size: 11px; }
.empty-products small { max-width: 280px; font-size: 9px; line-height: 1.6; }
.empty-products button { margin-top: 4px; border: 0; color: #16865b; background: transparent; font-size: 9px; font-weight: 650; }
.table-pagination { display: flex; min-height: 52px; align-items: center; justify-content: space-between; gap: 12px; padding: 8px 16px; border-top: 1px solid #edf1ee; color: #8a9690; font-size: 8px; }
.pagination-buttons { display: flex; align-items: center; gap: 10px; }
.pagination-buttons button { padding: 6px 8px; border: 1px solid #e0e8e3; border-radius: 6px; color: #496055; background: white; font-size: 8px; }
.pagination-buttons button:disabled { cursor: default; opacity: .4; }
.pagination-buttons > span { color: #78867e; white-space: nowrap; }
.loading-row td { height: 54px; }
.loading-row td:first-child { display: grid; align-content: center; gap: 7px; }
.loading-row td:first-child span, .loading-row td:not(:first-child) i { display: block; width: 65%; height: 7px; border-radius: 5px; background: #eef3ef; }
.loading-row td:first-child span:last-child { width: 44%; height: 5px; }
@media (max-width: 980px) { .filter-form { grid-template-columns: minmax(180px, 1.4fr) repeat(2, minmax(120px, 1fr)) auto; } .clear-button { grid-column: 4; } }
@media (max-width: 700px) {
  .filter-form { grid-template-columns: 1fr 1fr; }
  .search-control { grid-column: 1 / -1; }
  .filter-control--status { grid-column: auto; }
  .apply-button { grid-column: 1; }
  .clear-button { grid-column: 2; }
  th:nth-child(2), td:nth-child(2), th:nth-child(3), td:nth-child(3) { display: none; }
  .table-pagination { align-items: flex-start; flex-direction: column; }
  .pagination-buttons { width: 100%; justify-content: space-between; }
}
@media (max-width: 520px) { .page-toolbar { align-items: flex-start; flex-direction: column; } }
</style>
