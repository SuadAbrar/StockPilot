<script setup lang="ts">
import ResponsiveTable from '@/components/ui/ResponsiveTable.vue'
import { batchService } from '@/services/batchService'
import { useQueryFilters } from '@/composables/useQueryFilters'
import { useTableTools, collectPages, filterKey } from '@/composables/useTableTools'
import SortHeader from '@/components/ui/SortHeader.vue'
import TableTools from '@/components/ui/TableTools.vue'
import { computed, onMounted } from 'vue'
import { RouterLink } from 'vue-router'
import AppIcon from '@/components/layout/AppIcon.vue'
import AppPagination from '@/components/ui/AppPagination.vue'
import EmptyState from '@/components/ui/EmptyState.vue'
import PageHeader from '@/components/ui/PageHeader.vue'
import StateBanner from '@/components/ui/StateBanner.vue'
import StatusBadge, { type StatusTone } from '@/components/ui/StatusBadge.vue'
import SearchSelect from '@/components/ui/SearchSelect.vue'
import { loadProductFilterOptions, loadSupplierFilterOptions, resolveProductOption, resolveSupplierOption } from '@/composables/useInventoryOptions'
import { useAuthStore } from '@/stores/auth'
import { useBatchStore } from '@/stores/batches'
import type { InventoryBatch } from '@/types/batches'
import { formatCurrency, formatDate, formatExpiryCountdown } from '@/utils/formatters'

const auth = useAuthStore()
const batchStore = useBatchStore()
const canViewProducts = computed(() => auth.can('products.view'))
const canViewSuppliers = computed(() => auth.can('suppliers.view'))
const canViewValuation = computed(() => auth.can('reports.valuation.view'))
onMounted(() => void batchStore.fetchBatches())

function applyFilters(): void {
  batchStore.query.page = 1
}

function clearFilters(): void {
  batchStore.query.search = ''
  batchStore.query.product_id = undefined
  batchStore.query.supplier_id = undefined
  batchStore.query.status_filter = ''
  batchStore.query.page = 1
}

function changePage(page: number): void {
  batchStore.query.page = page
}

function expiryTone(batch: InventoryBatch): StatusTone {
  if (batch.is_expired) return 'danger'
  if (batch.days_until_expiry <= 30) return 'warning'
  return 'success'
}

function batchStockBadge(batch: InventoryBatch): { label: string; tone: StatusTone } {
  if (batch.quantity_on_hand === 0) return { label: 'Depleted', tone: 'neutral' }
  return batch.is_expired
    ? { label: 'Expired stock', tone: 'danger' }
    : { label: 'Available', tone: 'success' }
}

function getTableRows() { return batchStore.batches }
const batchColumns = [
  { label: 'Product', value: (r: InventoryBatch) => r.product?.name },
  { label: 'Batch number', value: (r: InventoryBatch) => r.batch_number },
  { label: 'Supplier', value: (r: InventoryBatch) => r.supplier?.name },
  { label: 'Expiry', value: (r: InventoryBatch) => r.expiry_date },
  { label: 'Remaining', value: (r: InventoryBatch) => r.quantity_on_hand },
  ...(canViewValuation.value ? [{ label: 'Unit cost', value: (r: InventoryBatch) => Number(r.unit_cost) }] : []),
  { label: 'Stock status', value: (r: InventoryBatch) => r.is_expired ? "Expired" : r.quantity_on_hand ? "Available" : "Depleted" }
]
const {
  sortedRows, sortColumn, ascending, toggleSort, busy: tableBusy, error: tableError, selected, allSelected, toggleRow, toggleAll, exportCsv,
} = useTableTools<NonNullable<ReturnType<typeof getTableRows>[number]>>(
  getTableRows, batchColumns, (r) => r.id,
  {
    loadAll: () => {
      const params = { ...batchStore.query }
      return collectPages((page, per_page) => batchService.getBatches({ ...params, status: ['available', 'expired', 'depleted'].includes(params.status_filter) ? params.status_filter as 'available' | 'expired' | 'depleted' : undefined, expiring_within_days: params.status_filter.startsWith('expiring_') ? Number(params.status_filter.slice(9)) : undefined, page, per_page }))
    },
    page: () => batchStore.query.page,
    pageSize: () => batchStore.query.per_page,
    filterKey: () => filterKey(batchStore.query),
  }
)
function changePageSize(size: number): void {
  batchStore.query.per_page = size
  batchStore.query.page = 1
}

