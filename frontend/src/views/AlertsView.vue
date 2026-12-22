<script setup lang="ts">
import ResponsiveTable from '@/components/ui/ResponsiveTable.vue'
import { computed, onMounted, reactive, ref } from 'vue'
import { useQueryFilters } from '@/composables/useQueryFilters'
import SearchSelect from '@/components/ui/SearchSelect.vue'
import { loadProductOptions, resolveProductOption } from '@/composables/useInventoryOptions'
import { RouterLink } from 'vue-router'
import AppIcon from '@/components/layout/AppIcon.vue'
import AppPagination from '@/components/ui/AppPagination.vue'
import EmptyState from '@/components/ui/EmptyState.vue'
import PageHeader from '@/components/ui/PageHeader.vue'
import StateBanner from '@/components/ui/StateBanner.vue'
import StatusBadge from '@/components/ui/StatusBadge.vue'
import { alertService } from '@/services/alertService'
import { getApiErrorDetails } from '@/services/apiClient'
import { useCategoryStore } from '@/stores/categories'
import type { LowStockAlert } from '@/types/alerts'
import type { PaginationMeta } from '@/types/api'
import type { InventoryBatch } from '@/types/batches'
import { formatDate, formatExpiryCountdown } from '@/utils/formatters'

type AlertTab = 'low-stock' | 'expiring' | 'expired'

const tabOrder: AlertTab[] = ['low-stock', 'expiring', 'expired']
const categoryStore = useCategoryStore()
const lowStockItems = ref<LowStockAlert[]>([])
const expiringItems = ref<InventoryBatch[]>([])
const expiredItems = ref<InventoryBatch[]>([])
const lowStockPagination = ref<PaginationMeta | null>(null)
const expiringPagination = ref<PaginationMeta | null>(null)
const expiredPagination = ref<PaginationMeta | null>(null)
const loading = ref(false)
const optionsLoading = ref(false)
const error = ref<string | null>(null)
const optionsError = ref<string | null>(null)
const query = reactive({
  tab: 'low-stock',
  search: '',
  category_id: undefined as number | undefined,
  product_id: undefined as number | undefined,
  within_days: 30,
  per_page: 25,
  page: 1,
})

const activeTab = computed<AlertTab>({
  get: () => tabOrder.includes(query.tab as AlertTab) ? query.tab as AlertTab : 'low-stock',
  set: (value) => { query.tab = value },
})
const tabCounts = reactive<Record<AlertTab, number | null>>({ 'low-stock': null, expiring: null, expired: null })
let countRequest = 0
let listRequest = 0
async function loadTabCounts(): Promise<void> {
  const current = ++countRequest
  const results = await Promise.allSettled([
    alertService.getLowStock({ search: query.search || undefined, category_id: query.category_id, page: 1, per_page: 1 }),
    alertService.getExpiring({ within_days: query.within_days, product_id: query.product_id, page: 1, per_page: 1 }),
    alertService.getExpired({ product_id: query.product_id, page: 1, per_page: 1 }),
  ])
  if (current !== countRequest) return
  tabOrder.forEach((tab, index) => {
    const result = results[index]
    tabCounts[tab] = result?.status === 'fulfilled' ? result.value.meta.total : null
  })
}

const pagination = computed(() =>
  activeTab.value === 'low-stock'
    ? lowStockPagination.value
    : activeTab.value === 'expiring'
      ? expiringPagination.value
      : expiredPagination.value,
)

onMounted(() => {
  void loadFilterOptions()
  void loadAlerts()
  void loadTabCounts()
})

async function loadFilterOptions(): Promise<void> {
  optionsLoading.value = true
  optionsError.value = null
  try {
    await categoryStore.fetchCategories()
    if (categoryStore.error) optionsError.value = categoryStore.error
  } catch (requestError: unknown) {
    optionsError.value = getApiErrorDetails(requestError).message
  } finally {
    optionsLoading.value = false
  }
}

async function loadAlerts(): Promise<void> {
  const current = ++listRequest
  loading.value = true
  error.value = null
  try {
    if (activeTab.value === 'low-stock') {
      const result = await alertService.getLowStock({
        search: query.search || undefined,
        category_id: query.category_id,
        per_page: query.per_page,
        page: query.page,
      })
      if (current !== listRequest) return
      lowStockItems.value = result.data
      lowStockPagination.value = result.meta
    } else if (activeTab.value === 'expiring') {
      const result = await alertService.getExpiring({
        within_days: query.within_days,
        product_id: query.product_id,
        per_page: query.per_page,
        page: query.page,
      })
      if (current !== listRequest) return
      expiringItems.value = result.data
      expiringPagination.value = result.meta
    } else {
      const result = await alertService.getExpired({
        product_id: query.product_id,
        per_page: query.per_page,
        page: query.page,
      })
      if (current !== listRequest) return
      expiredItems.value = result.data
      expiredPagination.value = result.meta
    }
  } catch (requestError: unknown) {
    if (current === listRequest) error.value = getApiErrorDetails(requestError).message
  } finally {
    if (current === listRequest) loading.value = false
  }
}

