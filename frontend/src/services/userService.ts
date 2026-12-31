import { apiClient } from '@/services/apiClient'
import type { ApiResource, PaginatedResourceCollection } from '@/types/api'
import type { ManagedUser, UserPayload, UserQuery } from '@/types/users'

export const userService = {
  async getUsers(query: UserQuery): Promise<PaginatedResourceCollection<ManagedUser>> {
    const response = await apiClient.get<PaginatedResourceCollection<ManagedUser>>('/users', {
      params: query,
    })

    return response.data
  },

  async getUser(id: number): Promise<ManagedUser> {
    const response = await apiClient.get<ApiResource<ManagedUser>>(`/users/${id}`)

    return response.data.data
  },

  async createUser(payload: UserPayload): Promise<ManagedUser> {
    const response = await apiClient.post<ApiResource<ManagedUser>>('/users', payload)

    return response.data.data
  },

  async updateUser(id: number, payload: UserPayload): Promise<ManagedUser> {
    const response = await apiClient.patch<ApiResource<ManagedUser>>(`/users/${id}`, payload)

    return response.data.data
  },
}
