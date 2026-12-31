<script setup lang="ts">
import ResponsiveTable from '@/components/ui/ResponsiveTable.vue'
import { supplierService } from '@/services/supplierService'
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
import StatusBadge from '@/components/ui/StatusBadge.vue'
import { useAuthStore } from '@/stores/auth'
import { useSupplierStore } from '@/stores/suppliers'

const auth = useAuthStore()
const supplierStore = useSupplierStore()
const canCreateSupplier = computed(() => auth.can('suppliers.create'))

onMounted(() => void supplierStore.fetchSuppliers())

function applyFilters(): void {
  supplierStore.query.page = 1
}

function clearFilters(): void {
  supplierStore.query.search = ''
  supplierStore.query.is_active = undefined
  supplierStore.query.page = 1
}

function changePage(page: number): void {
  supplierStore.query.page = page
}

function getTableRows() { return supplierStore.suppliers }
const {
  sortedRows, sortColumn, ascending, toggleSort, busy: tableBusy, error: tableError, selected, allSelected, toggleRow, toggleAll, exportCsv,
} = useTableTools<NonNullable<ReturnType<typeof getTableRows>[number]>>(
  getTableRows, [
  { label: 'Supplier', value: (r) => r.name },
  { label: 'Contact person', value: (r) => r.contact_person },
  { label: 'Phone', value: (r) => r.phone },
  { label: 'Email', value: (r) => r.email },
  { label: 'Status', value: (r) => r.is_active }
  ], (r) => r.id,
  {
    loadAll: () => {
      const params = { ...supplierStore.query }
      return collectPages((page, per_page) => supplierService.getSuppliers({ ...params, page, per_page }))
    },
    page: () => supplierStore.query.page,
    pageSize: () => supplierStore.query.per_page,
    filterKey: () => filterKey(supplierStore.query),
  }
)
function changePageSize(size: number): void {
  supplierStore.query.per_page = size
  supplierStore.query.page = 1
}

Object.assign(supplierStore.query, { search: '', is_active: undefined, per_page: 25, page: 1 })
useQueryFilters(supplierStore.query, () => void supplierStore.fetchSuppliers(), ['is_active'])
</script>

