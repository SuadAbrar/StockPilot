import type { MovementReason, MovementType } from '@/types/movements'

const reasonLabels: Record<MovementReason, string> = {
  sale: 'Sale / dispensing',
  damage: 'Damage',
  expiry: 'Expired stock disposal',
  internal_use: 'Internal use',
  supplier_return: 'Supplier return',
  stock_count_correction: 'Stock count correction',
  recording_error: 'Recording error',
  other: 'Other',
}

export const outReasonOptions: readonly { value: MovementReason; label: string }[] = [
  { value: 'sale', label: reasonLabels.sale },
  { value: 'damage', label: reasonLabels.damage },
  { value: 'internal_use', label: reasonLabels.internal_use },
  { value: 'supplier_return', label: reasonLabels.supplier_return },
]

export function movementReasonLabel(reason: MovementReason | null | undefined): string | null {
  if (!reason) return null

  return reasonLabels[reason] ?? reason
}

export function movementTypeLabel(type: MovementType, reason: MovementReason | null = null): string {
  if (type === 'in') return 'Stock in'
  if (type === 'adjustment') return 'Adjustment'
  if (reason === 'expiry') return 'Disposed'
  if (reason === 'damage') return 'Damaged'
  return 'Stock out'
}
