import { defineStore } from 'pinia'
import { reactive, ref } from 'vue'
import { getApiErrorDetails } from '@/services/apiClient'
import { userService } from '@/services/userService'
import type { PaginationMeta } from '@/types/api'
import type { ManagedUser, UserPayload, UserQuery } from '@/types/users'

export const useUserStore = defineStore('users', () => {
  const users = ref<ManagedUser[]>([])
  const pagination = ref<PaginationMeta | null>(null)
  const query = reactive<UserQuery>({
    search: '',
    role: undefined,
    is_active: undefined,
    per_page: 25,
    page: 1,
  })
  const loading = ref(false)
  const error = ref<string | null>(null)

  async function fetchUsers(): Promise<void> {
    loading.value = true
    error.value = null

    try {
      const result = await userService.getUsers({ ...query })
      users.value = result.data
      pagination.value = result.meta
    } catch (requestError: unknown) {
      error.value = getApiErrorDetails(requestError).message
    } finally {
      loading.value = false
    }
  }

  async function createUser(payload: UserPayload): Promise<ManagedUser> {
    const user = await userService.createUser(payload)
    await fetchUsers()

    return user
  }

  async function saveUser(id: number, payload: UserPayload): Promise<ManagedUser> {
    const user = await userService.updateUser(id, payload)
    await fetchUsers()

    return user
  }

  function reset(): void {
    users.value = []
    pagination.value = null
    query.search = ''
    query.role = undefined
    query.is_active = undefined
    query.per_page = 25
    query.page = 1
    loading.value = false
    error.value = null
  }

  return { users, pagination, query, loading, error, fetchUsers, createUser, saveUser, reset }
})
