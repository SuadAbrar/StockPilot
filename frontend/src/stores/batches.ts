import { defineStore } from 'pinia'
import { reactive, ref } from 'vue'
import { getApiErrorDetails } from '@/services/apiClient'
import { batchService } from '@/services/batchService'
import type { PaginationMeta } from '@/types/api'
import type { BatchQuery, BatchStatusFilter, InventoryBatch } from '@/types/batches'

export const useBatchStore = defineStore('batches', () => {
  const batches = ref<InventoryBatch[]>([])
  const pagination = ref<PaginationMeta | null>(null)
  const query = reactive<BatchQuery & { status_filter: BatchStatusFilter }>({
    search: '',
    status_filter: '',
    per_page: 25,
    page: 1,
  })
  const loading = ref(false)
  const error = ref<string | null>(null)

  async function fetchBatches(): Promise<void> {
    loading.value = true
    error.value = null

    const { status_filter, ...queryParams } = query
    const params: BatchQuery = { ...queryParams }
    if (status_filter === 'expiring_30' || status_filter === 'expiring_60' || status_filter === 'expiring_90') {
      params.expiring_within_days = Number(status_filter.slice('expiring_'.length))
    } else if (status_filter) {
      params.status = status_filter
    }

    try {
      const result = await batchService.getBatches(params)
      batches.value = result.data
      pagination.value = result.meta
    } catch (requestError: unknown) {
      error.value = getApiErrorDetails(requestError).message
    } finally {
      loading.value = false
    }
  }

  function reset(): void {
    batches.value = []
    pagination.value = null
    query.search = ''
    query.status_filter = ''
    query.per_page = 25
    query.page = 1
    loading.value = false
    error.value = null
  }

  return { batches, pagination, query, loading, error, fetchBatches, reset }
})
