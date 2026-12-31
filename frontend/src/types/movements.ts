import type { InventoryBatch } from '@/types/batches'

export type MovementType = 'in' | 'out' | 'adjustment'

export type OutReason = 'sale' | 'damage' | 'expiry' | 'internal_use' | 'supplier_return'
export type AdjustmentReason = 'stock_count_correction' | 'recording_error' | 'other'
export type MovementReason = OutReason | AdjustmentReason

export interface MovementUser {
  id: number
  name: string
}

export interface StockMovement {
  id: number
  batch_id: number
  batch: InventoryBatch | null
  type: MovementType
  reason: MovementReason | null
  user: MovementUser | null
  quantity: number
  quantity_before: number
  quantity_after: number
  reference: string | null
  notes: string | null
  created_at: string | null
}

export interface MovementQuery {
  product_id?: number
  batch_id?: number
  type?: MovementType
  from_date?: string
  to_date?: string
  per_page: number
  page: number
}
