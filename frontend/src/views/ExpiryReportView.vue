<script setup lang="ts">
import ResponsiveTable from '@/components/ui/ResponsiveTable.vue'
import { useTableTools, collectPages, filterKey } from '@/composables/useTableTools'
import SortHeader from '@/components/ui/SortHeader.vue'
import TableTools from '@/components/ui/TableTools.vue'
import ReportPrint from '@/components/reports/ReportPrint.vue'
import { computed, onMounted, reactive, ref } from 'vue'
import { useQueryFilters } from '@/composables/useQueryFilters'
import { RouterLink } from 'vue-router'
import ReportPagination from '@/components/reports/ReportPagination.vue'
import EmptyState from '@/components/ui/EmptyState.vue'
import PageHeader from '@/components/ui/PageHeader.vue'
import StateBanner from '@/components/ui/StateBanner.vue'
import StatusBadge, { type StatusTone } from '@/components/ui/StatusBadge.vue'
import { getApiErrorDetails } from '@/services/apiClient'
import SearchSelect from '@/components/ui/SearchSelect.vue'
import { loadProductOptions, resolveProductOption } from '@/composables/useInventoryOptions'
import { reportService } from '@/services/reportService'
import { useAuthStore } from '@/stores/auth'
import type { PaginationMeta } from '@/types/api'
import type { ExpiryReportRow } from '@/types/reports'
import { formatDate, formatExpiryCountdown } from '@/utils/formatters'

const auth = useAuthStore()
const canViewProducts = computed(() => auth.can('products.view'))

const rows = ref<ExpiryReportRow[]>([])
const pagination = ref<PaginationMeta | null>(null)
const query = reactive({ within_days: 30, product_id: undefined as number | undefined, status: '', page: 1, per_page: 25 })
const loading = ref(false)
const error = ref<string | null>(null)
const responseWithinDays = ref(30)

const statusConfig: Record<ExpiryReportRow['expiry_status'], { label: string; tone: StatusTone }> = {
  expired: { label: 'Expired', tone: 'danger' },
  expiring: { label: 'Expiring', tone: 'warning' },
  not_expired: { label: 'Not expired', tone: 'success' },
}

onMounted(() => {
  void loadReport()
})

async function loadReport(): Promise<void> {
  loading.value = true
  error.value = null
  try {
    const result = await reportService.getExpiry({
      status: query.status ? (query.status as 'expired' | 'expiring' | 'not_expired') : undefined,
      within_days: query.within_days,
      product_id: query.product_id,
      per_page: query.per_page,
      page: query.page,
    })
    rows.value = result.data
    pagination.value = result.meta
    responseWithinDays.value = result.within_days
  } catch (requestError: unknown) {
    error.value = getApiErrorDetails(requestError).message
  } finally {
    loading.value = false
  }
}

function applyFilters(): void {
  query.page = 1
}

function clearFilters(): void {
  query.status = ''
  query.within_days = 30
  query.product_id = undefined
  query.page = 1
}

function changePage(nextPage: number): void {
  query.page = nextPage
}

function getTableRows() { return rows.value }
const { sortedRows, sortColumn, ascending, toggleSort, exportCsv, busy: tableBusy, error: tableError, printRows, printColumns, preparePrint } =
  useTableTools<ReturnType<typeof getTableRows>[number]>(getTableRows, [
  { label: 'Batch number', value: (r) => r.batch_number },
  { label: 'Product', value: (r) => r.product.name },
  { label: 'Supplier', value: (r) => r.supplier?.name },
  { label: 'Expiry date', value: (r) => r.expiry_date },
  { label: 'Time to expiry', value: (r) => r.days_until_expiry },
  { label: 'Remaining', value: (r) => r.remaining_quantity },
  { label: 'Status', value: (r) => r.expiry_status },
  { label: 'SKU', value: (r) => r.product.sku }
  ], undefined, {
    loadAll: () => {
      const params = { ...query }
      return collectPages((page, per_page) => reportService.getExpiry({ ...params, status: (params.status || undefined) as 'expired' | 'expiring' | 'not_expired' | undefined, page, per_page }))
    },
    page: () => query.page,
    pageSize: () => query.per_page,
    filterKey: () => filterKey(query),
  })
function changePageSize(size: number): void {
  query.per_page = size
  query.page = 1
}
useQueryFilters(query, () => void loadReport(), ['product_id'])
</script>

