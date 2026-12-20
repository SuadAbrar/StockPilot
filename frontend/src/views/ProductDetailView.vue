<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { RouterLink, useRoute, useRouter } from 'vue-router'
import ProductStockStatus from '@/components/catalog/ProductStockStatus.vue'
import { batchService } from '@/services/batchService'
import { getApiErrorDetails } from '@/services/apiClient'
import { productService } from '@/services/productService'
import { useProductStore } from '@/stores/products'
import type { ProductBatch } from '@/types/catalog'

const route = useRoute()
const router = useRouter()
const productsStore = useProductStore()

const batches = ref<ProductBatch[]>([])
const batchesLoading = ref(false)
const batchesError = ref<string | null>(null)
const deleteError = ref<string | null>(null)
const deleting = ref(false)
const productId = computed(() => Number(route.params.id))
const product = computed(() => productsStore.selectedProduct)
const wasSaved = computed(() => route.query.saved === '1')

watch(
  () => route.params.id,
  (id) => {
    const parsedId = Number(id)
    if (!Number.isInteger(parsedId) || parsedId < 1) return

    void loadProductBatches(parsedId)
    void productsStore.fetchProduct(parsedId)
  },
  { immediate: true },
)

async function loadProductBatches(id: number): Promise<void> {
  batchesLoading.value = true
  batchesError.value = null

  try {
    batches.value = (await batchService.getProductBatches(id)).data
  } catch (error: unknown) {
    batchesError.value = getApiErrorDetails(error).message
  } finally {
    batchesLoading.value = false
  }
}

async function deleteProduct(): Promise<void> {
  if (!product.value || !window.confirm(`Delete ${product.value.name}? This action cannot be undone.`)) return

  deleting.value = true
  deleteError.value = null

  try {
    await productService.deleteProduct(product.value.id)
    await router.push('/products')
  } catch (error: unknown) {
    deleteError.value = getApiErrorDetails(error).message
  } finally {
    deleting.value = false
  }
}

function formatPrice(amount: string): string {
  return new Intl.NumberFormat('en-ET', { style: 'currency', currency: 'ETB', maximumFractionDigits: 2 }).format(Number(amount))
}

function formatDate(value: string): string {
  const date = new Date(`${value}T00:00:00`)

  return Number.isNaN(date.getTime()) ? value : new Intl.DateTimeFormat('en', { day: '2-digit', month: 'short', year: 'numeric' }).format(date)
}

function expiryStatus(batch: ProductBatch): string {
  if (batch.is_expired) return `${Math.abs(batch.days_until_expiry)} days expired`
  if (batch.days_until_expiry === 0) return 'Expires today'

  return `In ${batch.days_until_expiry} days`
}
</script>

