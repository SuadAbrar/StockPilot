import { apiClient } from '@/services/apiClient'
import type { ApiResource } from '@/types/api'
import type { StockInPayload, StockInResult, StockMovementResult, StockOutPayload } from '@/types/stockOperations'

export const stockService = {
  async stockIn(payload: StockInPayload): Promise<StockInResult> {
    const response = await apiClient.post<ApiResource<StockInResult>>('/stock/in', payload)

    return response.data.data
  },

  async stockOut(payload: StockOutPayload): Promise<StockMovementResult[]> {
    const response = await apiClient.post<ApiResource<StockMovementResult[]>>('/stock/out', payload)

    return response.data.data
  },
}
