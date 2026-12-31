<script setup lang="ts">
import ResponsiveTable from '@/components/ui/ResponsiveTable.vue'
import { productService } from '@/services/productService'
import { useQueryFilters } from '@/composables/useQueryFilters'
import { useTableTools, collectPages, filterKey } from '@/composables/useTableTools'
import SortHeader from '@/components/ui/SortHeader.vue'
import TableTools from '@/components/ui/TableTools.vue'
import { computed, onMounted } from 'vue'
import { RouterLink } from 'vue-router'
import ProductStockStatus from '@/components/catalog/ProductStockStatus.vue'
import AppIcon from '@/components/layout/AppIcon.vue'
import AppPagination from '@/components/ui/AppPagination.vue'
import EmptyState from '@/components/ui/EmptyState.vue'
import PageHeader from '@/components/ui/PageHeader.vue'
import StateBanner from '@/components/ui/StateBanner.vue'
import StatusBadge from '@/components/ui/StatusBadge.vue'
import { useAuthStore } from '@/stores/auth'
import { useCategoryStore } from '@/stores/categories'
import { useProductStore } from '@/stores/products'
import { formatCurrency, pluralUnit } from '@/utils/formatters'

const auth = useAuthStore()
const productsStore = useProductStore()
const categoryStore = useCategoryStore()
const canCreateProduct = computed(() => auth.can('products.create'))
const canViewCategories = computed(() => auth.can('categories.view'))

onMounted(() => {
  if (canViewCategories.value) void categoryStore.fetchCategories()
  void productsStore.fetchProducts()
})

function applyFilters(): void {
  productsStore.query.page = 1
}

function clearFilters(): void {
  productsStore.query.search = ''
  productsStore.query.category_id = undefined
  productsStore.query.is_active = undefined
  productsStore.query.page = 1
}

function changePage(page: number): void {
  productsStore.query.page = page
}

function getTableRows() { return productsStore.products }
const {
  sortedRows, sortColumn, ascending, toggleSort, busy: tableBusy, error: tableError, selected, allSelected, toggleRow, toggleAll, exportCsv,
} = useTableTools<NonNullable<ReturnType<typeof getTableRows>[number]>>(
  getTableRows, [
  { label: 'Product', value: (r) => r.name },
  { label: 'Category', value: (r) => r.category?.name },
  { label: 'Selling price', value: (r) => Number(r.selling_price) },
  { label: 'Available stock', value: (r) => r.available_stock },
  { label: 'Stock status', value: (r) => r.available_stock === 0 ? 'Out of stock' : r.available_stock <= r.reorder_level ? 'Low stock' : 'In stock' },
  { label: 'Record', value: (r) => r.is_active }
  ], (r) => r.id,
  {
    loadAll: () => {
      const params = { ...productsStore.query }
      return collectPages((page, per_page) => productService.getProducts({ ...params, page, per_page }))
    },
    page: () => productsStore.query.page,
    pageSize: () => productsStore.query.per_page,
    filterKey: () => filterKey(productsStore.query),
  }
)
function changePageSize(size: number): void {
  productsStore.query.per_page = size
  productsStore.query.page = 1
}

Object.assign(productsStore.query, { search: '', category_id: undefined, is_active: undefined, per_page: 25, page: 1 })
useQueryFilters(productsStore.query, () => void productsStore.fetchProducts(), ['category_id', 'is_active'])
</script>

