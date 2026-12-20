import { defineStore } from 'pinia'
import { ref } from 'vue'
import { getApiErrorDetails } from '@/services/apiClient'
import { categoryService } from '@/services/categoryService'
import type { Category } from '@/types/catalog'

export const useCategoryStore = defineStore('categories', () => {
  const categories = ref<Category[]>([])
  const loading = ref(false)
  const error = ref<string | null>(null)

  async function fetchCategories(): Promise<void> {
    loading.value = true
    error.value = null

    try {
      categories.value = await categoryService.getCategories()
    } catch (requestError: unknown) {
      error.value = getApiErrorDetails(requestError).message
    } finally {
      loading.value = false
    }
  }

  return { categories, loading, error, fetchCategories }
})
