import assert from 'node:assert/strict'
import test from 'node:test'
import {
  movementReasonLabel,
  movementTypeLabel,
  outReasonOptions,
} from '../src/utils/movements.ts'

test('movement reason labels cover structured out and adjustment reasons', () => {
  assert.equal(movementReasonLabel('expiry'), 'Expired stock disposal')
  assert.equal(movementReasonLabel('stock_count_correction'), 'Stock count correction')
  assert.equal(movementReasonLabel('other'), 'Other')
  assert.equal(movementReasonLabel(null), null)
})

test('movement type labels surface expiry and damage out reasons', () => {
  assert.equal(movementTypeLabel('in'), 'Stock in')
  assert.equal(movementTypeLabel('adjustment'), 'Adjustment')
  assert.equal(movementTypeLabel('out'), 'Stock out')
  assert.equal(movementTypeLabel('out', 'expiry'), 'Disposed')
  assert.equal(movementTypeLabel('out', 'damage'), 'Damaged')
})

test('out reason options exclude expiry disposal and adjustment reasons', () => {
  const values = outReasonOptions.map((option) => option.value)
  assert.deepEqual(values, ['sale', 'damage', 'internal_use', 'supplier_return'])
})
