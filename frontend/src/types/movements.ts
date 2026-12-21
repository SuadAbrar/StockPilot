import type { InventoryBatch } from '@/types/batches'

export type MovementType = 'in' | 'out' | 'adjustment'

export interface StockMovement {
  id: number
  batch_id: number
  batch: InventoryBatch | null
  type: MovementType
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
