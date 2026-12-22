<script setup lang="ts">
import ResponsiveTable from '@/components/ui/ResponsiveTable.vue'
import { computed, ref, watch } from 'vue'
import { RouterLink, useRoute, useRouter } from 'vue-router'
import ProductStockStatus from '@/components/catalog/ProductStockStatus.vue'
import AppIcon from '@/components/layout/AppIcon.vue'
import ConfirmDialog from '@/components/ui/ConfirmDialog.vue'
import EmptyState from '@/components/ui/EmptyState.vue'
import PageHeader from '@/components/ui/PageHeader.vue'
import StateBanner from '@/components/ui/StateBanner.vue'
import StatusBadge from '@/components/ui/StatusBadge.vue'
import { getApiErrorDetails } from '@/services/apiClient'
import { batchService } from '@/services/batchService'
import { productService } from '@/services/productService'
import { useProductStore } from '@/stores/products'
import type { ProductBatch } from '@/types/catalog'
import { formatCurrency, formatDate, formatExpiryCountdown, pluralUnit } from '@/utils/formatters'

const route = useRoute()
const router = useRouter()
const productsStore = useProductStore()

const batches = ref<ProductBatch[]>([])
const batchesLoading = ref(false)
const batchesError = ref<string | null>(null)
const deleteError = ref<string | null>(null)
const deleting = ref(false)
const confirmDeleteOpen = ref(false)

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

async function confirmDeleteProduct(): Promise<void> {
  if (!product.value) return

  deleting.value = true
  deleteError.value = null

  try {
    await productService.deleteProduct(product.value.id)
    confirmDeleteOpen.value = false
    await router.push('/products')
  } catch (error: unknown) {
    deleteError.value = getApiErrorDetails(error).message
    confirmDeleteOpen.value = false
  } finally {
    deleting.value = false
  }
}
</script>

<template>
  <section class="page-stack page-stack--detail">
    <div class="detail-toolbar">
      <RouterLink to="/products" class="row-action">
        <AppIcon name="arrow-left" :size="15" />
        <span>Back to products</span>
      </RouterLink>

      <div v-if="product" class="toolbar-actions">
        <RouterLink
          :to="{ path: '/stock/in', query: { product_id: product.id } }"
          class="btn btn--soft btn--sm"
        >
          <AppIcon name="stock-in" :size="15" />
          <span>Receive stock</span>
        </RouterLink>
        <RouterLink
          :to="{ path: '/stock/out', query: { product_id: product.id } }"
          class="btn btn--secondary btn--sm"
        >
          <AppIcon name="stock-out" :size="15" />
          <span>Issue stock</span>
        </RouterLink>
        <RouterLink :to="`/products/${product.id}/edit`" class="btn btn--secondary btn--sm">
          <AppIcon name="edit" :size="15" />
          <span>Edit</span>
        </RouterLink>
        <button
          type="button"
          class="btn btn--danger btn--sm"
          :disabled="deleting"
          @click="confirmDeleteOpen = true"
        >
          <AppIcon name="trash" :size="15" />
          <span>{{ deleting ? 'Deleting…' : 'Delete' }}</span>
        </button>
      </div>
    </div>

    <StateBanner v-if="wasSaved" tone="success" message="Product saved successfully." />

    <StateBanner
      v-if="deleteError"
      tone="error"
      title="Product could not be deleted"
      :message="deleteError"
    />

    <StateBanner
      v-if="productsStore.detailError"
      tone="error"
      title="Product could not be loaded"
      :message="productsStore.detailError"
      action-label="Try again"
      @action="productsStore.fetchProduct(productId)"
    />

    <div v-else-if="productsStore.detailLoading" class="detail-skeleton" aria-label="Loading product details">
      <span v-for="item in 4" :key="item" class="skeleton-line" style="height: 92px; border-radius: 12px"></span>
    </div>

    <template v-else-if="product">
      <section class="surface-card product-hero">
        <div class="product-identity">
          <span class="medicine-mark" aria-hidden="true">Rx</span>
          <PageHeader
            :kicker="`${product.category?.name ?? 'PRODUCT'} · SKU ${product.sku}`"
            :title="product.name"
            :subtitle="`${product.generic_name || 'Generic name not set'} · ${product.unit} · Reorder at ${product.reorder_level.toLocaleString()}`"
          />
        </div>
        <div class="hero-badges">
          <ProductStockStatus
            :available-stock="product.available_stock"
            :reorder-level="product.reorder_level"
          />
          <StatusBadge
            :label="product.is_active ? 'Active product' : 'Inactive product'"
            :tone="product.is_active ? 'success' : 'neutral'"
          />
        </div>
      </section>

      <section class="surface-card stock-summary">
        <div class="summary-item">
          <span>Physical stock</span>
          <strong class="tabular-nums">
            {{ product.physical_stock.toLocaleString() }}
            <small>{{ pluralUnit(product.unit) }}</small>
          </strong>
          <small>All positive batches</small>
        </div>
        <div class="summary-item summary-item--green">
          <span>Available stock</span>
          <strong class="tabular-nums">
            {{ product.available_stock.toLocaleString() }}
            <small>{{ pluralUnit(product.unit) }}</small>
          </strong>
          <small>Non-expired batches</small>
        </div>
        <div class="summary-item summary-item--red">
          <span>Expired stock</span>
          <strong class="tabular-nums">
            {{ product.expired_stock.toLocaleString() }}
            <small>{{ pluralUnit(product.unit) }}</small>
          </strong>
          <small>Held in expired batches</small>
        </div>
        <div class="summary-item">
          <span>Selling price</span>
          <strong class="tabular-nums">{{ formatCurrency(product.selling_price) }}</strong>
          <small>Per {{ product.unit }}</small>
        </div>
      </section>

      <section class="surface-card">
        <div class="table-header">
          <div>
            <p class="section-kicker">INVENTORY TRACEABILITY</p>
            <h2 class="table-header__title">Product batches</h2>
            <p class="table-header__meta">Expiry dates and on-hand balances for this medicine.</p>
          </div>
          <RouterLink to="/batches" class="row-action">
            <span>All batches</span>
            <AppIcon name="arrow-right" :size="14" />
          </RouterLink>
        </div>

        <div v-if="batchesError" class="panel-state-wrap">
          <StateBanner
            tone="error"
            :message="batchesError"
            action-label="Try again"
            @action="loadProductBatches(productId)"
          />
        </div>

        <div v-else-if="batchesLoading" class="batch-skeleton">
          <span v-for="row in 3" :key="row" class="skeleton-line" style="height: 22px"></span>
        </div>

        <EmptyState
          v-else-if="batches.length === 0"
          icon="batches"
          title="No batches recorded"
          description="Stock receipts for this product will appear here once delivered."
        />

        <ResponsiveTable v-else>
          <table class="data-table">
            <thead>
              <tr>
                <th>Batch number</th>
                <th>Supplier</th>
                <th>Expiry date</th>
                <th>Status</th>
                <th class="num-col">Remaining</th>
                <th class="num-col">Unit cost</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="batch in batches" :key="batch.id">
                <td>
                  <strong class="code-mono batch-code">{{ batch.batch_number }}</strong>
                </td>
                <td>{{ batch.supplier?.name ?? 'Not recorded' }}</td>
                <td class="tabular-nums">{{ formatDate(batch.expiry_date) }}</td>
                <td>
                  <StatusBadge
                    :label="formatExpiryCountdown(batch.days_until_expiry, batch.is_expired)"
                    :tone="
                      batch.is_expired
                        ? 'danger'
                        : batch.days_until_expiry <= 30
                          ? 'warning'
                          : 'success'
                    "
                  />
                </td>
                <td class="num-col batch-quantity">
                  {{ batch.quantity_on_hand.toLocaleString() }} {{ pluralUnit(product.unit) }}
                </td>
                <td class="num-col">{{ formatCurrency(batch.unit_cost) }}</td>
              </tr>
            </tbody>
          </table>
        </ResponsiveTable>
      </section>
    </template>

    <ConfirmDialog
      :open="confirmDeleteOpen"
      :title="`Delete ${product?.name ?? 'product'}?`"
      message="This will remove the product from the pharmacy catalog. Products with existing inventory batches may be blocked by the server."
      confirm-label="Delete product"
      :busy="deleting"
      danger
      @cancel="confirmDeleteOpen = false"
      @confirm="confirmDeleteProduct"
    />
  </section>