function selectTab(tab: AlertTab): void {
  if (activeTab.value === tab) return
  activeTab.value = tab
  query.page = 1
}

function onTabKeydown(event: KeyboardEvent, index: number): void {
  if (event.key !== 'ArrowRight' && event.key !== 'ArrowLeft') return
  event.preventDefault()
  const delta = event.key === 'ArrowRight' ? 1 : -1
  const nextTab = tabOrder[(index + delta + tabOrder.length) % tabOrder.length]
  if (nextTab) selectTab(nextTab)
}

function applyFilters(): void {
  query.page = 1
}

function clearFilters(): void {
  query.search = ''
  query.category_id = undefined
  query.product_id = undefined
  query.within_days = 30
  query.page = 1
}

function changePage(page: number): void {
  query.page = page
}
function changePageSize(size: number): void {
  query.per_page = size
  query.page = 1
}
useQueryFilters(query, () => { void loadAlerts(); void loadTabCounts() }, ['category_id', 'product_id'])
</script>

<template>
  <section class="page-stack">
    <PageHeader
      kicker="INVENTORY HEALTH"
      title="Alerts"
      subtitle="Review medicines below reorder level and batches approaching or past expiry."
    >
      <template #actions>
        <span class="table-tag">Live inventory thresholds</span>
      </template>
    </PageHeader>

    <div class="alert-tabs" role="tablist" aria-label="Inventory alert categories">
      <button
        type="button"
        role="tab"
        class="alert-tab"
        :class="{ 'alert-tab--active': activeTab === 'low-stock' }"
        :aria-selected="activeTab === 'low-stock'"
        @click="selectTab('low-stock')"
        @keydown="onTabKeydown($event, 0)"
      >
        <span class="tab-dot tab-dot--low" aria-hidden="true"></span>
        <span>Low stock</span>
        <span v-if="tabCounts['low-stock'] !== null" class="tab-count tabular-nums">
          {{ tabCounts['low-stock'] }}
        </span>
      </button>

      <button
        type="button"
        role="tab"
        class="alert-tab"
        :class="{ 'alert-tab--active': activeTab === 'expiring' }"
        :aria-selected="activeTab === 'expiring'"
        @click="selectTab('expiring')"
        @keydown="onTabKeydown($event, 1)"
      >
        <span class="tab-dot tab-dot--soon" aria-hidden="true"></span>
        <span>Expiring soon</span>
        <span v-if="tabCounts.expiring !== null" class="tab-count tabular-nums">
          {{ tabCounts.expiring }}
        </span>
      </button>

      <button
        type="button"
        role="tab"
        class="alert-tab"
        :class="{ 'alert-tab--active': activeTab === 'expired' }"
        :aria-selected="activeTab === 'expired'"
        @click="selectTab('expired')"
        @keydown="onTabKeydown($event, 2)"
      >
        <span class="tab-dot tab-dot--expired" aria-hidden="true"></span>
        <span>Expired stock</span>
        <span v-if="tabCounts.expired !== null" class="tab-count tabular-nums">
          {{ tabCounts.expired }}
        </span>
      </button>
    </div>

    <div class="filter-panel">
      <form class="filter-grid alert-filter-grid" @submit.prevent="applyFilters">
        <label v-if="activeTab === 'low-stock'" class="filter-field filter-field--search">
          <span class="filter-field__label">Search products</span>
          <input v-model.trim="query.search" type="search" class="ui-input" placeholder="Name or SKU" />
        </label>
        <div v-else class="filter-field filter-field--search">
          <span class="filter-field__label">Product</span>
          <SearchSelect v-model="query.product_id" :load="loadProductOptions" :resolve="resolveProductOption" placeholder="All products" aria-label="Product" />
        </div>
        <label v-if="activeTab === 'low-stock'" class="filter-field">
          <span class="filter-field__label">Category</span>
          <select v-model.number="query.category_id" class="ui-select" :disabled="optionsLoading">
            <option :value="undefined">All categories</option>
            <option v-for="category in categoryStore.categories" :key="category.id" :value="category.id">{{ category.name }}</option>
          </select>
        </label>
        <label v-else class="filter-field">
          <span class="filter-field__label">Expiry window</span>
          <select v-model.number="query.within_days" class="ui-select" :disabled="activeTab === 'expired'">
            <option :value="30">Next 30 days</option>
            <option :value="60">Next 60 days</option>
            <option :value="90">Next 90 days</option>
          </select>
        </label>
        <div class="filter-actions">
          <button class="btn btn--ghost" type="button" @click="clearFilters">Clear</button>
        </div>
      </form>

      <p v-if="optionsError" class="filter-note" role="status">
        Some filter options are unavailable: {{ optionsError }}
        <button type="button" class="inline-retry" @click="loadFilterOptions">Try again</button>
      </p>
    </div>

    <StateBanner
      v-if="error"
      tone="error"
      title="Alerts could not be loaded"
      :message="error"
      action-label="Try again"
      @action="loadAlerts"
    />

    <section class="surface-card" role="tabpanel">
      <div class="table-header">
        <div>
          <h2 class="table-header__title">
            {{
              activeTab === 'low-stock'
                ? 'Products at or below reorder level'
                : activeTab === 'expiring'
                  ? `Batches expiring within ${query.within_days} days`
                  : 'Expired batches with stock remaining'
            }}
          </h2>
          <p class="table-header__meta tabular-nums">
            {{
              loading && !pagination
                ? 'Loading alerts…'
                : pagination
                  ? `${pagination.total.toLocaleString()} active alerts`
                  : ''
            }}
          </p>
        </div>
        <StatusBadge
          :label="
            activeTab === 'low-stock'
              ? 'Replenish'
              : activeTab === 'expiring'
                ? 'Review soon'
                : 'Action required'
          "
          :tone="activeTab === 'expired' ? 'danger' : 'warning'"
        />
      </div>

      <ResponsiveTable>
        <table v-if="activeTab === 'low-stock'" class="data-table">
          <thead>
            <tr>
              <th>Product</th>
              <th>Category</th>
              <th class="num-col">Available</th>
              <th class="num-col">Reorder level</th>
              <th class="num-col">Shortage</th>
              <th>Status</th>
            </tr>
          </thead>
          <tbody v-if="loading && lowStockItems.length === 0">
            <tr v-for="row in 4" :key="row">
              <td v-for="col in 6" :key="col">
                <span class="skeleton-line" style="width: 72%"></span>
              </td>
            </tr>
          </tbody>
          <tbody v-else-if="!error && lowStockItems.length === 0">
            <tr>
              <td colspan="6">
                <EmptyState
                  icon="check"
                  title="No low-stock products"
                  description="Active products are currently above their reorder thresholds."
                />
              </td>
            </tr>
          </tbody>
          <tbody v-else>
            <tr v-for="product in lowStockItems" :key="product.id">
              <td>
                <RouterLink :to="`/products/${product.id}`" class="cell-link product-cell">
                  <strong class="cell-primary">{{ product.name }}</strong>
                  <span class="cell-secondary">
                    {{ product.generic_name || 'Generic name not set' }} ·
                    <span class="code-mono">{{ product.sku }}</span>
                  </span>
                </RouterLink>
              </td>
              <td>{{ product.category?.name ?? 'Unassigned' }}</td>
              <td class="num-col">
                <strong class="cell-primary">{{ product.available_stock.toLocaleString() }}</strong>
              </td>
              <td class="num-col">{{ product.reorder_level.toLocaleString() }}</td>
              <td class="num-col">
                <strong class="shortage-value">
                  {{ product.shortage_quantity.toLocaleString() }} short
                </strong>
              </td>
              <td>
                <StatusBadge
                  :label="product.available_stock === 0 ? 'Out of stock' : 'Low stock'"
                  :tone="product.available_stock === 0 ? 'danger' : 'warning'"
                />
              </td>
            </tr>
          </tbody>
        </table>

        <table v-else class="data-table">
          <thead>
            <tr>
              <th>Product</th>
              <th>Batch</th>
              <th>Supplier</th>
              <th>Expiry date</th>
              <th>Time remaining</th>
              <th class="num-col">Remaining</th>
              <th>Status</th>
            </tr>
          </thead>
          <tbody
            v-if="
              loading &&
              (activeTab === 'expiring' ? expiringItems.length === 0 : expiredItems.length === 0)
            "
          >
            <tr v-for="row in 4" :key="row">
              <td v-for="col in 7" :key="col">
                <span class="skeleton-line" style="width: 72%"></span>
              </td>
            </tr>
          </tbody>
          <tbody
            v-else-if="
              !error &&
              (activeTab === 'expiring' ? expiringItems.length === 0 : expiredItems.length === 0)
            "
          >
            <tr>
              <td colspan="7">
                <EmptyState
                  :icon="activeTab === 'expiring' ? 'check' : 'batches'"
                  :title="
                    activeTab === 'expiring'
                      ? 'No batches in this expiry window'
                      : 'No expired stock found'
                  "
                  :description="
                    activeTab === 'expiring'
                      ? 'Positive stock batches are outside the selected window.'
                      : 'There are no expired batches with quantity remaining.'
                  "
                />
              </td>
            </tr>
          </tbody>
          <tbody v-else>
            <tr
              v-for="batch in activeTab === 'expiring' ? expiringItems : expiredItems"
              :key="batch.id"
            >
              <td>
                <RouterLink
                  v-if="batch.product"
                  :to="`/products/${batch.product.id}`"
                  class="cell-link product-cell"
                >
                  <strong class="cell-primary">{{ batch.product.name }}</strong>
                  <span class="cell-secondary code-mono">{{ batch.product.sku }}</span>
                </RouterLink>
                <div v-else class="cell-stack product-cell">
                  <strong class="cell-primary">Product unavailable</strong>
                  <span class="cell-secondary">Product #{{ batch.product_id }}</span>
                </div>
              </td>
              <td>
                <strong class="code-mono batch-number">{{ batch.batch_number }}</strong>
              </td>
              <td>{{ batch.supplier?.name ?? 'Not recorded' }}</td>
              <td class="tabular-nums">{{ formatDate(batch.expiry_date) }}</td>
              <td>
                <span
                  class="days-label"
                  :class="
                    batch.is_expired
                      ? 'days-label--expired'
                      : batch.days_until_expiry <= 30
                        ? 'days-label--soon'
                        : 'days-label--ok'
                  "
                >
                  {{ formatExpiryCountdown(batch.days_until_expiry, batch.is_expired) }}
                </span>
              </td>
              <td class="num-col">
                <strong class="cell-primary">{{ batch.quantity_on_hand.toLocaleString() }}</strong>
                <span class="quantity-unit">{{ batch.product?.unit ?? 'units' }}</span>
              </td>
              <td>
                <StatusBadge
                  :label="
                    batch.is_expired
                      ? 'Expired'
                      : batch.days_until_expiry === 0
                        ? 'Expires today'
                        : 'Expiring'
                  "
                  :tone="batch.is_expired ? 'danger' : 'warning'"
                />
              </td>
            </tr>
          </tbody>
        </table>
      </ResponsiveTable>

      <AppPagination
        :pagination="pagination"
        :loading="loading"
        item-label="alerts"
        @page="changePage"
        @size="changePageSize"
      />
    </section>
  </section>
