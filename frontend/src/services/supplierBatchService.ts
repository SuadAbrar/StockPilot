import { apiClient } from '@/services/apiClient'
import type { PaginatedResourceCollection } from '@/types/api'
import type { SupplierBatch } from '@/types/suppliers'

export const supplierBatchService = {
  async getSupplierBatches(supplierId: number, perPage = 10): Promise<PaginatedResourceCollection<SupplierBatch>> {
    const response = await apiClient.get<PaginatedResourceCollection<SupplierBatch>>('/batches', {
      params: { supplier_id: supplierId, per_page: perPage },
    })

    return response.data
  },
}
