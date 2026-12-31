import { defineStore } from 'pinia'
import { ref } from 'vue'
import { getApiErrorDetails } from '@/services/apiClient'
import { dashboardService } from '@/services/dashboardService'
import type { DashboardMovement, DashboardSummary, ExpiryAlert, LowStockAlert } from '@/types/dashboard'

type DashboardSection = 'summary' | 'movements' | 'lowStock' | 'expiring' | 'expired'
type DashboardErrors = Record<DashboardSection, string | null>
type DashboardAlertAccess = Partial<Record<'lowStock' | 'expiring' | 'expired', boolean>>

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

  async function fetchDashboard(access: DashboardAlertAccess = {}): Promise<void> {
    loading.value = true
    const allowLowStock = access.lowStock ?? true
    const allowExpiring = access.expiring ?? true
    const allowExpired = access.expired ?? true
    const requests: Promise<void>[] = [
      loadSection('summary', dashboardService.getSummary, (value) => (summary.value = value)),
      loadSection('movements', dashboardService.getRecentMovements, (value) => (recentMovements.value = value)),
    ]

    if (allowLowStock) {
      requests.push(loadSection('lowStock', dashboardService.getLowStockAlerts, (value) => (lowStockAlerts.value = value)))
    } else {
      lowStockAlerts.value = []
      errors.value.lowStock = null
    }

    if (allowExpiring) {
      requests.push(loadSection('expiring', dashboardService.getExpiringAlerts, (value) => (expiringAlerts.value = value)))
    } else {
      expiringAlerts.value = []
      errors.value.expiring = null
    }

    if (allowExpired) {
      requests.push(loadSection('expired', dashboardService.getExpiredAlerts, (value) => (expiredAlerts.value = value)))
    } else {
      expiredAlerts.value = []
      errors.value.expired = null
    }

    await Promise.all(requests)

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
