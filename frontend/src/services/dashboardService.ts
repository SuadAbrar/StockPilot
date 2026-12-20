import { apiClient } from '@/services/apiClient'
import type { ApiResource, PaginatedResourceCollection } from '@/types/api'
import type { DashboardMovement, DashboardSummary, ExpiryAlert, LowStockAlert } from '@/types/dashboard'

const dashboardPreviewLimit = 5
const expiryWindowDays = 30

export const dashboardService = {
  async getSummary(): Promise<DashboardSummary> {
    const response = await apiClient.get<ApiResource<DashboardSummary>>('/dashboard/summary', {
      params: { expiring_within_days: expiryWindowDays },
    })

    return response.data.data
  },

  async getRecentMovements(): Promise<DashboardMovement[]> {
    const response = await apiClient.get<ApiResource<DashboardMovement[]>>('/dashboard/recent-stock-movements', {
      params: { limit: dashboardPreviewLimit },
    })

    return response.data.data
  },

  async getLowStockAlerts(): Promise<LowStockAlert[]> {
    const response = await apiClient.get<PaginatedResourceCollection<LowStockAlert>>('/alerts/low-stock', {
      params: { per_page: dashboardPreviewLimit },
    })

    return response.data.data
  },

  async getExpiringAlerts(): Promise<ExpiryAlert[]> {
    const response = await apiClient.get<PaginatedResourceCollection<ExpiryAlert>>('/alerts/expiring', {
      params: { within_days: expiryWindowDays, per_page: dashboardPreviewLimit },
    })

    return response.data.data
  },

  async getExpiredAlerts(): Promise<ExpiryAlert[]> {
    const response = await apiClient.get<PaginatedResourceCollection<ExpiryAlert>>('/alerts/expired', {
      params: { per_page: dashboardPreviewLimit },
    })

    return response.data.data
  },
}
