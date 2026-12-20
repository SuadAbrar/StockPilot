import { apiClient } from '@/services/apiClient'
import type { ApiResource, PaginatedResourceCollection } from '@/types/api'
import type { Supplier, SupplierPayload, SupplierQuery } from '@/types/suppliers'

export const supplierService = {
  async getSuppliers(query: SupplierQuery): Promise<PaginatedResourceCollection<Supplier>> {
    const response = await apiClient.get<PaginatedResourceCollection<Supplier>>('/suppliers', { params: query })

    return response.data
  },

  async getSupplier(id: number): Promise<Supplier> {
    const response = await apiClient.get<ApiResource<Supplier>>(`/suppliers/${id}`)

    return response.data.data
  },

  async createSupplier(payload: SupplierPayload): Promise<Supplier> {
    const response = await apiClient.post<ApiResource<Supplier>>('/suppliers', payload)

    return response.data.data
  },

  async updateSupplier(id: number, payload: SupplierPayload): Promise<Supplier> {
    const response = await apiClient.patch<ApiResource<Supplier>>(`/suppliers/${id}`, payload)

    return response.data.data
  },

  async deleteSupplier(id: number): Promise<void> {
    await apiClient.delete(`/suppliers/${id}`)
  },
}
