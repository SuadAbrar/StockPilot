import { apiClient } from '@/services/apiClient'
import type { PaginatedResourceCollection } from '@/types/api'
import type { MovementQuery, StockMovement } from '@/types/movements'

export const movementService = {
  async getMovements(query: MovementQuery): Promise<PaginatedResourceCollection<StockMovement>> {
    const response = await apiClient.get<PaginatedResourceCollection<StockMovement>>('/stock-movements', { params: query })

    return response.data
  },
}