<template>
  <section class="product-detail-page">
    <div class="detail-toolbar">
      <RouterLink to="/products" class="back-link">← Products</RouterLink>
      <div v-if="product" class="toolbar-actions">
        <RouterLink :to="`/products/${product.id}/edit`" class="edit-button">Edit product</RouterLink>
        <button type="button" class="delete-button" :disabled="deleting" @click="deleteProduct">{{ deleting ? 'Deleting…' : 'Delete' }}</button>
      </div>
    </div>

    <div v-if="wasSaved" class="success-banner" role="status"><span>✓</span> Product saved successfully.</div>
    <div v-if="deleteError" class="request-error" role="alert"><strong>Product could not be deleted</strong><span>{{ deleteError }}</span></div>

    <div v-if="productsStore.detailError" class="request-error" role="alert">
      <strong>Product could not be loaded</strong><span>{{ productsStore.detailError }}</span><button type="button" @click="productsStore.fetchProduct(productId)">Try again</button>
    </div>
    <div v-else-if="productsStore.detailLoading" class="detail-skeleton" aria-label="Loading product details"><span v-for="item in 7" :key="item"></span></div>
    <template v-else-if="product">
      <section class="product-hero">
        <div class="product-identity">
          <span class="medicine-mark">Rx</span>
          <div><p class="page-kicker">{{ product.category?.name ?? 'PRODUCT' }} · SKU {{ product.sku }}</p><h2>{{ product.name }}</h2><p>{{ product.generic_name || 'Generic name not set' }} <span>·</span> {{ product.unit }}</p></div>
        </div>
        <div class="hero-badges"><ProductStockStatus :available-stock="product.available_stock" :reorder-level="product.reorder_level" /><span class="active-label" :class="{ 'active-label--inactive': !product.is_active }"><i></i>{{ product.is_active ? 'Active product' : 'Inactive product' }}</span></div>
      </section>

      <section class="stock-summary">
        <div class="summary-item"><span>Physical stock</span><strong>{{ product.physical_stock.toLocaleString() }} <small>{{ product.unit }}s</small></strong><small>All positive batches</small></div>
        <div class="summary-item summary-item--green"><span>Available stock</span><strong>{{ product.available_stock.toLocaleString() }} <small>{{ product.unit }}s</small></strong><small>Non-expired batches</small></div>
        <div class="summary-item summary-item--red"><span>Expired stock</span><strong>{{ product.expired_stock.toLocaleString() }} <small>{{ product.unit }}s</small></strong><small>Held in expired batches</small></div>
        <div class="summary-item"><span>Selling price</span><strong>{{ formatPrice(product.selling_price) }}</strong><small>Per {{ product.unit }}</small></div>
      </section>

      <section class="batches-card">
        <div class="batches-heading"><div><p class="page-kicker">INVENTORY TRACEABILITY</p><h3>Product batches</h3><p>Expiry and on-hand balances for this medicine.</p></div><RouterLink to="/batches" class="view-batches">All batches <span>→</span></RouterLink></div>
        <div v-if="batchesError" class="batch-error" role="alert"><span>{{ batchesError }}</span><button type="button" @click="loadProductBatches(productId)">Try again</button></div>
        <div v-else-if="batchesLoading" class="batch-skeleton"><span v-for="row in 3" :key="row"></span></div>
        <div v-else-if="batches.length === 0" class="batch-empty"><strong>No batches recorded</strong><span>Stock receipts for this product will appear here.</span></div>
        <div v-else class="batch-table-wrap">
          <table><thead><tr><th>BATCH NUMBER</th><th>SUPPLIER</th><th>EXPIRY DATE</th><th>STATUS</th><th>REMAINING</th><th>UNIT COST</th></tr></thead>
            <tbody><tr v-for="batch in batches" :key="batch.id">
              <td><strong>{{ batch.batch_number }}</strong></td>
              <td>{{ batch.supplier?.name ?? 'Not recorded' }}</td>
              <td>{{ formatDate(batch.expiry_date) }}</td>
              <td><span class="expiry-badge" :class="batch.is_expired ? 'expiry-badge--expired' : batch.days_until_expiry <= 30 ? 'expiry-badge--soon' : 'expiry-badge--ok'"><i></i>{{ expiryStatus(batch) }}</span></td>
              <td class="batch-quantity">{{ batch.quantity_on_hand.toLocaleString() }} {{ product.unit }}s</td>
              <td>{{ formatPrice(batch.unit_cost) }}</td>
            </tr></tbody>
          </table>
        </div>
      </section>
    </template>
  </section>
</template>

