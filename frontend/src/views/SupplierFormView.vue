<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { RouterLink, useRoute, useRouter } from 'vue-router'
import SupplierForm from '@/components/suppliers/SupplierForm.vue'
import { getApiErrorDetails } from '@/services/apiClient'
import { supplierService } from '@/services/supplierService'
import { useSupplierStore } from '@/stores/suppliers'
import type { SupplierPayload } from '@/types/suppliers'

const route = useRoute()
const router = useRouter()
const supplierStore = useSupplierStore()
const saving = ref(false)
const submitError = ref<string | null>(null)
const fieldErrors = ref<Record<string, string[]>>({})
const isEditing = computed(() => route.params.id !== undefined)
const supplierId = computed(() => Number(route.params.id))

watch(() => route.params.id, (id) => {
  if (id === undefined) {
    supplierStore.selectedSupplier = null
    supplierStore.detailError = null
  } else {
    void supplierStore.fetchSupplier(Number(id))
  }
}, { immediate: true })

async function saveSupplier(payload: SupplierPayload): Promise<void> {
  saving.value = true
  submitError.value = null
  fieldErrors.value = {}

  try {
    const supplier = isEditing.value
      ? await supplierService.updateSupplier(supplierId.value, payload)
      : await supplierService.createSupplier(payload)
    await router.push({ name: 'supplier-detail', params: { id: supplier.id }, query: { saved: '1' } })
  } catch (error: unknown) {
    const details = getApiErrorDetails(error)
    submitError.value = details.message
    fieldErrors.value = details.fields
  } finally {
    saving.value = false
  }
}
</script>

<template>
  <section class="supplier-form-page">
    <div class="form-page-heading"><div><p class="page-kicker">SUPPLIER DIRECTORY</p><h2>{{ isEditing ? 'Edit supplier' : 'Add supplier' }}</h2><p class="page-subtitle">{{ isEditing ? 'Update this supplier’s contact and directory details.' : 'Add a supplier to GreenCross Pharmacy’s directory.' }}</p></div><RouterLink to="/suppliers" class="back-link">← Back to suppliers</RouterLink></div>
    <div v-if="isEditing && supplierStore.detailLoading" class="form-loading" aria-label="Loading supplier"><span v-for="item in 5" :key="item"></span></div>
    <div v-else-if="isEditing && supplierStore.detailError" class="load-error" role="alert"><div><strong>Supplier could not be loaded</strong><span>{{ supplierStore.detailError }}</span></div><button type="button" @click="supplierStore.fetchSupplier(supplierId)">Try again</button></div>
    <div v-else-if="isEditing && !supplierStore.selectedSupplier" class="load-error" role="alert"><div><strong>Supplier not found</strong><span>Return to the supplier directory and choose another supplier.</span></div></div>
    <SupplierForm v-else :initial-supplier="supplierStore.selectedSupplier ?? undefined" :saving="saving" :submit-error="submitError" :field-errors="fieldErrors" @submit="saveSupplier" />
  </section>
</template>

<style scoped>
.supplier-form-page { display: grid; max-width: 920px; gap: 16px; margin: 0 auto; }
.form-page-heading { display: flex; align-items: flex-end; justify-content: space-between; gap: 14px; }
.page-kicker { margin: 0 0 5px; color: #16865b; font-size: 8px; font-weight: 750; letter-spacing: 1px; }
h2 { margin: 0; color: #172b27; font-size: 27px; font-weight: 730; letter-spacing: -.8px; }
.page-subtitle { margin: 6px 0 0; color: #7d8983; font-size: 10px; }
.back-link { color: #16865b; font-size: 9px; font-weight: 650; text-decoration: none; white-space: nowrap; }
.load-error { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 13px 15px; border: 1px solid #f0d5d2; border-radius: 10px; color: #a4413a; background: #fff8f7; }
.load-error div { display: grid; gap: 4px; font-size: 9px; }
.load-error strong { font-size: 10px; }
.load-error button { padding: 6px 9px; border: 1px solid #efcdca; border-radius: 7px; color: #a3332d; background: white; font-size: 9px; }
.form-loading { display: grid; gap: 9px; padding: 18px; border: 1px solid #e6ece8; border-radius: 12px; background: white; }
.form-loading span { height: 30px; border-radius: 7px; background: #f0f4f1; }
@media (max-width: 580px) { .form-page-heading { align-items: flex-start; flex-direction: column; } }
</style>
