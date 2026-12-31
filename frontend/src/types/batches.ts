export interface BatchProduct {
  id: number
  sku: string
  name: string
  generic_name: string | null
  unit: string
  is_active: boolean
}

export interface BatchSupplier {
  id: number
  name: string
  contact_person: string | null
  phone: string | null
  email: string | null
  address: string | null
  is_active: boolean
}

export interface InventoryBatch {
  id: number
  product_id: number
  product: BatchProduct | null
  supplier_id: number | null
  supplier: BatchSupplier | null
  batch_number: string
  expiry_date: string
  is_expired: boolean
  days_until_expiry: number
  quantity_on_hand: number
  unit_cost?: string
  currency: string
  received_at: string | null
}

export type BatchStatusFilter = '' | 'available' | 'expired' | 'depleted' | 'expiring_30' | 'expiring_60' | 'expiring_90'

export interface BatchQuery {
  search: string
  product_id?: number
  supplier_id?: number
  status?: 'available' | 'expired' | 'depleted'
  expiring_within_days?: number
  per_page: number
  page: number
}