<template>
  <section class="page-stack">
    <PageHeader
      kicker="INVENTORY REPORTS"
      title="Expiry report"
      subtitle="Review expiry dates and remaining quantities for every batch with stock."
    />


    <StateBanner
      tone="info"
      message="Depleted batches are excluded. “Not expired” includes batches outside the selected expiring window."
    />

    <div class="filter-panel">
      <form class="filter-grid" @submit.prevent="applyFilters">
        <label class="filter-field">
          <span class="filter-field__label">Expiry status</span>
          <select v-model="query.status" class="ui-select">
            <option value="">All statuses</option>
            <option value="expired">Expired</option>
            <option value="expiring">Expiring</option>
            <option value="not_expired">Not expired</option>
          </select>
        </label>

        <label class="filter-field">
          <span class="filter-field__label">Expiring window</span>
          <select v-model.number="query.within_days" class="ui-select">
            <option :value="30">Within 30 days</option>
            <option :value="60">Within 60 days</option>
            <option :value="90">Within 90 days</option>
          </select>
        </label>

        <div v-if="canViewProducts" class="filter-field filter-field--search">
          <span class="filter-field__label">Product</span>
          <SearchSelect v-model="query.product_id" :load="loadProductOptions" :resolve="resolveProductOption" placeholder="All products" aria-label="Product" />
        </div>

        <div class="filter-actions">
          <button class="btn btn--soft" type="submit" :disabled="loading">Apply</button>
          <button class="btn btn--ghost" type="button" @click="clearFilters">Clear</button>
        </div>
      </form>

    </div>

    <StateBanner
      v-if="error"
      tone="error"
      title="Expiry report could not be loaded"
      :message="error"
      action-label="Try again"
      @action="loadReport"
    />

    <section class="surface-card">
      <div class="table-header">
        <div>
          <h2 class="table-header__title">Batch expiry status</h2>
          <p class="table-header__meta tabular-nums">
            {{
              loading && !pagination
                ? 'Loading report…'
                : pagination
                  ? `${pagination.total.toLocaleString()} batches · expiring window ${responseWithinDays} days`
                  : ''
            }}
          </p>
        </div>
        <span class="table-tag">Positive stock only</span>
      </div>

      <TableTools :count="sortedRows.length" :busy="tableBusy" :error="tableError" printable @print="preparePrint" @export="exportCsv('ExpiryReportView', $event)" />

      <ResponsiveTable>
        <table class="data-table">
          <thead>
            <tr>
              <SortHeader label="Batch number" :index="0" :active="sortColumn" :ascending="ascending" @sort="toggleSort" />
              <SortHeader label="Product" :index="1" :active="sortColumn" :ascending="ascending" @sort="toggleSort" />
              <SortHeader label="Supplier" :index="2" :active="sortColumn" :ascending="ascending" @sort="toggleSort" />
              <SortHeader label="Expiry date" :index="3" :active="sortColumn" :ascending="ascending" @sort="toggleSort" />
              <SortHeader label="Time to expiry" :index="4" :active="sortColumn" :ascending="ascending" @sort="toggleSort" />
              <SortHeader label="Remaining" :index="5" :active="sortColumn" :ascending="ascending" :numeric="true" @sort="toggleSort" />
              <SortHeader label="Status" :index="6" :active="sortColumn" :ascending="ascending" @sort="toggleSort" />
            </tr>
          </thead>
          <tbody v-if="loading && rows.length === 0">
            <tr v-for="row in 5" :key="row">
              <td v-for="col in 7" :key="col">
                <span class="skeleton-line" style="width: 72%"></span>
              </td>
            </tr>
          </tbody>
          <tbody v-else-if="!error && rows.length === 0">
            <tr>
              <td colspan="7">
                <EmptyState
                  icon="batches"
                  title="No batches match this report"
                  description="Change the expiry status or product filter to see other batches."
                  action-label="Clear filters"
                  @action="clearFilters"
                />
              </td>
            </tr>
          </tbody>
          <tbody v-else>
            <tr v-for="batch in sortedRows" :key="batch.id">
              <td>
                <strong class="code-mono batch-number">{{ batch.batch_number }}</strong>
              </td>
              <td>
                <RouterLink v-if="canViewProducts" :to="`/products/${batch.product.id}`" class="cell-link product-cell">
                  <strong class="cell-primary">{{ batch.product.name }}</strong>
                  <span class="cell-secondary">
                    {{ batch.product.generic_name || 'Generic name not set' }} ·
                    <span class="code-mono">{{ batch.product.sku }}</span>
                  </span>
                </RouterLink>
                <div v-else class="cell-stack product-cell">
                  <strong class="cell-primary">{{ batch.product.name }}</strong>
                  <span class="cell-secondary">
                    {{ batch.product.generic_name || 'Generic name not set' }} ·
                    <span class="code-mono">{{ batch.product.sku }}</span>
                  </span>
                </div>
              </td>
              <td>{{ batch.supplier?.name ?? 'Not recorded' }}</td>
              <td class="tabular-nums">{{ formatDate(batch.expiry_date) }}</td>
              <td>
                <span class="days-label" :class="`days-label--${batch.expiry_status}`">
                  {{ formatExpiryCountdown(batch.days_until_expiry, batch.expiry_status === 'expired') }}
                </span>
              </td>
              <td class="num-col">
                <strong class="cell-primary">{{ batch.remaining_quantity.toLocaleString() }}</strong>
              </td>
              <td>
                <StatusBadge
                  :label="statusConfig[batch.expiry_status].label"
                  :tone="statusConfig[batch.expiry_status].tone"
                />
              </td>
            </tr>
          </tbody>
        </table>
      </ResponsiveTable>

      <ReportPagination :pagination="pagination" :loading="loading" @page="changePage"
        @size="changePageSize" />
    </section>
    <ReportPrint v-if="printRows" title="Expiry report" :columns="printColumns" :rows="printRows" :filters="query" />
  </section>
</template>

<style scoped>


.batch-number {
  color: var(--color-ink);
  font-weight: 600;
}

.product-cell {
  max-width: 240px;
}

.product-cell .cell-primary,
.product-cell .cell-secondary {
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.days-label {
  font-size: var(--text-ui);
  font-weight: 600;
  white-space: nowrap;
}

.days-label--expired {
  color: var(--status-danger-text);
}

.days-label--expiring {
  color: var(--status-warning-text);
}

.days-label--not_expired {
  color: var(--status-success-text);
}
</style>
