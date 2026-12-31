import { defineStore } from 'pinia'
import { reactive, ref } from 'vue'
import { getApiErrorDetails } from '@/services/apiClient'
import { supplierService } from '@/services/supplierService'
import type { PaginationMeta } from '@/types/api'
import type { Supplier, SupplierQuery } from '@/types/suppliers'

export const useSupplierStore = defineStore('suppliers', () => {
  const suppliers = ref<Supplier[]>([])
  const selectedSupplier = ref<Supplier | null>(null)
  const pagination = ref<PaginationMeta | null>(null)
  const query = reactive<SupplierQuery>({ search: '', per_page: 25, page: 1 })
  const loading = ref(false)
  const detailLoading = ref(false)
  const error = ref<string | null>(null)
  const detailError = ref<string | null>(null)

  async function fetchSuppliers(): Promise<void> {
    loading.value = true
    error.value = null

    try {
      const result = await supplierService.getSuppliers({ ...query })
      suppliers.value = result.data
      pagination.value = result.meta
    } catch (requestError: unknown) {
      error.value = getApiErrorDetails(requestError).message
    } finally {
      loading.value = false
    }
  }

  async function fetchSupplier(id: number): Promise<Supplier | null> {
    detailLoading.value = true
    detailError.value = null
    selectedSupplier.value = null

    try {
      selectedSupplier.value = await supplierService.getSupplier(id)

      return selectedSupplier.value
    } catch (requestError: unknown) {
      detailError.value = getApiErrorDetails(requestError).message

      return null
    } finally {
      detailLoading.value = false
    }
  }

  function reset(): void {
    suppliers.value = []
    selectedSupplier.value = null
    pagination.value = null
    query.search = ''
    query.per_page = 25
    query.page = 1
    loading.value = false
    detailLoading.value = false
    error.value = null
    detailError.value = null
  }

  return {
    suppliers,
    selectedSupplier,
    pagination,
    query,
    loading,
    detailLoading,
    error,
    detailError,
    fetchSuppliers,
    fetchSupplier,
    reset,
  }
})
