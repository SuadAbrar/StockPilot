import { apiClient } from '@/services/apiClient'
import type { ApiResource, PaginatedResourceCollection } from '@/types/api'
import type { Product, ProductPayload, ProductQuery } from '@/types/catalog'

export const productService = {
  async getProducts(query: ProductQuery): Promise<PaginatedResourceCollection<Product>> {
    const response = await apiClient.get<PaginatedResourceCollection<Product>>('/products', { params: query })

    return response.data
  },

  async getProduct(id: number): Promise<Product> {
    const response = await apiClient.get<ApiResource<Product>>(`/products/${id}`)

    return response.data.data
  },

  async createProduct(payload: ProductPayload): Promise<Product> {
    const response = await apiClient.post<ApiResource<Product>>('/products', payload)

    return response.data.data
  },

  async updateProduct(id: number, payload: ProductPayload): Promise<Product> {
    const response = await apiClient.patch<ApiResource<Product>>(`/products/${id}`, payload)

    return response.data.data
  },

  async deleteProduct(id: number): Promise<void> {
    await apiClient.delete(`/products/${id}`)
  },
}
