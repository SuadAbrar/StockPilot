import { defineStore } from 'pinia'
import { ref } from 'vue'
import { getApiErrorDetails } from '@/services/apiClient'
import { dashboardService } from '@/services/dashboardService'
import type { DashboardMovement, DashboardSummary, ExpiryAlert, LowStockAlert } from '@/types/dashboard'

type DashboardSection = 'summary' | 'movements' | 'lowStock' | 'expiring' | 'expired'
type DashboardErrors = Record<DashboardSection, string | null>

export const useDashboardStore = defineStore('dashboard', () => {
  const summary = ref<DashboardSummary | null>(null)
  const recentMovements = ref<DashboardMovement[]>([])
  const lowStockAlerts = ref<LowStockAlert[]>([])
  const expiringAlerts = ref<ExpiryAlert[]>([])
  const expiredAlerts = ref<ExpiryAlert[]>([])
  const loading = ref(false)
  const errors = ref<DashboardErrors>({
    summary: null,
    movements: null,
    lowStock: null,
    expiring: null,
    expired: null,
  })

  async function fetchDashboard(): Promise<void> {
    loading.value = true

    await Promise.all([
      loadSection('summary', dashboardService.getSummary, (value) => (summary.value = value)),
      loadSection('movements', dashboardService.getRecentMovements, (value) => (recentMovements.value = value)),
      loadSection('lowStock', dashboardService.getLowStockAlerts, (value) => (lowStockAlerts.value = value)),
      loadSection('expiring', dashboardService.getExpiringAlerts, (value) => (expiringAlerts.value = value)),
      loadSection('expired', dashboardService.getExpiredAlerts, (value) => (expiredAlerts.value = value)),
    ])

    loading.value = false
  }

  async function loadSection<T>(
    section: DashboardSection,
    request: () => Promise<T>,
    save: (value: T) => void,
  ): Promise<void> {
    errors.value[section] = null

    try {
      save(await request())
    } catch (error: unknown) {
      errors.value[section] = getApiErrorDetails(error).message
    }
  }

  function reset(): void {
    summary.value = null
    recentMovements.value = []
    lowStockAlerts.value = []
    expiringAlerts.value = []
    expiredAlerts.value = []
    loading.value = false
    errors.value = {
      summary: null,
      movements: null,
      lowStock: null,
      expiring: null,
      expired: null,
    }
  }

  return {
    summary,
    recentMovements,
    lowStockAlerts,
    expiringAlerts,
    expiredAlerts,
    loading,
    errors,
    fetchDashboard,
    reset,
  }
})
