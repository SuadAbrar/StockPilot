import type { InventoryBatch } from '@/types/batches'
import type { MovementReason, MovementUser, OutReason } from '@/types/movements'

export interface StockInPayload {
  product_id: number
  supplier_id: number | null
  batch_number: string
  expiry_date: string
  quantity: number
  unit_cost: number
  received_at: string | null
  reference: string | null
  notes: string | null
}

export interface StockOutPayload {
  product_id: number
  quantity: number
  reason?: OutReason
  reference: string | null
  notes: string | null
}

export interface DisposeExpiredPayload {
  batch_id: number
  quantity: number
  reference: string | null
  notes: string | null
}

export interface StockMovementResult {
  id: number
  batch_id: number
  type: 'in' | 'out' | 'adjustment'
  reason: MovementReason | null
  user?: MovementUser | null
  quantity: number
  quantity_before: number
  quantity_after: number
  reference: string | null
  notes: string | null
  created_at: string | null
  batch?: InventoryBatch
}

export interface StockInResult {
  batch: InventoryBatch
  movement: StockMovementResult
}

export interface DisposeExpiredResult {
  batch: InventoryBatch
  movement: StockMovementResult
}
