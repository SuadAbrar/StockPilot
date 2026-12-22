import { apiClient } from '@/services/apiClient'
import type { ApiResource, PaginatedResourceCollection } from '@/types/api'
import type { BatchQuery, InventoryBatch } from '@/types/batches'
import type { ProductBatch } from '@/types/catalog'

export const batchService = {
  async getBatches(query: BatchQuery): Promise<PaginatedResourceCollection<InventoryBatch>> {
    const response = await apiClient.get<PaginatedResourceCollection<InventoryBatch>>('/batches', { params: query })

    return response.data
  },

  async getBatch(id: number): Promise<InventoryBatch> {
    const response = await apiClient.get<ApiResource<InventoryBatch>>(`/batches/${id}`)
    return response.data.data
  },

  async getProductBatches(productId: number, perPage = 5): Promise<PaginatedResourceCollection<ProductBatch>> {
    const response = await apiClient.get<PaginatedResourceCollection<ProductBatch>>('/batches', {
      params: { product_id: productId, per_page: perPage },
    })

    return response.data
  },
}
