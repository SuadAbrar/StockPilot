<script setup lang="ts">
import ResponsiveTable from '@/components/ui/ResponsiveTable.vue'
import { movementService } from '@/services/movementService'
import { useQueryFilters } from '@/composables/useQueryFilters'
import { useTableTools, collectPages, filterKey } from '@/composables/useTableTools'
import SortHeader from '@/components/ui/SortHeader.vue'
import TableTools from '@/components/ui/TableTools.vue'
import { computed, onMounted, ref } from 'vue'
import { RouterLink } from 'vue-router'
import AppIcon from '@/components/layout/AppIcon.vue'
import AppPagination from '@/components/ui/AppPagination.vue'
import EmptyState from '@/components/ui/EmptyState.vue'
import PageHeader from '@/components/ui/PageHeader.vue'
import StateBanner from '@/components/ui/StateBanner.vue'
import StatusBadge, { type StatusTone } from '@/components/ui/StatusBadge.vue'
import SearchSelect from '@/components/ui/SearchSelect.vue'
import { loadBatchOptions, resolveBatchOption, loadProductFilterOptions, resolveProductOption } from '@/composables/useInventoryOptions'
import { useAuthStore } from '@/stores/auth'
import { useMovementStore } from '@/stores/movements'
import type { StockMovement } from '@/types/movements'
import { formatDateTime, pluralUnit } from '@/utils/formatters'
import { movementReasonLabel } from '@/utils/movements'

const auth = useAuthStore()
const movementStore = useMovementStore()
const canReceiveStock = computed(() => auth.can('stock.receive'))
const canIssueStock = computed(() => auth.can('stock.issue'))
const canViewProducts = computed(() => auth.can('products.view'))
const canViewBatches = computed(() => auth.can('batches.view'))
const dateError = ref<string | null>(null)

const movementConfig: Record<StockMovement['type'], { label: string; tone: StatusTone }> = {
  in: { label: 'Stock in', tone: 'success' },
  out: { label: 'Stock out', tone: 'info' },
  adjustment: { label: 'Adjustment', tone: 'neutral' },
}

onMounted(() => void movementStore.fetchMovements())

function applyFilters(): void {
  dateError.value = null
  const { from_date: fromDate, to_date: toDate } = movementStore.query
  if (fromDate && toDate && fromDate > toDate) {
    dateError.value = 'From date must be on or before the to date.'
    return
  }
  movementStore.query.page = 1
}

function clearFilters(): void {
  movementStore.query.product_id = undefined
  movementStore.query.batch_id = undefined
  movementStore.query.type_filter = ''
  movementStore.query.from_date = undefined
  movementStore.query.to_date = undefined
  movementStore.query.page = 1
  dateError.value = null
}

function changePage(page: number): void {
  movementStore.query.page = page
}

function quantityLabel(movement: StockMovement): string {
  if (movement.type === 'adjustment' && movement.quantity > 0) {
    return `+${movement.quantity.toLocaleString()}`
  }
  return movement.quantity.toLocaleString()
}

function quantityVerb(movement: StockMovement): string {
  if (movement.type === 'in') return 'Received'
  if (movement.type === 'adjustment') return 'Adjusted'
  return movement.reason === 'expiry' ? 'Disposed' : 'Issued'
}

function getTableRows() { return movementStore.movements }
const {
  sortedRows, sortColumn, ascending, toggleSort, busy: tableBusy, error: tableError, exportCsv,
} = useTableTools<NonNullable<ReturnType<typeof getTableRows>[number]>>(
  getTableRows, [
  { label: 'Date & time', value: (r) => r.created_at },
  { label: 'Product / Batch', value: (r) => r.batch?.product?.name },
  { label: 'Type', value: (r) => r.type },
  { label: 'Quantity', value: (r) => r.quantity },
  { label: 'Balance change', value: (r) => r.quantity_after - r.quantity_before },
  { label: 'Reference / Notes', value: (r) => r.reference }
  ], undefined,
  {
    loadAll: () => {
      const params = { ...movementStore.query }
      return collectPages((page, per_page) => movementService.getMovements({ ...params, type: params.type_filter || undefined, page, per_page }))
    },
    page: () => movementStore.query.page,
    pageSize: () => movementStore.query.per_page,
    filterKey: () => filterKey(movementStore.query),
  }
)
function changePageSize(size: number): void {
  movementStore.query.per_page = size
  movementStore.query.page = 1
}

