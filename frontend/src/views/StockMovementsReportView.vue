<script setup lang="ts">
import ResponsiveTable from '@/components/ui/ResponsiveTable.vue'
import { useQueryFilters } from '@/composables/useQueryFilters'
import { useTableTools, collectPages, filterKey } from '@/composables/useTableTools'
import SortHeader from '@/components/ui/SortHeader.vue'
import TableTools from '@/components/ui/TableTools.vue'
import ReportPrint from '@/components/reports/ReportPrint.vue'
import { computed, onMounted, reactive, ref } from 'vue'
import { RouterLink } from 'vue-router'
import ReportPagination from '@/components/reports/ReportPagination.vue'
import EmptyState from '@/components/ui/EmptyState.vue'
import PageHeader from '@/components/ui/PageHeader.vue'
import StateBanner from '@/components/ui/StateBanner.vue'
import StatusBadge, { type StatusTone } from '@/components/ui/StatusBadge.vue'
import { getApiErrorDetails } from '@/services/apiClient'
import { reportService } from '@/services/reportService'
import { useAuthStore } from '@/stores/auth'
import type { PaginationMeta } from '@/types/api'
import type { StockMovementReportRow } from '@/types/reports'
import { formatDate } from '@/utils/formatters'

const auth = useAuthStore()
const canViewProducts = computed(() => auth.can('products.view'))

const rows = ref<StockMovementReportRow[]>([])
const pagination = ref<PaginationMeta | null>(null)
const dateRange = ref<{ from_date: string; to_date: string } | null>(null)
const loading = ref(false)
const error = ref<string | null>(null)
const dateError = ref<string | null>(null)
const query = reactive({ from_date: '', to_date: '', per_page: 25, page: 1 })

const movementConfig: Record<StockMovementReportRow['type'], { label: string; tone: StatusTone }> = {
  in: { label: 'Stock in', tone: 'success' },
  out: { label: 'Stock out', tone: 'info' },
  adjustment: { label: 'Adjustment', tone: 'neutral' },
}

onMounted(() => void loadReport())

async function loadReport(): Promise<void> {
  if (query.from_date && query.to_date && query.from_date > query.to_date) {
    dateError.value = 'From date must be on or before the to date.'
    return
  }
  dateError.value = null
  loading.value = true
  error.value = null
  try {
    const result = await reportService.getStockMovements({
      from_date: query.from_date || undefined,
      to_date: query.to_date || undefined,
      per_page: query.per_page,
      page: query.page,
    })
    rows.value = result.data
    pagination.value = result.meta
    dateRange.value = result.date_range
  } catch (requestError: unknown) {
    error.value = getApiErrorDetails(requestError).message
  } finally {
    loading.value = false
  }
}

function applyFilters(): void {
  dateError.value = null
  if (query.from_date && query.to_date && query.from_date > query.to_date) {
    dateError.value = 'From date must be on or before the to date.'
    return
  }
  query.page = 1
}

function clearFilters(): void {
  query.from_date = ''
  query.to_date = ''
  query.page = 1
  dateError.value = null
}

function changePage(page: number): void {
  query.page = page
}

function quantityLabel(row: StockMovementReportRow): string {
  return row.type === 'adjustment' && row.quantity_total > 0
    ? `+${row.quantity_total.toLocaleString()}`
    : row.quantity_total.toLocaleString()
}

function getTableRows() { return rows.value }
const { sortedRows, sortColumn, ascending, toggleSort, exportCsv, busy: tableBusy, error: tableError, printRows, printColumns, preparePrint } =
  useTableTools<ReturnType<typeof getTableRows>[number]>(getTableRows, [
  { label: 'Product', value: (r) => r.product.name },
  { label: 'Category', value: (r) => r.product.category?.name },
  { label: 'Movement type', value: (r) => r.type },
  { label: 'Quantity total', value: (r) => r.quantity_total },
  { label: 'SKU', value: (r) => r.product.sku }
  ], undefined, {
    loadAll: () => {
      const params = { ...query }
      return collectPages((page, per_page) => reportService.getStockMovements({ ...params, page, per_page }))
    },
    page: () => query.page,
    pageSize: () => query.per_page,
    filterKey: () => filterKey(query),
  })
function changePageSize(size: number): void {
  query.per_page = size
  query.page = 1
}

useQueryFilters(query, () => void loadReport(), [])
</script>

