<script setup lang="ts">
import { computed, onMounted } from 'vue'
import { RouterLink } from 'vue-router'
import { useSupplierStore } from '@/stores/suppliers'

const supplierStore = useSupplierStore()

const paginationLabel = computed(() => {
  const page = supplierStore.pagination

  return page ? `Showing ${page.from ?? 0}–${page.to ?? 0} of ${page.total} suppliers` : ''
})

onMounted(() => void supplierStore.fetchSuppliers())

function applyFilters(): void {
  supplierStore.query.page = 1
  void supplierStore.fetchSuppliers()
}

function clearFilters(): void {
  supplierStore.query.search = ''
  supplierStore.query.is_active = undefined
  supplierStore.query.page = 1
  void supplierStore.fetchSuppliers()
}

function changePage(page: number): void {
  supplierStore.query.page = page
  void supplierStore.fetchSuppliers()
}
</script>

<template>
  <section class="supplier-page">
    <div class="page-toolbar"><div><p class="page-kicker">SUPPLIER DIRECTORY</p><h2>Suppliers</h2><p class="page-subtitle">Manage supplier contacts and review their delivered inventory.</p></div><RouterLink to="/suppliers/new" class="primary-action">＋ Add supplier</RouterLink></div>

    <div class="filter-panel"><form class="filter-form" @submit.prevent="applyFilters">
      <label class="search-control"><span aria-hidden="true">⌕</span><input v-model.trim="supplierStore.query.search" type="search" aria-label="Search suppliers" placeholder="Search name, contact, phone or email" /></label>
      <label class="filter-control"><span>Directory status</span><select v-model="supplierStore.query.is_active"><option :value="undefined">All suppliers</option><option :value="true">Active</option><option :value="false">Inactive</option></select></label>
      <button class="apply-button" type="submit" :disabled="supplierStore.loading">Apply filters</button><button class="clear-button" type="button" @click="clearFilters">Clear</button>
    </form></div>

    <div v-if="supplierStore.error" class="request-error" role="alert"><div><strong>Suppliers could not be loaded</strong><span>{{ supplierStore.error }}</span></div><button type="button" @click="supplierStore.fetchSuppliers()">Try again</button></div>

    <section class="supplier-card"><div class="table-heading"><div><h3>Supplier list</h3><p>{{ supplierStore.loading && !supplierStore.pagination ? 'Loading suppliers…' : paginationLabel }}</p></div><span class="directory-tag">Directory</span></div>
      <div class="table-scroll"><table><thead><tr><th>SUPPLIER</th><th>CONTACT PERSON</th><th>PHONE</th><th>EMAIL</th><th>STATUS</th><th></th></tr></thead>
        <tbody v-if="supplierStore.loading && supplierStore.suppliers.length === 0"><tr v-for="item in 5" :key="item" class="skeleton-row"><td v-for="column in 6" :key="column"><span></span></td></tr></tbody>
        <tbody v-else-if="!supplierStore.error && supplierStore.suppliers.length === 0"><tr><td colspan="6"><div class="empty-state"><span>＋</span><strong>No suppliers match these filters</strong><small>Try another search or clear the filters to see the full directory.</small><button type="button" @click="clearFilters">Clear filters</button></div></td></tr></tbody>
        <tbody v-else><tr v-for="supplier in supplierStore.suppliers" :key="supplier.id">
          <td><RouterLink :to="`/suppliers/${supplier.id}`" class="supplier-link"><strong>{{ supplier.name }}</strong><small>{{ supplier.address || 'Address not provided' }}</small></RouterLink></td>
          <td>{{ supplier.contact_person || '—' }}</td><td>{{ supplier.phone || '—' }}</td><td>{{ supplier.email || '—' }}</td>
          <td><span class="status-label" :class="{ 'status-label--inactive': !supplier.is_active }"><i></i>{{ supplier.is_active ? 'Active' : 'Inactive' }}</span></td>
          <td><RouterLink :to="`/suppliers/${supplier.id}`" class="row-action">Details →</RouterLink></td>
        </tr></tbody>
      </table></div>
      <div v-if="supplierStore.pagination && supplierStore.pagination.total > 0" class="table-pagination"><span>{{ paginationLabel }}</span><div><button type="button" :disabled="supplierStore.loading || supplierStore.pagination.current_page <= 1" @click="changePage(supplierStore.pagination.current_page - 1)">← Previous</button><span>Page {{ supplierStore.pagination.current_page }} of {{ supplierStore.pagination.last_page }}</span><button type="button" :disabled="supplierStore.loading || supplierStore.pagination.current_page >= supplierStore.pagination.last_page" @click="changePage(supplierStore.pagination.current_page + 1)">Next →</button></div></div>
    </section>
  </section>
</template>

