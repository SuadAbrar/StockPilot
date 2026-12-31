import { defineStore } from 'pinia'
import { reactive, ref } from 'vue'
import type { PaginationMeta } from '@/types/api'
import { getApiErrorDetails } from '@/services/apiClient'
import { productService } from '@/services/productService'
import type { Product, ProductQuery } from '@/types/catalog'

export const useProductStore = defineStore('products', () => {
  const products = ref<Product[]>([])
  const selectedProduct = ref<Product | null>(null)
  const pagination = ref<PaginationMeta | null>(null)
  const query = reactive<ProductQuery>({ search: '', per_page: 25, page: 1 })
  const loading = ref(false)
  const detailLoading = ref(false)
  const error = ref<string | null>(null)
  const detailError = ref<string | null>(null)

  async function fetchProducts(): Promise<void> {
    loading.value = true
    error.value = null

    try {
      const result = await productService.getProducts({ ...query })
      products.value = result.data
      pagination.value = result.meta
    } catch (requestError: unknown) {
      error.value = getApiErrorDetails(requestError).message
    } finally {
      loading.value = false
    }
  }

  async function fetchProduct(id: number): Promise<Product | null> {
    detailLoading.value = true
    detailError.value = null
    selectedProduct.value = null

    try {
      selectedProduct.value = await productService.getProduct(id)

      return selectedProduct.value
    } catch (requestError: unknown) {
      detailError.value = getApiErrorDetails(requestError).message

      return null
    } finally {
      detailLoading.value = false
    }
  }

  function reset(): void {
    products.value = []
    selectedProduct.value = null
    pagination.value = null
    query.search = ''
    query.per_page = 25
    query.page = 1
    loading.value = false
    detailLoading.value = false
    error.value = null
    detailError.value = null
  }

  return {
    products,
    selectedProduct,
    pagination,
    query,
    loading,
    detailLoading,
    error,
    detailError,
    fetchProducts,
    fetchProduct,
    reset,
  }
})
