import test from 'node:test'
import assert from 'node:assert/strict'
import { effectScope, nextTick, ref } from 'vue'
import { pluralUnit } from '../src/utils/formatters.ts'
import { collectPages, filterKey, useTableTools } from '../src/composables/useTableTools.ts'

test('unit labels handle common pharmacy units', () => {
  assert.equal(pluralUnit('Box'), 'Boxes')
  assert.equal(pluralUnit('strip'), 'strips')
  assert.equal(pluralUnit('capsule'), 'capsules')
})

test('collects every filtered page', async () => {
  const rows = await collectPages(async (page) => ({
    data: [page],
    meta: { current_page: page, last_page: 5, per_page: 100, from: page, to: page, total: 5 },
    links: { first: null, last: null, prev: null, next: null },
  }))
  assert.deepEqual(rows, [1, 2, 3, 4, 5])
})

test('sorts the full result set and resets when filters change', async () => {
  const scope = effectScope()
  const page = ref(1)
  const search = ref('')
  const data = [{ id: 1, value: 30 }, { id: 2, value: 10 }, { id: 3, value: 20 }]
  const tools = scope.run(() => useTableTools(
    () => data.slice(0, 2),
    [{ label: 'Value', value: (row: typeof data[number]) => row.value }],
    (row) => row.id,
    { loadAll: async () => data, page: () => page.value, pageSize: () => 2, filterKey: () => search.value },
  ))!
  await tools.toggleSort(0)
  assert.deepEqual(tools.sortedRows.value.map((row) => row.value), [10, 20])
  page.value = 2
  await nextTick()
  assert.deepEqual(tools.sortedRows.value.map((row) => row.value), [30])
  search.value = 'new'
  await nextTick()
  assert.equal(tools.sortColumn.value, -1)
  scope.stop()
})

test('filter cache keys exclude pagination', () => {
  assert.equal(filterKey({ search: 'a', page: 1, per_page: 25 }), filterKey({ search: 'a', page: 2, per_page: 50 }))
})

test('printing prepares the complete filtered report', async (t) => {
  const originalWindow = Object.getOwnPropertyDescriptor(globalThis, 'window')
  let afterPrint: (() => void) | undefined
  let printed = false
  const scope = effectScope()
  const data = [{ name: 'A' }, { name: 'B' }]
  const tools = scope.run(() => useTableTools(
    () => data.slice(0, 1),
    [{ label: 'Product', value: (row: typeof data[number]) => row.name }],
    undefined,
    { loadAll: async () => data, page: () => 1, pageSize: () => 1, filterKey: () => '' },
  ))!
  Object.defineProperty(globalThis, 'window', { configurable: true, value: {
    addEventListener: (_event: string, callback: () => void) => { afterPrint = callback },
    print: () => {
      printed = true
      assert.deepEqual(tools.printRows.value, [['A'], ['B']])
    },
  } })
  t.mock.method(globalThis, 'setTimeout', () => 0)
  try {
    await tools.preparePrint()
    assert.equal(printed, true)
    afterPrint?.()
    assert.equal(tools.printRows.value, null)
  } finally {
    scope.stop()
    if (originalWindow) Object.defineProperty(globalThis, 'window', originalWindow)
    else Reflect.deleteProperty(globalThis, 'window')
  }
})