<template>
  <section class="page-stack">
    <PageHeader
      kicker="INVENTORY REPORTS"
      title="Stock movement report"
      subtitle="Summarize stock-in, stock-out, and signed adjustment quantities by product."
    />


    <div class="filter-panel">
      <form class="filter-grid" @submit.prevent="applyFilters">
        <label class="filter-field">
          <span class="filter-field__label">From date</span>
          <input v-model="query.from_date" type="date" class="ui-input tabular-nums" />
        </label>

        <label class="filter-field">
          <span class="filter-field__label">To date</span>
          <input v-model="query.to_date" type="date" class="ui-input tabular-nums" />
        </label>

        <div class="filter-actions">
          <button class="btn btn--soft" type="submit" :disabled="loading">Apply date range</button>
          <button class="btn btn--ghost" type="button" @click="clearFilters">Clear</button>
        </div>
      </form>

      <p v-if="dateError" class="filter-note" role="alert">{{ dateError }}</p>
      <p class="range-note">
        With no dates, the report uses the last 30 calendar days. From only ends today; To only
        starts 29 days earlier.
      </p>
    </div>

    <StateBanner
      v-if="error"
      tone="error"
      title="Movement report could not be loaded"
      :message="error"
      action-label="Try again"
      @action="loadReport"
    />

    <section class="surface-card">
      <div class="table-header">
        <div>
          <h2 class="table-header__title">Movement totals</h2>
          <p v-if="dateRange" class="table-header__meta tabular-nums">
            {{ formatDate(dateRange.from_date) }} – {{ formatDate(dateRange.to_date) }} ·
            {{ (pagination?.total ?? 0).toLocaleString() }} grouped rows
          </p>
          <p v-else class="table-header__meta">{{ loading ? 'Loading report…' : '' }}</p>
        </div>
        <span class="table-tag">Inclusive dates</span>
      </div>

      <TableTools :count="sortedRows.length" :busy="tableBusy" :error="tableError" printable @print="preparePrint" @export="exportCsv('StockMovementsReportView', $event)" />

      <ResponsiveTable>
        <table class="data-table">
          <thead>
            <tr>
              <SortHeader label="Product" :index="0" :active="sortColumn" :ascending="ascending" @sort="toggleSort" />
              <SortHeader label="Category" :index="1" :active="sortColumn" :ascending="ascending" @sort="toggleSort" />
              <SortHeader label="Movement type" :index="2" :active="sortColumn" :ascending="ascending" @sort="toggleSort" />
              <SortHeader label="Quantity total" :index="3" :active="sortColumn" :ascending="ascending" :numeric="true" @sort="toggleSort" />
            </tr>
          </thead>
          <tbody v-if="loading && rows.length === 0">
            <tr v-for="row in 5" :key="row">
              <td v-for="col in 4" :key="col">
                <span class="skeleton-line" style="width: 72%"></span>
              </td>
            </tr>
          </tbody>
          <tbody v-else-if="!error && rows.length === 0">
            <tr>
              <td colspan="4">
                <EmptyState
                  icon="movements"
                  title="No movement totals in this date range"
                  description="Choose another date range or wait for stock movements to be recorded."
                />
              </td>
            </tr>
          </tbody>
          <tbody v-else>
            <tr v-for="(row, index) in sortedRows" :key="`${row.product.id}-${row.type}-${index}`">
              <td>
                <RouterLink v-if="canViewProducts" :to="`/products/${row.product.id}`" class="cell-link">
                  <strong class="cell-primary">{{ row.product.name }}</strong>
                  <span class="cell-secondary code-mono">{{ row.product.sku }}</span>
                </RouterLink>
                <div v-else class="cell-stack">
                  <strong class="cell-primary">{{ row.product.name }}</strong>
                  <span class="cell-secondary code-mono">{{ row.product.sku }}</span>
                </div>
              </td>
              <td>{{ row.product.category?.name ?? 'Unassigned' }}</td>
              <td>
                <StatusBadge
                  :label="movementConfig[row.type].label"
                  :tone="movementConfig[row.type].tone"
                />
              </td>
              <td class="num-col">
                <strong class="quantity-value" :class="`quantity-value--${row.type}`">
                  {{ quantityLabel(row) }}
                </strong>
                <span class="unit-note">
                  {{ row.type === 'adjustment' ? 'Signed units' : 'Units' }}
                </span>
              </td>
            </tr>
          </tbody>
        </table>
      </ResponsiveTable>

      <ReportPagination :pagination="pagination" :loading="loading" @page="changePage"
        @size="changePageSize" />
    </section>
    <ReportPrint v-if="printRows" title="Stock movement report" :columns="printColumns" :rows="printRows" :filters="query" />
  </section>
</template>

<style scoped>

.range-note {
  margin: 10px 2px 0;
  color: var(--color-muted);
  font-size: var(--text-caption);
  line-height: 1.45;
}

.quantity-value {
  font-size: var(--text-body);
  font-weight: 700;
}

.quantity-value--in {
  color: var(--status-success-text);
}

.quantity-value--out {
  color: var(--status-info-text);
}

.quantity-value--adjustment {
  color: var(--status-neutral-text);
}

.unit-note {
  padding-left: 6px;
  color: var(--color-muted);
  font-size: var(--text-caption);
}
</style>
