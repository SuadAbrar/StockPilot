import { defineStore } from 'pinia'
import { ref } from 'vue'
import { getApiErrorDetails } from '@/services/apiClient'
import { categoryService } from '@/services/categoryService'
import type { Category, CategoryPayload } from '@/types/catalog'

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

  async function saveCategory(payload: CategoryPayload, id?: number): Promise<Category> {
    const category = id === undefined
      ? await categoryService.createCategory(payload)
      : await categoryService.updateCategory(id, payload)

    const index = categories.value.findIndex((item) => item.id === category.id)
    if (index === -1) {
      categories.value.push(category)
    } else {
      categories.value[index] = category
    }
    categories.value.sort((a, b) => a.name.localeCompare(b.name))
    return category
  }

  async function deleteCategory(id: number): Promise<void> {
    await categoryService.deleteCategory(id)
    categories.value = categories.value.filter((category) => category.id !== id)
  }

  function reset(): void {
    categories.value = []
    loading.value = false
    error.value = null
  }

  return { categories, loading, error, fetchCategories, saveCategory, deleteCategory, reset }
})
