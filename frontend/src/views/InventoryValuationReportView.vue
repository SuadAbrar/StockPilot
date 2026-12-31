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
import { getApiErrorDetails } from '@/services/apiClient'
import { reportService } from '@/services/reportService'
import { useAuthStore } from '@/stores/auth'
import { useCategoryStore } from '@/stores/categories'
import type { PaginationMeta } from '@/types/api'
import type { InventoryValuationReportRow } from '@/types/reports'
import { formatCurrency } from '@/utils/formatters'

const auth = useAuthStore()
const categoryStore = useCategoryStore()
const canViewCategories = computed(() => auth.can('categories.view'))
const canViewProducts = computed(() => auth.can('products.view'))
const rows = ref<InventoryValuationReportRow[]>([])
const pagination = ref<PaginationMeta | null>(null)
const loading = ref(false)
const error = ref<string | null>(null)
const query = reactive({
  search: '',
  category_id: undefined as number | undefined,
  active: '',
  per_page: 25,
  page: 1,
})

onMounted(() => {
  void loadReport()
  if (canViewCategories.value) void categoryStore.fetchCategories()
})

async function loadReport(): Promise<void> {
  loading.value = true
  error.value = null
  try {
    const result = await reportService.getInventoryValuation({
      search: query.search || undefined,
      category_id: query.category_id,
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
  { label: 'Physical value (ETB)', value: (r) => Number(r.physical_valuation) },
  { label: 'Available value (ETB)', value: (r) => Number(r.available_valuation) },
  { label: 'Expired value (ETB)', value: (r) => Number(r.expired_valuation) },
  { label: 'SKU', value: (r) => r.sku },
  { label: 'Physical units', value: (r) => r.physical_stock },
  { label: 'Available units', value: (r) => r.available_stock },
  { label: 'Expired units', value: (r) => r.expired_stock }
  ], undefined,
  {
    loadAll: () => {
      const params = { ...query }
      return collectPages((page, per_page) => reportService.getInventoryValuation({ ...params, active: (params.active || undefined) as 'true' | 'false' | undefined, page, per_page }))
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
      title="Inventory valuation"
      subtitle="Value physical, available, and expired inventory using batch acquisition costs."
    />


    <StateBanner
      tone="info"
      message="Valuation is quantity on hand multiplied by batch unit cost. Selling prices are not used."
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
      title="Valuation report could not be loaded"
      :message="error"
      action-label="Try again"
      @action="loadReport"
    />

    <section class="surface-card">
      <div class="table-header">
        <div>
          <h2 class="table-header__title">Acquisition cost by product</h2>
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
        <span class="table-tag">Batch cost · ETB</span>
      </div>

      <TableTools :count="sortedRows.length" :busy="tableBusy" :error="tableError" :printable="true" @print="preparePrint" @export="exportCsv('InventoryValuationReport', $event)" />

      <ResponsiveTable>
        <table class="data-table">
          <thead>
            <tr>
              <SortHeader label="Product" :index="0" :active="sortColumn" :ascending="ascending" @sort="toggleSort" />
              <SortHeader label="Physical value" :index="1" :active="sortColumn" :ascending="ascending" :numeric="true" @sort="toggleSort" />
              <SortHeader label="Available value" :index="2" :active="sortColumn" :ascending="ascending" :numeric="true" @sort="toggleSort" />
              <SortHeader label="Expired value" :index="3" :active="sortColumn" :ascending="ascending" :numeric="true" @sort="toggleSort" />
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
                  icon="reports"
                  title="No products match this report"
                  description="Try changing the category, product status, or search filters."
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
                  <span class="cell-secondary tabular-nums">
                    {{ product.category?.name ?? 'Unassigned' }} ·
                    <span class="code-mono">{{ product.sku }}</span> ·
                    {{ product.physical_stock.toLocaleString() }} physical units
                  </span>
                </RouterLink>
                <div v-else class="cell-stack product-cell">
                  <strong class="cell-primary">{{ product.name }}</strong>
                  <span class="cell-secondary tabular-nums">
                    {{ product.category?.name ?? 'Unassigned' }} ·
                    <span class="code-mono">{{ product.sku }}</span> ·
                    {{ product.physical_stock.toLocaleString() }} physical units
                  </span>
                </div>
              </td>
              <td class="num-col">
                <div class="cell-stack">
                  <strong class="cell-primary">{{ formatCurrency(product.physical_valuation) }}</strong>
                  <span class="cell-secondary">
                    {{ product.physical_stock.toLocaleString() }} units ·
                    {{
                      product.physical_unit_cost
                        ? `${formatCurrency(product.physical_unit_cost)} / unit`
                        : 'No acquisition cost'
                    }}
                  </span>
                </div>
              </td>
              <td class="num-col">
                <div class="cell-stack valuation-cell--available">
                  <strong class="cell-primary">
                    {{ formatCurrency(product.available_valuation) }}
                  </strong>
                  <span class="cell-secondary">
                    {{ product.available_stock.toLocaleString() }} units ·
                    {{
                      product.available_unit_cost
                        ? `${formatCurrency(product.available_unit_cost)} / unit`
                        : 'No acquisition cost'
                    }}
                  </span>
                </div>
              </td>
              <td class="num-col">
                <div
                  class="cell-stack"
                  :class="{ 'valuation-cell--expired': product.expired_stock > 0 }"
                >
                  <strong class="cell-primary">{{ formatCurrency(product.expired_valuation) }}</strong>
                  <span class="cell-secondary">
                    {{ product.expired_stock.toLocaleString() }} units ·
                    {{
                      product.expired_unit_cost
                        ? `${formatCurrency(product.expired_unit_cost)} / unit`
                        : 'No acquisition cost'
                    }}
                  </span>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </ResponsiveTable>

      <ReportPagination :pagination="pagination" :loading="loading" @page="changePage"
        @size="changePageSize" />
    </section>
    <ReportPrint v-if="printRows" title="Inventory valuation" :columns="printColumns" :rows="printRows" :filters="query" />
  </section>
</template>

<style scoped>

.product-cell {
  min-width: 220px;
}

.valuation-cell--available .cell-primary {
  color: var(--status-success-text);
}

.valuation-cell--expired .cell-primary {
  color: var(--status-danger-text);
}
</style>
