import { productService } from '@/services/productService'
import { supplierService } from '@/services/supplierService'
import { batchService } from '@/services/batchService'
import type { SelectOption } from '@/components/ui/SearchSelect.vue'
import type { Product } from '@/types/catalog'

export function productOption(product: Product): SelectOption {
  return { id: product.id, label: product.name + ' · ' + product.sku,
    description: product.available_stock.toLocaleString() + ' ' + product.unit + ' available' }
}
export async function loadProductOptions(search: string, page: number) {
  const result = await productService.getProducts({ search, page, per_page: 25, is_active: true })
  return { options: result.data.map(productOption), hasMore: result.meta.current_page < result.meta.last_page }
}
export async function resolveProductOption(id: number) {
  return productOption(await productService.getProduct(id))
}
export async function loadSupplierOptions(search: string, page: number) {
  const result = await supplierService.getSuppliers({ search, page, per_page: 25, is_active: true })
  return { options: result.data.map((supplier) => ({ id: supplier.id, label: supplier.name })),
    hasMore: result.meta.current_page < result.meta.last_page }
}
export async function resolveSupplierOption(id: number) {
  const supplier = await supplierService.getSupplier(id)
  return { id: supplier.id, label: supplier.name }
}
export async function loadBatchOptions(search: string, page: number) {
  const result = await batchService.getBatches({ search, page, per_page: 25 })
  return { options: result.data.map((batch) => ({ id: batch.id, label: batch.batch_number,
    description: batch.product?.name })), hasMore: result.meta.current_page < result.meta.last_page }
}

export async function loadProductFilterOptions(search: string, page: number) {
  const result = await productService.getProducts({ search, page, per_page: 25 })
  return { options: result.data.map(productOption), hasMore: result.meta.current_page < result.meta.last_page }
}
export async function loadSupplierFilterOptions(search: string, page: number) {
  const result = await supplierService.getSuppliers({ search, page, per_page: 25 })
  return { options: result.data.map((supplier) => ({ id: supplier.id, label: supplier.name })),
    hasMore: result.meta.current_page < result.meta.last_page }
}
export async function resolveBatchOption(id: number) {
  const batch = await batchService.getBatch(id)
  return { id: batch.id, label: batch.batch_number, description: batch.product?.name }
}
