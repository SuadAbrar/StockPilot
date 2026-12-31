export interface Category {
  id: number
  name: string
  description: string | null
  products_count?: number
  created_at?: string | null
  updated_at?: string | null
}

export interface CategoryPayload {
  name: string
  description: string | null
}

export interface Product {
  id: number
  category_id: number
  category: Category | null
  sku: string
  name: string
  generic_name: string | null
  unit: string
  selling_price: string
  currency: string
  reorder_level: number
  is_active: boolean
  physical_stock: number
  available_stock: number
  expired_stock: number
  created_at: string | null
  updated_at: string | null
}

export interface ProductPayload {
  category_id: number
  sku: string
  name: string
  generic_name: string | null
  unit: string
  selling_price: number
  reorder_level: number
  is_active?: boolean
}

export interface ProductQuery {
  search: string
  category_id?: number
  is_active?: boolean
  per_page: number
  page: number
}

export interface ProductBatch {
  id: number
  product_id: number
  supplier_id: number | null
  batch_number: string
  expiry_date: string
  is_expired: boolean
  days_until_expiry: number
  quantity_on_hand: number
  unit_cost?: string
  received_at: string
  supplier: {
    id: number
    name: string
  } | null
}
