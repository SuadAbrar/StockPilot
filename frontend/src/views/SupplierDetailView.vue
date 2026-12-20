<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { RouterLink, useRoute, useRouter } from 'vue-router'
import { supplierBatchService } from '@/services/supplierBatchService'
import { getApiErrorDetails } from '@/services/apiClient'
import { supplierService } from '@/services/supplierService'
import { useSupplierStore } from '@/stores/suppliers'
import type { SupplierBatch } from '@/types/suppliers'

const route = useRoute()
const router = useRouter()
const supplierStore = useSupplierStore()
const batches = ref<SupplierBatch[]>([])
const batchesLoading = ref(false)
const batchesError = ref<string | null>(null)
const deleting = ref(false)
const deleteError = ref<string | null>(null)
const supplierId = computed(() => Number(route.params.id))
const supplier = computed(() => supplierStore.selectedSupplier)
const wasSaved = computed(() => route.query.saved === '1')

watch(() => route.params.id, (id) => {
  const parsed = Number(id)
  if (!Number.isInteger(parsed) || parsed < 1) return
  void supplierStore.fetchSupplier(parsed)
  void loadBatches(parsed)
}, { immediate: true })

async function loadBatches(id: number): Promise<void> {
  batchesLoading.value = true
  batchesError.value = null
  try {
    batches.value = (await supplierBatchService.getSupplierBatches(id)).data
  } catch (error: unknown) {
    batchesError.value = getApiErrorDetails(error).message
  } finally {
    batchesLoading.value = false
  }
}

async function deleteSupplier(): Promise<void> {
  if (!supplier.value || !window.confirm(`Delete ${supplier.value.name}? This action cannot be undone.`)) return
  deleting.value = true
  deleteError.value = null
  try {
    await supplierService.deleteSupplier(supplier.value.id)
    await router.push('/suppliers')
  } catch (error: unknown) {
    deleteError.value = getApiErrorDetails(error).message
  } finally {
    deleting.value = false
  }
}

function formatDate(value: string | null): string {
  if (!value) return '—'
  const date = new Date(`${value}T00:00:00`)
  return Number.isNaN(date.getTime()) ? value : new Intl.DateTimeFormat('en', { day: '2-digit', month: 'short', year: 'numeric' }).format(date)
}

function expiryStatus(batch: SupplierBatch): string {
  if (batch.is_expired) return `${Math.abs(batch.days_until_expiry)} days expired`
  return batch.days_until_expiry === 0 ? 'Expires today' : `In ${batch.days_until_expiry} days`
}
</script>