Object.assign(movementStore.query, { product_id: undefined, batch_id: undefined, type_filter: '', from_date: undefined, to_date: undefined, per_page: 25, page: 1 })
useQueryFilters(movementStore.query, () => {
  const { from_date, to_date } = movementStore.query
  dateError.value = from_date && to_date && from_date > to_date ? 'From date must be on or before the to date.' : null
  if (!dateError.value) void movementStore.fetchMovements()
}, ['product_id', 'batch_id', 'from_date', 'to_date'])
</script>

<template>
  <section class="page-stack">
    <PageHeader
      kicker="INVENTORY AUDIT"
      title="Stock movement history"
      subtitle="Review the immutable ledger of receipts, issues, and batch adjustments."
    >
      <template #actions>
        <RouterLink v-if="canReceiveStock" to="/stock/in" class="btn btn--primary">
          <AppIcon name="plus" :size="16" />
          <span>Receive stock</span>
        </RouterLink>
        <RouterLink v-if="canIssueStock" to="/stock/out" class="btn btn--secondary">
          <span>Issue stock</span>
          <AppIcon name="arrow-right" :size="15" />
        </RouterLink>
      </template>
    </PageHeader>

    <div class="filter-panel">
      <form class="filter-grid" @submit.prevent="applyFilters">
        <div v-if="canViewProducts" class="filter-field">
          <span class="filter-field__label">Product</span>
          <SearchSelect v-model="movementStore.query.product_id" :load="loadProductFilterOptions" :resolve="resolveProductOption" placeholder="All products" aria-label="Product" />
        </div>

        <label v-if="canViewBatches" class="filter-field">
          <span class="filter-field__label">Batch number</span>
          <SearchSelect v-model="movementStore.query.batch_id" :load="loadBatchOptions" :resolve="resolveBatchOption" aria-label="Batch number"
            placeholder="Search batch numbers" />
        </label>

        <label class="filter-field">
          <span class="filter-field__label">Movement type</span>
          <select v-model="movementStore.query.type_filter" class="ui-select">
            <option value="">All types</option>
            <option value="in">Stock in</option>
            <option value="out">Stock out</option>
            <option value="adjustment">Adjustment</option>
          </select>
        </label>

        <label class="filter-field">
          <span class="filter-field__label">From date</span>
          <input v-model="movementStore.query.from_date" type="date" class="ui-input tabular-nums" />
        </label>

        <label class="filter-field">
          <span class="filter-field__label">To date</span>
          <input v-model="movementStore.query.to_date" type="date" class="ui-input tabular-nums" />
        </label>

        <div class="filter-actions">
          <button class="btn btn--soft" type="submit" :disabled="movementStore.loading">
            Apply filters
          </button>
          <button class="btn btn--ghost" type="button" @click="clearFilters">Clear</button>
        </div>
      </form>

      <p v-if="dateError" class="filter-note" role="alert">{{ dateError }}</p>
    </div>

    <StateBanner
      v-if="movementStore.error"
      tone="error"
      title="Movement history could not be loaded"
      :message="movementStore.error"
      action-label="Try again"
      @action="movementStore.fetchMovements()"
    />

    <section class="surface-card">
      <div class="table-header">
        <div>
          <h2 class="table-header__title">Audit ledger</h2>
          <p class="table-header__meta tabular-nums">
            {{
              movementStore.loading && !movementStore.pagination
                ? 'Loading movement history…'
                : movementStore.pagination
                  ? `${movementStore.pagination.total.toLocaleString()} ledger entries`
                  : ''
            }}
          </p>
        </div>
        <span class="table-tag">Newest first</span>
      </div>

      <TableTools :count="sortedRows.length" :busy="tableBusy" :error="tableError" @export="exportCsv('MovementHistory', $event)" />

      <ResponsiveTable>
        <table class="data-table">
          <thead>
            <tr>
              <SortHeader label="Date & time" :index="0" :active="sortColumn" :ascending="ascending" @sort="toggleSort" />
              <SortHeader label="Product / Batch" :index="1" :active="sortColumn" :ascending="ascending" @sort="toggleSort" />
              <SortHeader label="Type" :index="2" :active="sortColumn" :ascending="ascending" @sort="toggleSort" />
              <SortHeader label="Quantity" :index="3" :active="sortColumn" :ascending="ascending" :numeric="true" @sort="toggleSort" />
              <SortHeader label="Balance change" :index="4" :active="sortColumn" :ascending="ascending" :numeric="true" @sort="toggleSort" />
              <SortHeader label="Reference / Notes" :index="5" :active="sortColumn" :ascending="ascending" @sort="toggleSort" />
            </tr>
          </thead>
          <tbody v-if="movementStore.loading && movementStore.movements.length === 0">
            <tr v-for="row in 5" :key="row">
              <td v-for="column in 6" :key="column">
                <span class="skeleton-line" style="width: 72%"></span>
              </td>
            </tr>
          </tbody>
          <tbody v-else-if="!movementStore.error && movementStore.movements.length === 0">
            <tr>
              <td colspan="6">
                <EmptyState
                  icon="movements"
                  title="No movements found"
                  description="Ledger entries will appear here after stock is received, issued, or adjusted."
                  action-label="Clear filters"
                  @action="clearFilters"
                />
              </td>
            </tr>
          </tbody>
          <tbody v-else>
            <tr v-for="movement in sortedRows" :key="movement.id">
              <td class="date-cell tabular-nums">{{ formatDateTime(movement.created_at) }}</td>
              <td>
                <RouterLink
                  v-if="movement.batch?.product?.id && canViewProducts"
                  :to="`/products/${movement.batch.product.id}`"
                  class="cell-link product-cell"
                >
                  <strong class="cell-primary">{{ movement.batch.product.name }}</strong>
                  <span class="cell-secondary code-mono">
                    {{ movement.batch.batch_number }}
                  </span>
                </RouterLink>
                <div v-else-if="movement.batch?.product" class="cell-stack product-cell">
                  <strong class="cell-primary">{{ movement.batch.product.name }}</strong>
                  <span class="cell-secondary code-mono">
                    {{ movement.batch.batch_number }}
                  </span>
                </div>
                <div v-else class="cell-stack product-cell">
                  <strong class="cell-primary">
                    Product #{{ movement.batch?.product_id ?? '—' }}
                  </strong>
                  <span class="cell-secondary code-mono">
                    {{ movement.batch?.batch_number ?? `Batch #${movement.batch_id}` }}
                  </span>
                </div>
              </td>
              <td>
                <div class="cell-stack">
                  <StatusBadge
                    :label="movementConfig[movement.type].label"
                    :tone="movementConfig[movement.type].tone"
                  />
                  <span v-if="movementReasonLabel(movement.reason)" class="cell-secondary">
                    {{ movementReasonLabel(movement.reason) }}
                  </span>
                </div>
              </td>
              <td class="num-col">
                <strong
                  class="movement-quantity"
                  :class="`movement-quantity--${movement.type}`"
                >
                  {{ quantityLabel(movement) }}
                </strong>
                <span class="cell-secondary">{{ quantityVerb(movement) }}</span>
                <span v-if="movement.batch?.product?.unit" class="quantity-unit">
                  {{ pluralUnit(movement.batch.product.unit) }}
                </span>
              </td>
              <td class="num-col">
                <div class="cell-stack">
                  <strong class="cell-primary tabular-nums">
                    {{ movement.quantity_before.toLocaleString() }} →
                    {{ movement.quantity_after.toLocaleString() }}
                  </strong>
                  <span class="cell-secondary">Before → after</span>
                </div>
              </td>
              <td>
                <div class="cell-stack reference-cell">
                  <strong class="cell-primary">{{ movement.reference || 'No reference' }}</strong>
                  <span class="cell-secondary">{{ movement.notes || 'No notes' }}</span>
                  <span class="cell-secondary">
                    {{ movement.user ? `By ${movement.user.name}` : 'User not recorded' }}
                  </span>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </ResponsiveTable>

      <AppPagination
        :pagination="movementStore.pagination"
        :loading="movementStore.loading"
        item-label="movements"
        @page="changePage"
        @size="changePageSize"
      />
    </section>
  </section>
</template>

<style scoped>
.filter-field--narrow {
  min-width: 120px;
  flex: 0.7 1 130px;
}



.date-cell {
  min-width: 160px;
  color: var(--color-ink-secondary);
  white-space: nowrap;
}

.product-cell,
.reference-cell {
  max-width: 240px;
}

.product-cell .cell-primary,
.product-cell .cell-secondary,
.reference-cell .cell-primary,
.reference-cell .cell-secondary {
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.movement-quantity {
  font-size: var(--text-body);
  font-weight: 700;
}

.movement-quantity--in {
  color: var(--status-success-text);
}

.movement-quantity--out {
  color: var(--status-info-text);
}

.movement-quantity--adjustment {
  color: var(--status-neutral-text);
}

.quantity-unit {
  padding-left: 5px;
  color: var(--color-muted);
  font-size: var(--text-caption);
}
</style>