Object.assign(batchStore.query, { search: '', product_id: undefined, supplier_id: undefined, status_filter: '', per_page: 25, page: 1 })
useQueryFilters(batchStore.query, () => void batchStore.fetchBatches(), ['product_id', 'supplier_id'])
</script>

<template>
  <section class="page-stack">
    <PageHeader
      kicker="INVENTORY TRACEABILITY"
      title="Batches & expiry"
      subtitle="Track medicine lots, remaining quantities, suppliers, and expiry dates."
    >
      <template #actions>
        <span class="table-tag">Expiry date · FEFO order</span>
      </template>
    </PageHeader>

    <div class="filter-panel">
      <form class="filter-grid" @submit.prevent="applyFilters">
        <label class="filter-field filter-field--search">
          <span class="filter-field__label">Search batches</span>
          <div class="input-wrap">
            <span class="input-wrap__icon"><AppIcon name="search" :size="16" /></span>
            <input
              v-model.trim="batchStore.query.search"
              type="search"
              class="ui-input ui-input--with-icon"
              placeholder="Search batch number, product or SKU"
            />
          </div>
        </label>

        <div v-if="canViewProducts" class="filter-field">
          <span class="filter-field__label">Product</span>
          <SearchSelect v-model="batchStore.query.product_id" :load="loadProductFilterOptions" :resolve="resolveProductOption" placeholder="All products" aria-label="Product" />
        </div>
        <div v-if="canViewSuppliers" class="filter-field">
          <span class="filter-field__label">Supplier</span>
          <SearchSelect v-model="batchStore.query.supplier_id" :load="loadSupplierFilterOptions" :resolve="resolveSupplierOption" placeholder="All suppliers" aria-label="Supplier" />
        </div>

        <label class="filter-field">
          <span class="filter-field__label">Expiry / stock status</span>
          <select v-model="batchStore.query.status_filter" class="ui-select">
            <option value="">All batches</option>
            <option value="available">Available stock</option>
            <option value="expiring_30">Expiring within 30 days</option>
            <option value="expiring_60">Expiring within 60 days</option>
            <option value="expiring_90">Expiring within 90 days</option>
            <option value="expired">Expired stock</option>
            <option value="depleted">Depleted batches</option>
          </select>
        </label>

        <div class="filter-actions">
          <button class="btn btn--soft" type="submit" :disabled="batchStore.loading">
            Apply filters
          </button>
          <button class="btn btn--ghost" type="button" @click="clearFilters">Clear</button>
        </div>
      </form>

    </div>

    <StateBanner
      v-if="batchStore.error"
      tone="error"
      title="Batches could not be loaded"
      :message="batchStore.error"
      action-label="Try again"
      @action="batchStore.fetchBatches()"
    />

    <section class="surface-card">
      <div class="table-header">
        <div>
          <h2 class="table-header__title">Inventory batches</h2>
          <p class="table-header__meta tabular-nums">
            {{
              batchStore.loading && !batchStore.pagination
                ? 'Loading batches…'
                : batchStore.pagination
                  ? `${batchStore.pagination.total.toLocaleString()} batches tracked`
                  : ''
            }}
          </p>
        </div>
        <span class="table-tag">Earliest expiry first</span>
      </div>

      <TableTools :count="sortedRows.length" :busy="tableBusy" :error="tableError" :selected-count="selected.length" @export="exportCsv('BatchList', $event)" />

      <ResponsiveTable>
        <table class="data-table">
          <thead>
            <tr>
              <th><input type="checkbox" aria-label="Select all on this page" :checked="allSelected" @change="toggleAll" /></th>
              <SortHeader label="Product" :index="0" :active="sortColumn" :ascending="ascending" @sort="toggleSort" />
              <SortHeader label="Batch number" :index="1" :active="sortColumn" :ascending="ascending" @sort="toggleSort" />
              <SortHeader label="Supplier" :index="2" :active="sortColumn" :ascending="ascending" @sort="toggleSort" />
              <SortHeader label="Expiry" :index="3" :active="sortColumn" :ascending="ascending" @sort="toggleSort" />
              <SortHeader label="Remaining" :index="4" :active="sortColumn" :ascending="ascending" :numeric="true" @sort="toggleSort" />
              <SortHeader v-if="canViewValuation" label="Unit cost" :index="5" :active="sortColumn" :ascending="ascending" :numeric="true" @sort="toggleSort" />
              <SortHeader label="Stock status" :index="canViewValuation ? 6 : 5" :active="sortColumn" :ascending="ascending" @sort="toggleSort" />
            </tr>
          </thead>
          <tbody v-if="batchStore.loading && batchStore.batches.length === 0">
            <tr v-for="row in 5" :key="row">
              <td v-for="column in (canViewValuation ? 8 : 7)" :key="column">
                <span class="skeleton-line" style="width: 72%"></span>
              </td>
            </tr>
          </tbody>
          <tbody v-else-if="!batchStore.error && batchStore.batches.length === 0">
            <tr>
              <td :colspan="canViewValuation ? 8 : 7">
                <EmptyState
                  icon="batches"
                  title="No batches match these filters"
                  description="Try a different product, supplier, search term, or expiry status."
                  action-label="Clear filters"
                  @action="clearFilters"
                />
              </td>
            </tr>
          </tbody>
          <tbody v-else>
            <tr v-for="batch in sortedRows" :key="batch.id">
              <td><input type="checkbox" :aria-label="'Select ' + batch.batch_number" :checked="selected.includes(batch.id)" @change="toggleRow(batch.id)" /></td>
              <td>
                <RouterLink
                  v-if="batch.product && canViewProducts"
                  :to="`/products/${batch.product.id}`"
                  class="cell-link product-cell"
                >
                  <strong class="cell-primary">{{ batch.product.name }}</strong>
                  <span class="cell-secondary code-mono">{{ batch.product.sku }}</span>
                </RouterLink>
                <div v-else-if="batch.product" class="cell-stack product-cell">
                  <strong class="cell-primary">{{ batch.product.name }}</strong>
                  <span class="cell-secondary code-mono">{{ batch.product.sku }}</span>
                </div>
                <div v-else class="cell-stack product-cell">
                  <strong class="cell-primary">Product unavailable</strong>
                  <span class="cell-secondary">Product #{{ batch.product_id }}</span>
                </div>
              </td>
              <td>
                <span class="code-mono batch-number">{{ batch.batch_number }}</span>
              </td>
              <td>{{ batch.supplier?.name ?? 'Not recorded' }}</td>
              <td>
                <div class="cell-stack">
                  <strong class="cell-primary tabular-nums">
                    {{ formatDate(batch.expiry_date) }}
                  </strong>
                  <span class="expiry-note" :class="`expiry-note--${expiryTone(batch)}`">
                    {{ formatExpiryCountdown(batch.days_until_expiry, batch.is_expired) }}
                  </span>
                </div>
              </td>
              <td class="num-col">
                <strong class="quantity-value">{{ batch.quantity_on_hand.toLocaleString() }}</strong>
                <span class="quantity-unit">{{ batch.product?.unit ?? 'units' }}</span>
              </td>
              <td v-if="canViewValuation" class="num-col cost-value">{{ formatCurrency(batch.unit_cost) }}</td>
              <td>
                <StatusBadge
                  :label="batchStockBadge(batch).label"
                  :tone="batchStockBadge(batch).tone"
                />
              </td>
            </tr>
          </tbody>
        </table>
      </ResponsiveTable>

      <AppPagination
        :pagination="batchStore.pagination"
        :loading="batchStore.loading"
        item-label="batches"
        @page="changePage"
        @size="changePageSize"
      />
    </section>
  </section>
</template>

<style scoped>


.product-cell {
  max-width: 240px;
}

.product-cell .cell-primary {
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.batch-number {
  color: var(--color-ink);
  font-weight: 600;
}

.expiry-note {
  font-size: var(--text-caption);
  font-weight: 600;
}

.expiry-note--success {
  color: var(--status-success-text);
}

.expiry-note--warning {
  color: var(--status-warning-text);
}

.expiry-note--danger {
  color: var(--status-danger-text);
}

.quantity-value {
  color: var(--color-ink);
  font-size: var(--text-body);
  font-weight: 700;
}

.quantity-unit {
  padding-left: 5px;
  color: var(--color-muted);
  font-size: var(--text-caption);
}

.cost-value {
  color: var(--color-ink);
  font-weight: 600;
}
</style>