<template>
  <section class="supplier-detail-page">
    <div class="detail-toolbar"><RouterLink to="/suppliers" class="back-link">← Suppliers</RouterLink><div v-if="supplier" class="toolbar-actions"><RouterLink :to="`/suppliers/${supplier.id}/edit`" class="edit-button">Edit supplier</RouterLink><button type="button" class="delete-button" :disabled="deleting" @click="deleteSupplier">{{ deleting ? 'Deleting…' : 'Delete' }}</button></div></div>
    <div v-if="wasSaved" class="success-banner" role="status">✓ Supplier saved successfully.</div>
    <div v-if="deleteError" class="request-error" role="alert"><strong>Supplier could not be deleted</strong><span>{{ deleteError }}</span></div>
    <div v-if="supplierStore.detailError" class="request-error" role="alert"><strong>Supplier could not be loaded</strong><span>{{ supplierStore.detailError }}</span><button type="button" @click="supplierStore.fetchSupplier(supplierId)">Try again</button></div>
    <div v-else-if="supplierStore.detailLoading" class="detail-skeleton" aria-label="Loading supplier details"><span v-for="item in 5" :key="item"></span></div>
    <template v-else-if="supplier">
      <section class="supplier-hero"><span class="supplier-mark">SC</span><div class="supplier-identity"><p class="page-kicker">SUPPLIER PROFILE</p><h2>{{ supplier.name }}</h2><span class="status-label" :class="{ 'status-label--inactive': !supplier.is_active }"><i></i>{{ supplier.is_active ? 'Active supplier' : 'Inactive supplier' }}</span></div></section>
      <section class="contact-grid">
        <article><span>Contact person</span><strong>{{ supplier.contact_person || 'Not provided' }}</strong></article>
        <article><span>Phone</span><strong>{{ supplier.phone || 'Not provided' }}</strong></article>
        <article><span>Email</span><strong>{{ supplier.email || 'Not provided' }}</strong></article>
        <article><span>Address</span><strong>{{ supplier.address || 'Not provided' }}</strong></article>
      </section>
      <section class="batches-card"><div class="batches-heading"><div><p class="page-kicker">DELIVERY TRACEABILITY</p><h3>Associated batches</h3><p>Inventory batches recorded against this supplier.</p></div><RouterLink to="/batches" class="view-batches">All batches →</RouterLink></div>
        <div v-if="batchesError" class="batch-message batch-message--error" role="alert">{{ batchesError }} <button type="button" @click="loadBatches(supplierId)">Try again</button></div>
        <div v-else-if="batchesLoading" class="batch-skeleton"><span v-for="item in 3" :key="item"></span></div>
        <div v-else-if="batches.length === 0" class="batch-message"><strong>No associated batches</strong><span>Received inventory linked to this supplier will appear here.</span></div>
        <div v-else class="table-scroll"><table><thead><tr><th>BATCH</th><th>PRODUCT</th><th>EXPIRY</th><th>STATUS</th><th>REMAINING</th><th>UNIT COST</th></tr></thead><tbody><tr v-for="batch in batches" :key="batch.id"><td><strong>{{ batch.batch_number }}</strong></td><td>{{ batch.product?.name ?? 'Product unavailable' }}</td><td>{{ formatDate(batch.expiry_date) }}</td><td><span class="expiry-label" :class="batch.is_expired ? 'expiry-label--expired' : batch.days_until_expiry <= 30 ? 'expiry-label--soon' : 'expiry-label--ok'">{{ expiryStatus(batch) }}</span></td><td>{{ batch.quantity_on_hand.toLocaleString() }}</td><td>ETB {{ Number(batch.unit_cost).toFixed(2) }}</td></tr></tbody></table></div>
      </section>
    </template>
  </section>
</template>

