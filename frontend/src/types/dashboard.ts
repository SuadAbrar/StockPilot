export interface DashboardSummary {
  expiring_within_days: number
  counts: {
    active_products: number
    active_suppliers: number
    categories: number
    low_stock_products: number
    expiring_batches: number
    expired_batches: number
  }
  stock: {
    physical_quantity: number
    available_quantity: number
    expired_quantity: number
  }
  valuation: {
    currency: 'ETB'
    physical: string
    available: string
    expired: string
  } | null
}

export interface DashboardMovement {
  id: number
  batch_id: number
  type: 'in' | 'out' | 'adjustment'
  reason?: string | null
  user?: { id: number; name: string } | null
  quantity: number
  quantity_before: number
  quantity_after: number
  reference: string | null
  notes: string | null
  created_at: string | null
  batch: {
    id: number
    batch_number: string
    expiry_date: string
    product: {
      id: number
      name: string
      sku: string
    }
    supplier: {
      id: number
      name: string
    } | null
  }
}

export interface LowStockAlert {
  id: number
  name: string
  sku: string
  generic_name: string | null
  available_stock: number
  reorder_level: number
  shortage_quantity: number
}

export interface ExpiryAlert {
  id: number
  batch_number: string
  product: {
    id: number
    name: string
    sku: string
  }
  supplier: {
    id: number
    name: string
  } | null
  expiry_date: string
  is_expired: boolean
  days_until_expiry: number
  quantity_on_hand: number
}
