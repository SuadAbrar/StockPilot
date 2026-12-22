import test from 'node:test'
import assert from 'node:assert/strict'
import { getCategorySummary, getVisibleCategories, normalizeCategorySort, normalizeCategoryUsage } from '../src/utils/categoryDirectory.ts'
import type { Category } from '../src/types/catalog.ts'

const categories: Category[] = [
  { id: 1, name: 'Antibiotics', description: 'Bacterial infections', products_count: 3, created_at: '2026-01-01T00:00:00Z' },
  { id: 2, name: 'Antacids', description: 'Stomach acid relief', products_count: 0, created_at: '2026-03-01T00:00:00Z' },
  { id: 3, name: 'Analgesics', description: null, products_count: 3, created_at: '2026-02-01T00:00:00Z' },
]
const defaults = { search: '', usage: 'all', sort: 'name-asc' }

test('summarizes the full directory without treating unknown counts as empty', () => {
  assert.deepEqual(getCategorySummary([...categories, { id: 4, name: 'Other', description: null }]), {
    total: 4, withProducts: 2, empty: 1,
  })
})

test('searches names and descriptions without case or surrounding whitespace', () => {
  assert.deepEqual(getVisibleCategories(categories, { ...defaults, search: '  ACID  ' }).map((c) => c.id), [2])
  assert.deepEqual(getVisibleCategories(categories, { ...defaults, search: 'ANALGES' }).map((c) => c.id), [3])
  assert.deepEqual(getVisibleCategories(categories, { ...defaults, search: 'missing' }), [])
})

test('combines search with product availability filters', () => {
  assert.deepEqual(getVisibleCategories(categories, { ...defaults, usage: 'with-products' }).map((c) => c.id), [3, 1])
  assert.deepEqual(getVisibleCategories(categories, { ...defaults, usage: 'empty' }).map((c) => c.id), [2])
  assert.deepEqual(getVisibleCategories(categories, { ...defaults, usage: 'empty', search: 'antibiotics' }), [])
})

test('sorts by name, product count, and creation date without mutating the directory', () => {
  const ids = (sort: string) => getVisibleCategories(categories, { ...defaults, sort }).map((c) => c.id)
  assert.deepEqual(ids('name-asc'), [3, 2, 1])
  assert.deepEqual(ids('name-desc'), [1, 2, 3])
  assert.deepEqual(ids('count-desc'), [3, 1, 2])
  assert.deepEqual(ids('count-asc'), [2, 3, 1])
  assert.deepEqual(ids('newest'), [2, 3, 1])
  assert.deepEqual(categories.map((c) => c.id), [1, 2, 3])
})

test('falls back to defaults for unrecognized URL filter values', () => {
  assert.equal(normalizeCategoryUsage('invalid'), 'all')
  assert.equal(normalizeCategorySort('invalid'), 'name-asc')
  assert.deepEqual(
    getVisibleCategories(categories, { search: '', usage: 'invalid', sort: 'invalid' }).map((c) => c.id),
    [3, 2, 1],
  )
})
