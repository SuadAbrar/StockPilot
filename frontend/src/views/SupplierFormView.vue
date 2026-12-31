<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { RouterLink, useRoute, useRouter } from 'vue-router'
import AppIcon from '@/components/layout/AppIcon.vue'
import SupplierForm from '@/components/suppliers/SupplierForm.vue'
import PageHeader from '@/components/ui/PageHeader.vue'
import StateBanner from '@/components/ui/StateBanner.vue'
import { getApiErrorDetails } from '@/services/apiClient'
import { supplierService } from '@/services/supplierService'
import { useAuthStore } from '@/stores/auth'
import { useSupplierStore } from '@/stores/suppliers'
import type { SupplierPayload } from '@/types/suppliers'

const route = useRoute()
const router = useRouter()
const auth = useAuthStore()
const supplierStore = useSupplierStore()
const canManageStatus = computed(() => auth.can('suppliers.update-status'))
const saving = ref(false)
const submitError = ref<string | null>(null)
const fieldErrors = ref<Record<string, string[]>>({})
const isEditing = computed(() => route.params.id !== undefined)
const supplierId = computed(() => Number(route.params.id))

watch(
  () => route.params.id,
  (id) => {
    if (id === undefined) {
      supplierStore.selectedSupplier = null
      supplierStore.detailError = null
    } else {
      void supplierStore.fetchSupplier(Number(id))
    }
  },
  { immediate: true },
)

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
  <section class="page-stack page-stack--form">
    <PageHeader
      kicker="SUPPLIER DIRECTORY"
      :title="isEditing ? 'Edit supplier' : 'Add supplier'"
      :subtitle="
        isEditing
          ? 'Update this supplier’s contact and directory details.'
          : 'Add a supplier to GreenCross Pharmacy’s directory.'
      "
    >
      <template #actions>
        <RouterLink to="/suppliers" class="row-action">
          <AppIcon name="arrow-left" :size="15" />
          <span>Back to suppliers</span>
        </RouterLink>
      </template>
    </PageHeader>

    <div
      v-if="isEditing && supplierStore.detailLoading"
      class="surface-card surface-card--padded form-loading"
      aria-label="Loading supplier"
    >
      <span v-for="item in 5" :key="item" class="skeleton-line" style="height: 36px"></span>
    </div>

    <StateBanner
      v-else-if="isEditing && supplierStore.detailError"
      tone="error"
      title="Supplier could not be loaded"
      :message="supplierStore.detailError"
      action-label="Try again"
      @action="supplierStore.fetchSupplier(supplierId)"
    />

    <StateBanner
      v-else-if="isEditing && !supplierStore.selectedSupplier"
      tone="error"
      title="Supplier not found"
      message="Return to the supplier directory and choose another supplier."
    />

    <SupplierForm
      v-else
      :initial-supplier="supplierStore.selectedSupplier ?? undefined"
      :saving="saving"
      :submit-error="submitError"
      :field-errors="fieldErrors"
      :can-manage-status="canManageStatus"
      @submit="saveSupplier"
    />
  </section>
</template>

<style scoped>
.form-loading {
  display: grid;
  gap: 12px;
}
</style>