<template>
  <section class="page-stack">
    <PageHeader
      kicker="SUPPLIER DIRECTORY"
      title="Suppliers"
      subtitle="Manage supplier contacts and review their delivered inventory."
    >
      <template #actions>
        <RouterLink v-if="canCreateSupplier" to="/suppliers/new" class="btn btn--primary">
          <AppIcon name="plus" :size="16" />
          <span>Add supplier</span>
        </RouterLink>
      </template>
    </PageHeader>

    <div class="filter-panel">
      <form class="filter-grid" @submit.prevent="applyFilters">
        <label class="filter-field filter-field--search">
          <span class="filter-field__label">Search directory</span>
          <div class="input-wrap">
            <span class="input-wrap__icon"><AppIcon name="search" :size="16" /></span>
            <input
              v-model.trim="supplierStore.query.search"
              type="search"
              class="ui-input ui-input--with-icon"
              placeholder="Search name, contact, phone or email"
            />
          </div>
        </label>

        <label class="filter-field">
          <span class="filter-field__label">Directory status</span>
          <select v-model="supplierStore.query.is_active" class="ui-select">
            <option :value="undefined">All suppliers</option>
            <option :value="true">Active</option>
            <option :value="false">Inactive</option>
          </select>
        </label>

        <div class="filter-actions">
          <button class="btn btn--soft" type="submit" :disabled="supplierStore.loading">
            Apply filters
          </button>
          <button class="btn btn--ghost" type="button" @click="clearFilters">Clear</button>
        </div>
      </form>
    </div>

    <StateBanner
      v-if="supplierStore.error"
      tone="error"
      title="Suppliers could not be loaded"
      :message="supplierStore.error"
      action-label="Try again"
      @action="supplierStore.fetchSuppliers()"
    />

    <section class="surface-card">
      <div class="table-header">
        <div>
          <h2 class="table-header__title">Supplier list</h2>
          <p class="table-header__meta tabular-nums">
            {{
              supplierStore.loading && !supplierStore.pagination
                ? 'Loading suppliers…'
                : supplierStore.pagination
                  ? `${supplierStore.pagination.total.toLocaleString()} suppliers in directory`
                  : ''
            }}
          </p>
        </div>
        <span class="table-tag">Directory</span>
      </div>

      <TableTools :count="sortedRows.length" :busy="tableBusy" :error="tableError" :selected-count="selected.length" @export="exportCsv('SupplierList', $event)" />

      <ResponsiveTable>
        <table class="data-table">
          <thead>
            <tr>
              <th><input type="checkbox" aria-label="Select all on this page" :checked="allSelected" @change="toggleAll" /></th>
              <SortHeader label="Supplier" :index="0" :active="sortColumn" :ascending="ascending" @sort="toggleSort" />
              <SortHeader label="Contact person" :index="1" :active="sortColumn" :ascending="ascending" @sort="toggleSort" />
              <SortHeader label="Phone" :index="2" :active="sortColumn" :ascending="ascending" @sort="toggleSort" />
              <SortHeader label="Email" :index="3" :active="sortColumn" :ascending="ascending" @sort="toggleSort" />
              <SortHeader label="Status" :index="4" :active="sortColumn" :ascending="ascending" @sort="toggleSort" />
              <th></th>
            </tr>
          </thead>
          <tbody v-if="supplierStore.loading && supplierStore.suppliers.length === 0">
            <tr v-for="item in 5" :key="item">
              <td v-for="column in 6" :key="column">
                <span class="skeleton-line" style="width: 72%"></span>
              </td>
            </tr>
          </tbody>
          <tbody v-else-if="!supplierStore.error && supplierStore.suppliers.length === 0">
            <tr>
              <td colspan="6">
                <EmptyState
                  icon="suppliers"
                  title="No suppliers match these filters"
                  description="Try another search or clear the filters to see the full directory."
                  action-label="Clear filters"
                  @action="clearFilters"
                />
              </td>
            </tr>
          </tbody>
          <tbody v-else>
            <tr v-for="supplier in sortedRows" :key="supplier.id">
              <td><input type="checkbox" :aria-label="'Select ' + supplier.name" :checked="selected.includes(supplier.id)" @change="toggleRow(supplier.id)" /></td>
              <td>
                <RouterLink :to="`/suppliers/${supplier.id}`" class="cell-link supplier-cell">
                  <strong class="cell-primary">{{ supplier.name }}</strong>
                  <span class="cell-secondary">{{ supplier.address || 'Address not provided' }}</span>
                </RouterLink>
              </td>
              <td>{{ supplier.contact_person || '—' }}</td>
              <td class="tabular-nums">{{ supplier.phone || '—' }}</td>
              <td>{{ supplier.email || '—' }}</td>
              <td>
                <StatusBadge
                  :label="supplier.is_active ? 'Active' : 'Inactive'"
                  :tone="supplier.is_active ? 'success' : 'neutral'"
                />
              </td>
              <td>
                <RouterLink :to="`/suppliers/${supplier.id}`" class="row-action">
                  <span>Details</span>
                  <AppIcon name="arrow-right" :size="14" />
                </RouterLink>
              </td>
            </tr>
          </tbody>
        </table>
      </ResponsiveTable>

      <AppPagination
        :pagination="supplierStore.pagination"
        :loading="supplierStore.loading"
        item-label="suppliers"
        @page="changePage"
        @size="changePageSize"
      />
    </section>
  </section>
</template>

<style scoped>
.supplier-cell {
  max-width: 290px;
}

.supplier-cell .cell-primary,
.supplier-cell .cell-secondary {
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}
</style>
