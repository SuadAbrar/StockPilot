import { apiClient } from '@/services/apiClient'
import type { ApiResource } from '@/types/api'
import type { AuthenticatedUser, LoginCredentials } from '@/types/auth'

export const authService = {
  async login(credentials: LoginCredentials): Promise<AuthenticatedUser> {
    const response = await apiClient.post<ApiResource<AuthenticatedUser>>('/login', credentials)

    return response.data.data
  },

  async logout(): Promise<void> {
    await apiClient.post('/logout')
  },

  async getCurrentUser(): Promise<AuthenticatedUser> {
    const response = await apiClient.get<ApiResource<AuthenticatedUser>>('/user')

    return response.data.data
  },
}
