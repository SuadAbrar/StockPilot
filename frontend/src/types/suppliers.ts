import type { Product } from '@/types/catalog'

export interface Supplier {
  id: number
  name: string
  contact_person: string | null
  phone: string | null
  email: string | null
  address: string | null
  is_active: boolean
  created_at: string | null
  updated_at: string | null
}

export interface SupplierPayload {
  name: string
  contact_person: string | null
  phone: string | null
  email: string | null
  address: string | null
  is_active?: boolean
}

export interface SupplierQuery {
  search: string
  is_active?: boolean
  per_page: number
  page: number
}

export interface SupplierBatch {
  id: number
  product_id: number
  product: Product | null
  supplier_id: number | null
  batch_number: string
  expiry_date: string
  is_expired: boolean
  days_until_expiry: number
  quantity_on_hand: number
  unit_cost?: string
  received_at: string | null
}
