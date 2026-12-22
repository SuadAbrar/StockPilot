import { apiClient } from '@/services/apiClient'
import type { ApiResource } from '@/types/api'
import type { Category, CategoryPayload } from '@/types/catalog'

export const categoryService = {
  async getCategories(): Promise<Category[]> {
    const response = await apiClient.get<ApiResource<Category[]>>('/categories')

    return response.data.data
  },

  async createCategory(payload: CategoryPayload): Promise<Category> {
    const response = await apiClient.post<ApiResource<Category>>('/categories', payload)
    return response.data.data
  },

  async updateCategory(id: number, payload: CategoryPayload): Promise<Category> {
    const response = await apiClient.patch<ApiResource<Category>>(`/categories/${id}`, payload)
    return response.data.data
  },

  async deleteCategory(id: number): Promise<void> {
    await apiClient.delete(`/categories/${id}`)
  },
}
