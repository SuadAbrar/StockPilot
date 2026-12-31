<script setup lang="ts">
import ResponsiveTable from '@/components/ui/ResponsiveTable.vue'
import { useQueryFilters } from '@/composables/useQueryFilters'
import { useTableTools, collectPages, filterKey } from '@/composables/useTableTools'
import SortHeader from '@/components/ui/SortHeader.vue'
import TableTools from '@/components/ui/TableTools.vue'
import ReportPrint from '@/components/reports/ReportPrint.vue'
import { computed, onMounted, reactive, ref } from 'vue'
import { RouterLink } from 'vue-router'
import AppIcon from '@/components/layout/AppIcon.vue'
import ReportPagination from '@/components/reports/ReportPagination.vue'
import EmptyState from '@/components/ui/EmptyState.vue'
import PageHeader from '@/components/ui/PageHeader.vue'
import StateBanner from '@/components/ui/StateBanner.vue'
import StatusBadge, { type StatusTone } from '@/components/ui/StatusBadge.vue'
import { getApiErrorDetails } from '@/services/apiClient'
import { reportService } from '@/services/reportService'
import { useAuthStore } from '@/stores/auth'
import { useCategoryStore } from '@/stores/categories'
import type { PaginationMeta } from '@/types/api'
import type { StockLevelReportRow } from '@/types/reports'

const auth = useAuthStore()
const categoryStore = useCategoryStore()
const canViewCategories = computed(() => auth.can('categories.view'))
const canViewProducts = computed(() => auth.can('products.view'))
const rows = ref<StockLevelReportRow[]>([])
const pagination = ref<PaginationMeta | null>(null)
const loading = ref(false)
const error = ref<string | null>(null)
const query = reactive({
  search: '',
  category_id: undefined as number | undefined,
  status: '',
  active: '',
  per_page: 25,
  page: 1,
})

const statusConfig: Record<
  StockLevelReportRow['stock_status'],
  { label: string; tone: StatusTone }
> = {
  out_of_stock: { label: 'Out of stock', tone: 'danger' },
  low_stock: { label: 'Low stock', tone: 'warning' },
  in_stock: { label: 'In stock', tone: 'success' },
}

onMounted(() => {
  void loadReport()
  if (canViewCategories.value) void categoryStore.fetchCategories()
})

