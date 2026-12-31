import { defineStore } from 'pinia'
import { reactive, ref } from 'vue'
import { getApiErrorDetails } from '@/services/apiClient'
import { movementService } from '@/services/movementService'
import type { PaginationMeta } from '@/types/api'
import type { MovementQuery, MovementType, StockMovement } from '@/types/movements'

export const useMovementStore = defineStore('movements', () => {
  const movements = ref<StockMovement[]>([])
  const pagination = ref<PaginationMeta | null>(null)
  const query = reactive<MovementQuery & { type_filter: MovementType | '' }>({ per_page: 25, page: 1, type_filter: '' })
  const loading = ref(false)
  const error = ref<string | null>(null)

  async function fetchMovements(): Promise<void> {
    loading.value = true
    error.value = null
    const { type_filter, ...queryParams } = query
    const params: MovementQuery = { ...queryParams }
    if (type_filter) params.type = type_filter

    try {
      const result = await movementService.getMovements(params)
      movements.value = result.data
      pagination.value = result.meta
    } catch (requestError: unknown) {
      error.value = getApiErrorDetails(requestError).message
    } finally {
      loading.value = false
    }
  }

  function reset(): void {
    movements.value = []
    pagination.value = null
    query.per_page = 25
    query.page = 1
    query.type_filter = ''
    loading.value = false
    error.value = null
  }

  return { movements, pagination, query, loading, error, fetchMovements, reset }
})