</template>

<style scoped>
.alert-tabs {
  display: flex;
  flex-wrap: wrap;
  gap: 6px;
  padding: 6px;
  border: 0;
  border-radius: var(--radius-lg);
  background: var(--color-white);
}

.alert-tab {
  display: inline-flex;
  min-height: 38px;
  align-items: center;
  gap: 8px;
  padding: 0 14px;
  border: 1px solid transparent;
  border-radius: var(--radius-md);
  color: var(--color-muted);
  background: transparent;
  font-size: var(--text-ui);
  font-weight: 600;
  transition: background-color 0.15s ease, color 0.15s ease, border-color 0.15s ease;
}

.alert-tab:hover {
  color: var(--color-ink);
  background: var(--color-surface-subtle);
}

.alert-tab--active {
  border-color: var(--status-success-border);
  color: var(--status-success-text);
  background: var(--status-success-bg);
}

.tab-dot {
  width: 7px;
  height: 7px;
  border-radius: 50%;
}

.tab-dot--low {
  background: var(--status-warning-accent);
}

.tab-dot--soon {
  background: var(--status-warning-accent);
}

.tab-dot--expired {
  background: var(--status-danger-text);
}

.tab-count {
  display: inline-flex;
  min-width: 22px;
  height: 20px;
  align-items: center;
  justify-content: center;
  padding: 0 6px;
  border-radius: var(--radius-sm);
  color: var(--status-success-text);
  background: rgba(17, 100, 66, 0.12);
  font-size: var(--text-caption);
  font-weight: 700;
}



.product-cell {
  max-width: 250px;
}

.product-cell .cell-primary,
.product-cell .cell-secondary {
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.batch-number {
  color: var(--color-ink);
  font-weight: 600;
}

.shortage-value {
  color: var(--status-warning-text);
  font-size: var(--text-body);
  font-weight: 700;
}

.days-label {
  font-size: var(--text-ui);
  font-weight: 600;
  white-space: nowrap;
}

.days-label--ok {
  color: var(--status-success-text);
}

.days-label--soon {
  color: var(--status-warning-text);
}

.days-label--expired {
  color: var(--status-danger-text);
}

.quantity-unit {
  padding-left: 5px;
  color: var(--color-muted);
  font-size: var(--text-caption);
}
</style>
