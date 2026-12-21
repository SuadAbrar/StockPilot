import type { Category } from '@/types/catalog'

export interface LowStockAlert {
  id: number
  name: string
  sku: string
  generic_name: string | null
  category: Category | null
  available_stock: number
  reorder_level: number
  shortage_quantity: number
}

export interface LowStockQuery {
  search?: string
  category_id?: number
  per_page: number
  page: number
}

export interface ExpiringAlertQuery {
  within_days: number
  product_id?: number
  per_page: number
  page: number
}

export interface ExpiredAlertQuery {
  product_id?: number
  per_page: number
  page: number
}