<style scoped>
.product-detail-page { display: grid; max-width: 1240px; gap: 15px; margin: 0 auto; }
.detail-toolbar { display: flex; align-items: center; justify-content: space-between; gap: 10px; }
.back-link { color: #16865b; font-size: 9px; font-weight: 650; text-decoration: none; }
.toolbar-actions { display: flex; align-items: center; gap: 7px; }
.edit-button, .delete-button { min-height: 33px; display: inline-flex; align-items: center; padding: 0 11px; border-radius: 7px; font-size: 9px; font-weight: 650; text-decoration: none; }
.edit-button { border: 1px solid #dce9e0; color: #2b754f; background: white; }
.delete-button { border: 1px solid #f0d5d2; color: #b33c36; background: #fff8f7; }
.delete-button:disabled { opacity: .5; }
.success-banner { display: flex; align-items: center; gap: 8px; padding: 10px 12px; border: 1px solid #d6ebdd; border-radius: 8px; color: #2a704b; background: #f1faf4; font-size: 9px; }
.success-banner span { display: grid; width: 17px; height: 17px; place-items: center; border-radius: 50%; color: white; background: #16865b; font-size: 10px; }
.request-error { display: grid; grid-template-columns: auto 1fr auto; align-items: center; gap: 9px; padding: 12px 14px; border: 1px solid #f0d5d2; border-radius: 9px; color: #a4413a; background: #fff8f7; font-size: 9px; }
.request-error strong { font-size: 10px; }
.request-error button { padding: 6px 9px; border: 1px solid #efcdca; border-radius: 7px; color: #a3332d; background: white; font-size: 9px; }
.product-hero { display: flex; align-items: center; justify-content: space-between; gap: 16px; padding: 22px; border: 1px solid #e4ece6; border-radius: 13px; background: linear-gradient(110deg, #fff, #f8fcf9); }
.product-identity { display: flex; align-items: center; gap: 14px; min-width: 0; }
.medicine-mark { display: grid; width: 51px; height: 51px; flex: 0 0 51px; place-items: center; border-radius: 15px; color: #16865b; background: #e8f5ee; font-size: 16px; font-weight: 750; }
.page-kicker { margin: 0 0 6px; color: #16865b; font-size: 8px; font-weight: 750; letter-spacing: .8px; }
h2 { margin: 0; color: #1a3027; font-size: 23px; font-weight: 720; letter-spacing: -.65px; }
.product-identity p:last-child { margin: 5px 0 0; color: #7c8982; font-size: 9px; }
.product-identity p:last-child span { padding: 0 3px; color: #b2bcb6; }
.hero-badges { display: grid; justify-items: end; gap: 7px; }
.active-label { display: inline-flex; align-items: center; gap: 5px; color: #357554; font-size: 8px; }
.active-label i { width: 5px; height: 5px; border-radius: 50%; background: #16865b; }
.active-label--inactive { color: #838d87; }
.active-label--inactive i { background: #a5aea8; }
.stock-summary { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); overflow: hidden; border: 1px solid #e6ece8; border-radius: 12px; background: white; }
.summary-item { display: grid; gap: 5px; padding: 15px 17px; }
.summary-item + .summary-item { border-left: 1px solid #edf1ee; }
.summary-item > span { color: #7e8b84; font-size: 9px; }
.summary-item > strong { color: #2d4338; font-size: 18px; font-weight: 720; letter-spacing: -.4px; white-space: nowrap; }
.summary-item > strong small { color: #8c9991; font-size: 8px; font-weight: 500; letter-spacing: 0; }
.summary-item > small { color: #9aa59f; font-size: 8px; }
.summary-item--green > strong { color: #16865b; }
.summary-item--red > strong { color: #bd3934; }
.batches-card { overflow: hidden; border: 1px solid #e6ece8; border-radius: 12px; background: white; box-shadow: 0 5px 17px #17382a05; }
.batches-heading { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 15px 18px; border-bottom: 1px solid #edf1ee; }
.batches-heading h3 { margin: 0; color: #263d32; font-size: 12px; font-weight: 700; }
.batches-heading p:last-child { margin: 4px 0 0; color: #8a9790; font-size: 9px; }
.view-batches { color: #16865b; font-size: 9px; font-weight: 650; text-decoration: none; white-space: nowrap; }
.view-batches span { padding-left: 3px; }
.batch-table-wrap { overflow-x: auto; }
table { width: 100%; border-collapse: collapse; text-align: left; }
th { height: 36px; padding: 0 11px; color: #91a097; background: #fafcfb; font-size: 7px; font-weight: 750; letter-spacing: .5px; white-space: nowrap; }
td { height: 51px; padding: 8px 11px; border-top: 1px solid #f0f3f1; color: #64736b; font-size: 9px; white-space: nowrap; }
th:first-child, td:first-child { padding-left: 18px; }
td:first-child strong { color: #33493e; font-size: 9px; font-weight: 650; }
.expiry-badge { display: inline-flex; align-items: center; gap: 5px; font-size: 8px; font-weight: 650; }
.expiry-badge i { width: 5px; height: 5px; border-radius: 50%; background: currentColor; }
.expiry-badge--ok { color: #397b56; }
.expiry-badge--soon { color: #a37112; }
.expiry-badge--expired { color: #bd3934; }
.batch-quantity { color: #344a3d; font-weight: 650; }
.batch-error, .batch-empty { display: flex; min-height: 120px; align-items: center; justify-content: center; gap: 10px; padding: 18px; color: #829087; font-size: 9px; }
.batch-error { color: #a4413a; }
.batch-error button { padding: 6px 9px; border: 1px solid #efcdca; border-radius: 7px; color: #a3332d; background: white; font-size: 9px; }
.batch-empty { flex-direction: column; gap: 5px; }
.batch-empty strong { color: #465a50; font-size: 10px; }
.batch-skeleton { display: grid; gap: 10px; padding: 14px 18px; }
.batch-skeleton span { height: 20px; border-radius: 6px; background: #f0f4f1; }
.detail-skeleton { display: grid; grid-template-columns: repeat(4, 1fr); gap: 10px; }
.detail-skeleton span { height: 75px; border: 1px solid #e8eeea; border-radius: 10px; background: white; }
@media (max-width: 820px) { .stock-summary { grid-template-columns: repeat(2, 1fr); } .summary-item:nth-child(3) { border-left: 0; border-top: 1px solid #edf1ee; } .summary-item:nth-child(4) { border-top: 1px solid #edf1ee; } }
@media (max-width: 560px) { .product-hero { align-items: flex-start; flex-direction: column; padding: 17px; } .hero-badges { display: flex; align-items: center; justify-items: start; } .stock-summary { grid-template-columns: 1fr 1fr; } .summary-item { padding: 13px 11px; } .summary-item > strong { font-size: 16px; } .detail-skeleton { grid-template-columns: repeat(2, 1fr); } .request-error { grid-template-columns: 1fr auto; } .request-error span { grid-column: 1 / -1; grid-row: 2; } }
</style>