</template>

<style scoped>
.detail-toolbar {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
}

.toolbar-actions {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 8px;
}

.product-hero {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 20px;
  padding: 22px 24px;
  background: linear-gradient(110deg, var(--color-white), var(--color-surface-subtle));
}

.product-identity {
  display: flex;
  min-width: 0;
  align-items: center;
  gap: 12px;
}

.medicine-mark {
  display: grid;
  width: 54px;
  height: 44px;
  flex: 0 0 54px;
  place-items: center;
  border-radius: var(--radius-md);
  color: var(--status-success-text);
  background: var(--status-success-bg);
  border: 1px solid var(--status-success-border);
  font-size: 18px;
  font-weight: 700;
}

.hero-badges {
  display: grid;
  flex: 0 0 auto;
  justify-items: end;
  gap: 8px;
}

.stock-summary {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
}

.summary-item {
  display: grid;
  gap: 5px;
  padding: 14px 16px;
}

.summary-item + .summary-item {
  border-left: 1px solid var(--color-line-subtle);
}

.summary-item > span {
  color: var(--color-muted);
  font-size: var(--text-ui);
  font-weight: 500;
}

.summary-item > strong {
  color: var(--color-ink);
  font-size: 20px;
  font-weight: 700;
  letter-spacing: -0.02em;
  white-space: nowrap;
}

.summary-item > strong small {
  color: var(--color-muted);
  font-size: var(--text-caption);
  font-weight: 500;
}

.summary-item > small {
  color: var(--color-muted-soft);
  font-size: var(--text-caption);
}

.summary-item--green > strong {
  color: var(--status-success-text);
}

.summary-item--red > strong {
  color: var(--status-danger-text);
}

.section-kicker {
  margin: 0 0 3px;
  color: var(--color-emerald);
  font-size: var(--text-caption);
  font-weight: 700;
  letter-spacing: 0.06em;
}

.batch-code {
  color: var(--color-ink);
  font-weight: 600;
}

.batch-quantity {
  color: var(--color-ink);
  font-weight: 600;
}

.panel-state-wrap {
  padding: 12px 16px;
}

.batch-skeleton {
  display: grid;
  gap: 12px;
  padding: 14px 16px;
}

.detail-skeleton {
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: 12px;
}

@media (max-width: 860px) {
  .stock-summary {
    grid-template-columns: repeat(2, 1fr);
  }

  .summary-item:nth-child(3) {
    border-top: 1px solid var(--color-line-subtle);
    border-left: 0;
  }

  .summary-item:nth-child(4) {
    border-top: 1px solid var(--color-line-subtle);
  }

  .detail-skeleton {
    grid-template-columns: repeat(2, 1fr);
  }
}

@media (max-width: 600px) {
  .product-hero {
    align-items: flex-start;
    flex-direction: column;
    padding: 14px;
  }

  .hero-badges {
    display: flex;
    flex-wrap: wrap;
    justify-items: start;
  }
}
</style>