<style scoped>
.supplier-detail-page { display: grid; max-width: 1240px; gap: 14px; margin: 0 auto; }
.detail-toolbar { display: flex; align-items: center; justify-content: space-between; gap: 10px; }
.back-link { color: #16865b; font-size: 9px; font-weight: 650; text-decoration: none; }
.toolbar-actions { display: flex; gap: 7px; }
.edit-button, .delete-button { display: inline-flex; min-height: 33px; align-items: center; padding: 0 11px; border-radius: 7px; font-size: 9px; font-weight: 650; text-decoration: none; }
.edit-button { border: 1px solid #dce9e0; color: #2b754f; background: white; }
.delete-button { border: 1px solid #f0d5d2; color: #b33c36; background: #fff8f7; }
.delete-button:disabled { opacity: .5; }
.success-banner { padding: 10px 12px; border: 1px solid #d6ebdd; border-radius: 8px; color: #2a704b; background: #f1faf4; font-size: 9px; }
.request-error { display: grid; grid-template-columns: auto 1fr auto; align-items: center; gap: 8px; padding: 12px 14px; border: 1px solid #f0d5d2; border-radius: 9px; color: #a4413a; background: #fff8f7; font-size: 9px; }
.request-error strong { font-size: 10px; }
.request-error button, .batch-message button { padding: 6px 9px; border: 1px solid #efcdca; border-radius: 7px; color: #a3332d; background: white; font-size: 8px; }
.supplier-hero { display: flex; align-items: center; gap: 13px; padding: 20px; border: 1px solid #e4ece6; border-radius: 12px; background: linear-gradient(110deg, white, #f8fcf9); }
.supplier-mark { display: grid; width: 47px; height: 47px; flex: 0 0 47px; place-items: center; border-radius: 14px; color: #16865b; background: #e8f5ee; font-size: 12px; font-weight: 750; }
.page-kicker { margin: 0 0 5px; color: #16865b; font-size: 8px; font-weight: 750; letter-spacing: .8px; }
h2 { margin: 0 0 7px; color: #1a3027; font-size: 22px; font-weight: 720; }
.status-label { display: inline-flex; align-items: center; gap: 5px; color: #357554; font-size: 8px; }
.status-label i { width: 5px; height: 5px; border-radius: 50%; background: #16865b; }
.status-label--inactive { color: #838d87; }
.status-label--inactive i { background: #a5aea8; }
.contact-grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); overflow: hidden; border: 1px solid #e6ece8; border-radius: 11px; background: white; }
.contact-grid article { display: grid; align-content: start; gap: 7px; min-height: 75px; padding: 13px; }
.contact-grid article + article { border-left: 1px solid #edf1ee; }
.contact-grid article span { color: #849189; font-size: 8px; }
.contact-grid article strong { overflow-wrap: anywhere; color: #354a3e; font-size: 9px; font-weight: 600; }
.batches-card { overflow: hidden; border: 1px solid #e6ece8; border-radius: 12px; background: white; }
.batches-heading { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 14px 17px; border-bottom: 1px solid #edf1ee; }
.batches-heading h3 { margin: 0; color: #263d32; font-size: 12px; }
.batches-heading p:last-child { margin: 4px 0 0; color: #8a9790; font-size: 9px; }
.view-batches { color: #16865b; font-size: 9px; font-weight: 650; text-decoration: none; white-space: nowrap; }
.table-scroll { overflow-x: auto; }
table { width: 100%; border-collapse: collapse; text-align: left; }
th { height: 35px; padding: 0 10px; color: #91a097; background: #fafcfb; font-size: 7px; font-weight: 750; letter-spacing: .45px; white-space: nowrap; }
th:first-child, td:first-child { padding-left: 16px; }
td { height: 46px; padding: 8px 10px; border-top: 1px solid #f0f3f1; color: #637269; font-size: 8px; white-space: nowrap; }
td:first-child strong { color: #33493e; }
.expiry-label { font-size: 8px; font-weight: 650; }
.expiry-label--ok { color: #397b56; }
.expiry-label--soon { color: #a37112; }
.expiry-label--expired { color: #bd3934; }
.batch-message { display: flex; min-height: 110px; flex-direction: column; align-items: center; justify-content: center; gap: 5px; color: #839087; font-size: 9px; }
.batch-message strong { color: #465a50; font-size: 10px; }
.batch-message--error { flex-direction: row; color: #a4413a; }
.batch-skeleton { display: grid; gap: 9px; padding: 15px; }
.batch-skeleton span { height: 20px; border-radius: 5px; background: #f0f4f1; }
.detail-skeleton { display: grid; grid-template-columns: repeat(4, 1fr); gap: 9px; }
.detail-skeleton span { height: 75px; border: 1px solid #e8eeea; border-radius: 10px; background: white; }
@media (max-width: 800px) { .contact-grid { grid-template-columns: repeat(2, 1fr); } .contact-grid article:nth-child(3) { border-left: 0; border-top: 1px solid #edf1ee; } .contact-grid article:nth-child(4) { border-top: 1px solid #edf1ee; } }
@media (max-width: 560px) { .contact-grid { grid-template-columns: 1fr; } .contact-grid article + article { border-top: 1px solid #edf1ee; border-left: 0; } .request-error { grid-template-columns: 1fr auto; } .request-error span { grid-column: 1 / -1; } }
</style>
