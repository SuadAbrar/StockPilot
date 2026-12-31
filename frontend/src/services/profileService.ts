import { apiClient } from '@/services/apiClient'
import type { ApiResource } from '@/types/api'
import type {
  AuthenticatedUser,
  ChangePasswordPayload,
  ProfileUpdatePayload,
} from '@/types/auth'

export const profileService = {
  async getProfile(): Promise<AuthenticatedUser> {
    const response = await apiClient.get<ApiResource<AuthenticatedUser>>('/profile')

    return response.data.data
  },

  async updateProfile(payload: ProfileUpdatePayload): Promise<AuthenticatedUser> {
    const response = await apiClient.patch<ApiResource<AuthenticatedUser>>('/profile', payload)

    return response.data.data
  },

  async changePassword(payload: ChangePasswordPayload): Promise<void> {
    await apiClient.patch('/profile/password', payload)
  },
}
