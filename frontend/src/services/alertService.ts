import { apiClient } from '@/services/apiClient'
import type { PaginatedResourceCollection } from '@/types/api'
import type { InventoryBatch } from '@/types/batches'
import type { ExpiredAlertQuery, ExpiringAlertQuery, LowStockAlert, LowStockQuery } from '@/types/alerts'

export const alertService = {
  async getLowStock(query: LowStockQuery): Promise<PaginatedResourceCollection<LowStockAlert>> {
    const response = await apiClient.get<PaginatedResourceCollection<LowStockAlert>>('/alerts/low-stock', { params: query })
    return response.data
  },

  async getExpiring(query: ExpiringAlertQuery): Promise<PaginatedResourceCollection<InventoryBatch>> {
    const response = await apiClient.get<PaginatedResourceCollection<InventoryBatch>>('/alerts/expiring', { params: query })
    return response.data
  },

  async getExpired(query: ExpiredAlertQuery): Promise<PaginatedResourceCollection<InventoryBatch>> {
    const response = await apiClient.get<PaginatedResourceCollection<InventoryBatch>>('/alerts/expired', { params: query })
    return response.data
  },
}
