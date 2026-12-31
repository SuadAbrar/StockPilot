import { computed, ref } from 'vue'
import { defineStore } from 'pinia'
import { getApiErrorDetails } from '@/services/apiClient'
import { authService } from '@/services/authService'
import { useBatchStore } from '@/stores/batches'
import { useCategoryStore } from '@/stores/categories'
import { useDashboardStore } from '@/stores/dashboard'
import { useMovementStore } from '@/stores/movements'
import { useProductStore } from '@/stores/products'
import { useSupplierStore } from '@/stores/suppliers'
import { useUserStore } from '@/stores/users'
import type { AuthenticatedUser, LoginCredentials } from '@/types/auth'
import {
  hasAllPermissions,
  hasAnyPermission,
  hasPermission,
  satisfiesPermissions,
  type PermissionMode,
} from '@/utils/permissions'

export const useAuthStore = defineStore('auth', () => {
  const user = ref<AuthenticatedUser | null>(null)
  const initialized = ref(false)
  const loading = ref(false)
  const error = ref<string | null>(null)
  const fieldErrors = ref<Record<string, string[]>>({})
  const forbiddenMessage = ref<string | null>(null)

  const isAuthenticated = computed(() => Boolean(user.value?.is_active))
  const roles = computed<readonly string[]>(() => user.value?.roles ?? [])
  const permissions = computed<ReadonlySet<string>>(
    () => new Set(user.value?.permissions ?? []),
  )

  function setUser(nextUser: AuthenticatedUser): void {
    if (user.value && user.value.id !== nextUser.id) {
      clearDomainState()
    }

    user.value = nextUser
    initialized.value = true
    forbiddenMessage.value = null
  }

  function clearDomainState(): void {
    useBatchStore().reset()
    useCategoryStore().reset()
    useDashboardStore().reset()
    useMovementStore().reset()
    useProductStore().reset()
    useSupplierStore().reset()
    useUserStore().reset()
  }

  function clearAuth(): void {
    user.value = null
    initialized.value = true
    loading.value = false
    error.value = null
    fieldErrors.value = {}
    forbiddenMessage.value = null
    clearDomainState()
  }

  function clearError(): void {
    error.value = null
    fieldErrors.value = {}
  }

  function setForbiddenMessage(message: string): void {
    forbiddenMessage.value = message
  }

  function clearForbiddenMessage(): void {
    forbiddenMessage.value = null
  }

  function can(permission: string): boolean {
    return hasPermission(permissions.value, permission)
  }

  function canAny(required: readonly string[]): boolean {
    return hasAnyPermission(permissions.value, required)
  }

  function canAll(required: readonly string[]): boolean {
    return hasAllPermissions(permissions.value, required)
  }

  function satisfies(
    required: string | readonly string[],
    mode: PermissionMode = 'all',
  ): boolean {
    return satisfiesPermissions(permissions.value, required, mode)
  }

  async function fetchUser(): Promise<AuthenticatedUser | null> {
    loading.value = true
    clearError()

    try {
      const currentUser = await authService.getCurrentUser()
      setUser(currentUser)

      return currentUser
    } catch (requestError: unknown) {
      const details = getApiErrorDetails(requestError)
      user.value = null

      if (details.status !== 401) {
        error.value = details.message
      }

      return null
    } finally {
      loading.value = false
      initialized.value = true
    }
  }

  async function login(credentials: LoginCredentials): Promise<AuthenticatedUser | null> {
    loading.value = true
    clearError()

    try {
      const currentUser = await authService.login(credentials)
      setUser(currentUser)

      return currentUser
    } catch (requestError: unknown) {
      const details = getApiErrorDetails(requestError)
      user.value = null
      error.value = details.message
      fieldErrors.value = details.fields

      return null
    } finally {
      loading.value = false
      initialized.value = true
    }
  }

  async function logout(): Promise<void> {
    loading.value = true

    try {
      await authService.logout()
    } catch {
      // The local session is cleared even when the server session has already expired.
    } finally {
      clearAuth()
      clearError()
    }
  }

  return {
    user,
    initialized,
    loading,
    error,
    fieldErrors,
    forbiddenMessage,
    isAuthenticated,
    roles,
    permissions,
    setUser,
    clearAuth,
    clearError,
    setForbiddenMessage,
    clearForbiddenMessage,
    can,
    canAny,
    canAll,
    satisfies,
    fetchUser,
    login,
    logout,
  }
})