async function loadReport(): Promise<void> {
  loading.value = true
  error.value = null
  try {
    const result = await reportService.getStockLevels({
      search: query.search || undefined,
      category_id: query.category_id,
      status: query.status ? (query.status as 'out_of_stock' | 'low_stock' | 'in_stock') : undefined,
      active: query.active ? (query.active as 'true' | 'false') : undefined,
      per_page: query.per_page,
      page: query.page,
    })
    rows.value = result.data
    pagination.value = result.meta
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
  query.search = ''
  query.category_id = undefined
  query.status = ''
  query.active = ''
  query.page = 1
}

function changePage(page: number): void {
  query.page = page
}

function getTableRows() { return rows.value }
const {
  sortedRows, sortColumn, ascending, toggleSort, busy: tableBusy, error: tableError, printRows, printColumns, preparePrint, exportCsv,
} = useTableTools<NonNullable<ReturnType<typeof getTableRows>[number]>>(
  getTableRows, [
  { label: 'Product', value: (r) => r.name },
  { label: 'Category', value: (r) => r.category?.name },
  { label: 'Physical', value: (r) => r.physical_stock },
  { label: 'Available', value: (r) => r.available_stock },
  { label: 'Expired', value: (r) => r.expired_stock },
  { label: 'Reorder at', value: (r) => r.reorder_level },
  { label: 'Stock status', value: (r) => r.stock_status },
  { label: 'SKU', value: (r) => r.sku }
  ], undefined,
  {
    loadAll: () => {
      const params = { ...query }
      return collectPages((page, per_page) => reportService.getStockLevels({ ...params, status: (params.status || undefined) as 'out_of_stock' | 'low_stock' | 'in_stock' | undefined, active: (params.active || undefined) as 'true' | 'false' | undefined, page, per_page }))
    },
    page: () => query.page,
    pageSize: () => query.per_page,
    filterKey: () => filterKey(query),
  }
)
function changePageSize(size: number): void {
  query.per_page = size
  query.page = 1
}

useQueryFilters(query, () => void loadReport(), ['category_id'])
</script>

<template>
  <section class="page-stack">
    <PageHeader
      kicker="INVENTORY REPORTS"
      title="Stock levels"
      subtitle="Compare physical, available, and expired quantities against reorder levels."
    />


    <div class="filter-panel">
      <form class="filter-grid" @submit.prevent="applyFilters">
        <label class="filter-field filter-field--search">
          <span class="filter-field__label">Search products</span>
          <div class="input-wrap">
            <span class="input-wrap__icon"><AppIcon name="search" :size="16" /></span>
            <input
              v-model.trim="query.search"
              type="search"
              class="ui-input ui-input--with-icon"
              placeholder="Search product name, generic name or SKU"
            />
          </div>
        </label>

        <label v-if="canViewCategories" class="filter-field">
          <span class="filter-field__label">Category</span>
          <select v-model.number="query.category_id" class="ui-select">
            <option :value="undefined">All categories</option>
            <option v-for="category in categoryStore.categories" :key="category.id" :value="category.id">
              {{ category.name }}
            </option>
          </select>
        </label>

        <label class="filter-field">
          <span class="filter-field__label">Stock status</span>
          <select v-model="query.status" class="ui-select">
            <option value="">All statuses</option>
            <option value="out_of_stock">Out of stock</option>
            <option value="low_stock">Low stock</option>
            <option value="in_stock">In stock</option>
          </select>
        </label>

        <label class="filter-field">
          <span class="filter-field__label">Product status</span>
          <select v-model="query.active" class="ui-select">
            <option value="">All products</option>
            <option value="true">Active</option>
            <option value="false">Inactive</option>
          </select>
        </label>

        <div class="filter-actions">
          <button class="btn btn--soft" type="submit" :disabled="loading">Apply</button>
          <button class="btn btn--ghost" type="button" @click="clearFilters">Clear</button>
        </div>
      </form>

      <p v-if="categoryStore.error" class="filter-note" role="status">
        Category options unavailable: {{ categoryStore.error }}
      </p>
    </div>

    <StateBanner
      v-if="error"
      tone="error"
      title="Stock report could not be loaded"
      :message="error"
      action-label="Try again"
      @action="loadReport"
    />

    <section class="surface-card">
      <div class="table-header">
        <div>
          <h2 class="table-header__title">Product stock levels</h2>
          <p class="table-header__meta tabular-nums">
            {{
              loading && !pagination
                ? 'Loading report…'
                : pagination
                  ? `${pagination.total.toLocaleString()} products`
                  : ''
            }}
          </p>
        </div>
        <span class="table-tag">Quantity snapshot</span>
      </div>

      <TableTools :count="sortedRows.length" :busy="tableBusy" :error="tableError" :printable="true" @print="preparePrint" @export="exportCsv('StockLevelsReport', $event)" />

      <ResponsiveTable>
        <table class="data-table">
          <thead>
            <tr>
              <SortHeader label="Product" :index="0" :active="sortColumn" :ascending="ascending" @sort="toggleSort" />
              <SortHeader label="Category" :index="1" :active="sortColumn" :ascending="ascending" @sort="toggleSort" />
              <SortHeader label="Physical" :index="2" :active="sortColumn" :ascending="ascending" :numeric="true" @sort="toggleSort" />
              <SortHeader label="Available" :index="3" :active="sortColumn" :ascending="ascending" :numeric="true" @sort="toggleSort" />
              <SortHeader label="Expired" :index="4" :active="sortColumn" :ascending="ascending" :numeric="true" @sort="toggleSort" />
              <SortHeader label="Reorder at" :index="5" :active="sortColumn" :ascending="ascending" :numeric="true" @sort="toggleSort" />
              <SortHeader label="Stock status" :index="6" :active="sortColumn" :ascending="ascending" @sort="toggleSort" />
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
                  icon="reports"
                  title="No products match this report"
                  description="Try changing the category, status, or search filters."
                  action-label="Clear filters"
                  @action="clearFilters"
                />
              </td>
            </tr>
          </tbody>
          <tbody v-else>
            <tr v-for="product in sortedRows" :key="product.id">
              <td>
                <RouterLink v-if="canViewProducts" :to="`/products/${product.id}`" class="cell-link product-cell">
                  <strong class="cell-primary">{{ product.name }}</strong>
                  <span class="cell-secondary">
                    {{ product.generic_name || 'Generic name not set' }} ·
                    <span class="code-mono">{{ product.sku }}</span>
                  </span>
                </RouterLink>
                <div v-else class="cell-stack product-cell">
                  <strong class="cell-primary">{{ product.name }}</strong>
                  <span class="cell-secondary">
                    {{ product.generic_name || 'Generic name not set' }} ·
                    <span class="code-mono">{{ product.sku }}</span>
                  </span>
                </div>
              </td>
              <td>{{ product.category?.name ?? 'Unassigned' }}</td>
              <td class="num-col">{{ product.physical_stock.toLocaleString() }}</td>
              <td class="num-col">
                <strong class="available-value">{{ product.available_stock.toLocaleString() }}</strong>
              </td>
              <td class="num-col">
                <strong :class="product.expired_stock > 0 ? 'expired-value' : 'zero-value'">
                  {{ product.expired_stock.toLocaleString() }}
                </strong>
              </td>
              <td class="num-col">{{ product.reorder_level.toLocaleString() }}</td>
              <td>
                <StatusBadge
                  :label="statusConfig[product.stock_status].label"
                  :tone="statusConfig[product.stock_status].tone"
                />
              </td>
            </tr>
          </tbody>
        </table>
      </ResponsiveTable>

      <ReportPagination :pagination="pagination" :loading="loading" @page="changePage"
        @size="changePageSize" />
    </section>
    <ReportPrint v-if="printRows" title="Stock levels" :columns="printColumns" :rows="printRows" :filters="query" />
  </section>
</template>

<style scoped>

.product-cell {
  max-width: 260px;
}

.product-cell .cell-primary,
.product-cell .cell-secondary {
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.available-value {
  color: var(--status-success-text);
}

.expired-value {
  color: var(--status-danger-text);
}

.zero-value {
  color: var(--color-muted);
  font-weight: 500;
}
</style>
