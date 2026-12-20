import { apiClient } from '@/services/apiClient'
import type { ApiResource } from '@/types/api'
import type { Category } from '@/types/catalog'

export const categoryService = {
  async getCategories(): Promise<Category[]> {
    const response = await apiClient.get<ApiResource<Category[]>>('/categories')

    return response.data.data
  },
}