<template>
  <section class="page-stack">
    <PageHeader
      kicker="MEDICINE CATALOG"
      title="Products"
      subtitle="Manage medicines, prices, and stock health across the pharmacy."
    >
      <template #actions>
        <RouterLink v-if="canCreateProduct" to="/products/new" class="btn btn--primary">
          <AppIcon name="plus" :size="16" />
          <span>Add product</span>
        </RouterLink>
      </template>
    </PageHeader>

    <div class="filter-panel">
      <form class="filter-grid" @submit.prevent="applyFilters">
        <label class="filter-field filter-field--search">
          <span class="filter-field__label">Search catalog</span>
          <div class="input-wrap">
            <span class="input-wrap__icon"><AppIcon name="search" :size="16" /></span>
            <input
              v-model.trim="productsStore.query.search"
              type="search"
              class="ui-input ui-input--with-icon"
              placeholder="Search name, generic name or SKU"
            />
          </div>
        </label>

        <label v-if="canViewCategories" class="filter-field">
          <span class="filter-field__label">Category</span>
          <select v-model.number="productsStore.query.category_id" class="ui-select">
            <option :value="undefined">All categories</option>
            <option v-for="category in categoryStore.categories" :key="category.id" :value="category.id">
              {{ category.name }}
            </option>
          </select>
        </label>

        <label class="filter-field">
          <span class="filter-field__label">Record status</span>
          <select v-model="productsStore.query.is_active" class="ui-select">
            <option :value="undefined">All products</option>
            <option :value="true">Active</option>
            <option :value="false">Inactive</option>
          </select>
        </label>

        <div class="filter-actions">
          <button class="btn btn--soft" type="submit" :disabled="productsStore.loading">
            Apply filters
          </button>
          <button class="btn btn--ghost" type="button" @click="clearFilters">Clear</button>
        </div>
      </form>

      <p v-if="categoryStore.error" class="filter-note" role="status">
        Category filters are unavailable: {{ categoryStore.error }}
      </p>
    </div>

    <StateBanner
      v-if="productsStore.error"
      tone="error"
      title="Products could not be loaded"
      :message="productsStore.error"
      action-label="Try again"
      @action="productsStore.fetchProducts()"
    />

    <section class="surface-card">
      <div class="table-header">
        <div>
          <h2 class="table-header__title">Product list</h2>
          <p class="table-header__meta tabular-nums">
            {{
              productsStore.loading && !productsStore.pagination
                ? 'Loading products…'
                : productsStore.pagination
                  ? `${productsStore.pagination.total.toLocaleString()} products in catalog`
                  : ''
            }}
          </p>
        </div>
        <span class="table-tag">Catalog</span>
      </div>

      <TableTools :count="sortedRows.length" :busy="tableBusy" :error="tableError" :selected-count="selected.length" @export="exportCsv('ProductList', $event)" />

      <ResponsiveTable>
        <table class="data-table">
          <thead>
            <tr>
              <th><input type="checkbox" aria-label="Select all on this page" :checked="allSelected" @change="toggleAll" /></th>
              <SortHeader label="Product" :index="0" :active="sortColumn" :ascending="ascending" @sort="toggleSort" />
              <SortHeader label="Category" :index="1" :active="sortColumn" :ascending="ascending" @sort="toggleSort" />
              <SortHeader label="Selling price" :index="2" :active="sortColumn" :ascending="ascending" :numeric="true" @sort="toggleSort" />
              <SortHeader label="Available stock" :index="3" :active="sortColumn" :ascending="ascending" :numeric="true" @sort="toggleSort" />
              <SortHeader label="Stock status" :index="4" :active="sortColumn" :ascending="ascending" @sort="toggleSort" />
              <SortHeader label="Record" :index="5" :active="sortColumn" :ascending="ascending" @sort="toggleSort" />
              <th></th>
            </tr>
          </thead>
          <tbody v-if="productsStore.loading && productsStore.products.length === 0">
            <tr v-for="row in 5" :key="row" class="loading-row">
              <td>
                <div class="cell-stack">
                  <span class="skeleton-line" style="width: 68%"></span>
                  <span class="skeleton-line" style="width: 46%"></span>
                </div>
              </td>
              <td><span class="skeleton-line" style="width: 70%"></span></td>
              <td><span class="skeleton-line" style="width: 60%; margin-left: auto"></span></td>
              <td><span class="skeleton-line" style="width: 55%; margin-left: auto"></span></td>
              <td><span class="skeleton-line" style="width: 70%"></span></td>
              <td><span class="skeleton-line" style="width: 60%"></span></td>
              <td></td>
            </tr>
          </tbody>
          <tbody v-else-if="!productsStore.error && productsStore.products.length === 0">
            <tr>
              <td colspan="7">
                <EmptyState
                  icon="products"
                  title="No products match these filters"
                  description="Try a different search or clear the filters to see the full catalog."
                  action-label="Clear filters"
                  @action="clearFilters"
                />
              </td>
            </tr>
          </tbody>
          <tbody v-else>
            <tr v-for="product in sortedRows" :key="product.id">
              <td><input type="checkbox" :aria-label="'Select ' + product.name" :checked="selected.includes(product.id)" @change="toggleRow(product.id)" /></td>
              <td>
                <RouterLink :to="`/products/${product.id}`" class="cell-link product-cell">
                  <strong class="cell-primary">{{ product.name }}</strong>
                  <span class="cell-secondary">
                    {{ product.generic_name || 'Generic name not set' }} ·
                    <span class="code-mono">{{ product.sku }}</span>
                  </span>
                </RouterLink>
              </td>
              <td>
                <span class="category-pill">{{ product.category?.name ?? 'Unassigned' }}</span>
              </td>
              <td class="num-col price-cell">{{ formatCurrency(product.selling_price) }}</td>
              <td class="num-col">
                <strong class="stock-count">{{ product.available_stock.toLocaleString() }}</strong>
                <span class="stock-unit">{{ pluralUnit(product.unit) }}</span>
              </td>
              <td>
                <ProductStockStatus
                  :available-stock="product.available_stock"
                  :reorder-level="product.reorder_level"
                />
              </td>
              <td>
                <StatusBadge
                  :label="product.is_active ? 'Active' : 'Inactive'"
                  :tone="product.is_active ? 'success' : 'neutral'"
                />
              </td>
              <td>
                <RouterLink
                  :to="`/products/${product.id}`"
                  class="row-action"
                  :aria-label="`View ${product.name}`"
                >
                  <span>View</span>
                  <AppIcon name="arrow-right" :size="14" />
                </RouterLink>
              </td>
            </tr>
          </tbody>
        </table>
      </ResponsiveTable>

      <AppPagination
        :pagination="productsStore.pagination"
        :loading="productsStore.loading"
        item-label="products"
        @page="changePage"
        @size="changePageSize"
      />
    </section>
  </section>
</template>

<style scoped>

.product-cell {
  max-width: 280px;
}

.product-cell .cell-primary,
.product-cell .cell-secondary {
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.category-pill {
  display: inline-block;
  padding: 4px 10px;
  border-radius: var(--radius-sm);
  color: var(--color-ink-secondary);
  background: var(--color-surface-subtle);
  border: 1px solid var(--color-line-subtle);
  font-size: var(--text-caption);
  font-weight: 500;
  white-space: nowrap;
}

.price-cell {
  color: var(--color-ink);
  font-weight: 600;
  white-space: nowrap;
}

.stock-count {
  color: var(--color-ink);
  font-size: var(--text-body);
  font-weight: 700;
}

.stock-unit {
  padding-left: 5px;
  color: var(--color-muted);
  font-size: var(--text-caption);
}
</style>