<style scoped>
.supplier-page { display: grid; max-width: 1420px; gap: 16px; margin: 0 auto; }
.page-toolbar { display: flex; align-items: flex-end; justify-content: space-between; gap: 14px; }
.page-kicker { margin: 0 0 5px; color: #16865b; font-size: 8px; font-weight: 750; letter-spacing: 1px; }
h2 { margin: 0; color: #172b27; font-size: 27px; font-weight: 730; letter-spacing: -.8px; }
.page-subtitle { margin: 6px 0 0; color: #7d8983; font-size: 10px; }
.primary-action { display: inline-flex; min-height: 37px; align-items: center; padding: 0 12px; border: 1px solid #16865b; border-radius: 8px; color: white; background: #16865b; font-size: 9px; font-weight: 650; text-decoration: none; }
.primary-action:hover { background: #126d49; }
.filter-panel, .supplier-card { overflow: hidden; border: 1px solid #e6ece8; border-radius: 12px; background: white; }
.filter-panel { padding: 12px; }
.filter-form { display: grid; grid-template-columns: minmax(220px, 1fr) minmax(150px, .55fr) auto auto; align-items: end; gap: 9px; }
.search-control, .filter-control { position: relative; display: grid; height: 37px; align-items: center; }
.search-control > span { position: absolute; left: 10px; color: #98a39d; font-size: 17px; }
.search-control input, .filter-control select { width: 100%; height: 37px; border: 1px solid #e1e8e3; border-radius: 8px; outline: none; color: #394d43; background: white; font-size: 9px; }
.search-control input { padding: 0 10px 0 31px; }
.filter-control { gap: 3px; }
.filter-control > span { color: #819088; font-size: 8px; }
.filter-control select { padding: 0 8px; }
.apply-button, .clear-button { height: 37px; padding: 0 11px; border-radius: 8px; font-size: 9px; font-weight: 650; white-space: nowrap; }
.apply-button { border: 1px solid #dbe9e0; color: #246c49; background: #f3faf5; }
.apply-button:disabled { opacity: .6; }
.clear-button { border: 1px solid transparent; color: #748179; background: transparent; }
.request-error { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 12px 14px; border: 1px solid #f0d5d2; border-radius: 9px; color: #a4413a; background: #fff8f7; }
.request-error div { display: grid; gap: 4px; font-size: 9px; }
.request-error strong { font-size: 10px; }
.request-error button { padding: 6px 9px; border: 1px solid #efcdca; border-radius: 7px; color: #a3332d; background: white; font-size: 9px; }
.table-heading { display: flex; min-height: 62px; align-items: center; justify-content: space-between; padding: 11px 16px; border-bottom: 1px solid #edf1ee; }
.table-heading h3 { margin: 0; color: #253c32; font-size: 12px; }
.table-heading p { margin: 4px 0 0; color: #8d9992; font-size: 9px; }
.directory-tag { padding: 5px 8px; border: 1px solid #e1eee5; border-radius: 6px; color: #438460; background: #f3faf5; font-size: 8px; font-weight: 650; }
.table-scroll { overflow-x: auto; }
table { width: 100%; border-collapse: collapse; text-align: left; }
th { height: 36px; padding: 0 10px; color: #91a097; background: #fafcfb; font-size: 7px; font-weight: 750; letter-spacing: .5px; white-space: nowrap; }
th:first-child, td:first-child { padding-left: 16px; }
td { height: 58px; padding: 8px 10px; border-top: 1px solid #f0f3f1; color: #5f7066; font-size: 9px; white-space: nowrap; }
.supplier-link { display: grid; max-width: 260px; gap: 4px; text-decoration: none; }
.supplier-link strong { overflow: hidden; color: #30473b; font-size: 10px; text-overflow: ellipsis; }
.supplier-link:hover strong { color: #16865b; }
.supplier-link small { overflow: hidden; color: #94a098; font-size: 8px; text-overflow: ellipsis; }
.status-label { display: inline-flex; align-items: center; gap: 5px; color: #357554; font-size: 8px; }
.status-label i { width: 5px; height: 5px; border-radius: 50%; background: #16865b; }
.status-label--inactive { color: #838d87; }
.status-label--inactive i { background: #a5aea8; }
.row-action { color: #16865b; font-size: 9px; font-weight: 650; text-decoration: none; white-space: nowrap; }
.empty-state { display: grid; min-height: 210px; justify-items: center; align-content: center; gap: 7px; color: #89968f; text-align: center; white-space: normal; }
.empty-state > span { display: grid; width: 35px; height: 35px; place-items: center; border-radius: 11px; color: #16865b; background: #e8f5ee; font-size: 17px; }
.empty-state strong { color: #40544a; font-size: 11px; }
.empty-state small { max-width: 280px; font-size: 9px; line-height: 1.5; }
.empty-state button { border: 0; color: #16865b; background: transparent; font-size: 9px; }
.table-pagination { display: flex; min-height: 49px; align-items: center; justify-content: space-between; gap: 10px; padding: 8px 15px; border-top: 1px solid #edf1ee; color: #8a9690; font-size: 8px; }
.table-pagination > div { display: flex; align-items: center; gap: 9px; }
.table-pagination button { padding: 6px 8px; border: 1px solid #e0e8e3; border-radius: 6px; color: #496055; background: white; font-size: 8px; }
.table-pagination button:disabled { opacity: .4; }
.skeleton-row td { height: 50px; }
.skeleton-row span { display: block; width: 65%; height: 7px; border-radius: 4px; background: #eef3ef; }
@media (max-width: 850px) { .filter-form { grid-template-columns: 1fr 1fr auto; } .search-control { grid-column: 1 / -1; } }
@media (max-width: 620px) { .page-toolbar { align-items: flex-start; flex-direction: column; } .filter-form { grid-template-columns: 1fr 1fr; } .filter-control { grid-column: 1 / -1; } th:nth-child(2), td:nth-child(2), th:nth-child(4), td:nth-child(4) { display: none; } .table-pagination { align-items: flex-start; flex-direction: column; } .table-pagination > div { width: 100%; justify-content: space-between; } }
</style>
