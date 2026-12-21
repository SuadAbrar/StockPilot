import { ref } from 'vue'
import { getApiErrorDetails } from '@/services/apiClient'
import { productService } from '@/services/productService'
import { supplierService } from '@/services/supplierService'
import type { Product } from '@/types/catalog'
import type { Supplier } from '@/types/suppliers'

export function useStockCatalog(includeSuppliers = false) {
  const products = ref<Product[]>([])
  const suppliers = ref<Supplier[]>([])
  const loading = ref(false)
  const error = ref<string | null>(null)
  const supplierError = ref<string | null>(null)

  async function load(): Promise<void> {
    loading.value = true
    error.value = null
    supplierError.value = null

    try {
      const productResult = await productService.getProducts({ search: '', is_active: true, per_page: 100, page: 1 })
      products.value = productResult.data
      if (includeSuppliers) {
        try {
          suppliers.value = (await supplierService.getSuppliers({ search: '', is_active: true, per_page: 100, page: 1 })).data
        } catch (requestError: unknown) {
          supplierError.value = getApiErrorDetails(requestError).message
        }
      }
    } catch (requestError: unknown) {
      error.value = getApiErrorDetails(requestError).message
    } finally {
      loading.value = false
    }
  }

  return { products, suppliers, loading, error, supplierError, load }
}
