import { computed, nextTick, ref, shallowRef, watch } from 'vue'
import type { PaginatedResourceCollection } from '@/types/api'

export type TableColumn<T> = { label: string; value: (row: T) => string | number | boolean | null | undefined }

export async function collectPages<T>(load: (page: number, perPage: number) => Promise<PaginatedResourceCollection<T>>): Promise<T[]> {
  const first = await load(1, 100)
  const rows = [...first.data]
  for (let page = 2; page <= first.meta.last_page; page += 4) {
    const pages = Array.from({ length: Math.min(4, first.meta.last_page - page + 1) }, (_, index) => page + index)
    const results = await Promise.all(pages.map((number) => load(number, 100)))
    rows.push(...results.flatMap((result) => result.data))
  }
  return rows
}

export function filterKey(filters: object): string {
  const { page: _page, per_page: _size, ...rest } = filters as Record<string, unknown>
  return JSON.stringify(rest)
}

type TableOptions<T> = {
  loadAll: () => Promise<T[]>
  page: () => number
  pageSize: () => number
  filterKey: () => string
}

export function useTableTools<T>(getRows: () => T[], columns: TableColumn<T>[], getId?: (row: T) => number, options?: TableOptions<T>) {
  const sortColumn = ref(-1)
  const ascending = ref(true)
  const selected = ref<number[]>([])
  const busy = ref(false)
  const error = ref('')
  const allRows = shallowRef<T[] | null>(null)
  let generation = 0
  watch(() => options?.filterKey(), () => {
    generation++
    allRows.value = null
    sortColumn.value = -1
    selected.value = []
    busy.value = false
    error.value = ''
  })
  watch(() => options?.page(), () => { selected.value = [] })
  const sortedRows = computed(() => {
    const rows = [...(allRows.value ?? getRows())]
    const column = columns[sortColumn.value]
    if (!column) return getRows()
    rows.sort((a, b) => {
      const left = column.value(a) ?? ''
      const right = column.value(b) ?? ''
      const comparison = typeof left === 'number' && typeof right === 'number'
        ? left - right : String(left).localeCompare(String(right), undefined, { numeric: true })
      return ascending.value ? comparison : -comparison
    })
    if (allRows.value && options) {
      const start = (options.page() - 1) * options.pageSize()
      return rows.slice(start, start + options.pageSize())
    }
    return rows
  })
  async function getAll(): Promise<T[]> {
    if (allRows.value) return allRows.value
    if (!options) return getRows()
    const current = generation
    const rows = await options.loadAll()
    if (current !== generation) throw new Error('Filters changed')
    allRows.value = rows
    return rows
  }
  async function toggleSort(index: number) {
    if (busy.value) return
    busy.value = true
    error.value = ''
    try {
      await getAll()
      selected.value = []
      if (sortColumn.value === index) ascending.value = !ascending.value
      else { sortColumn.value = index; ascending.value = true }
    } catch {
      error.value = 'Could not sort the filtered results. Please try again.'
    } finally {
      busy.value = false
    }
  }
  const printRows = shallowRef<(string | number | boolean | null | undefined)[][] | null>(null)
  const printColumns = columns.map((column) => column.label)
  async function preparePrint() {
    if (busy.value) return
    busy.value = true
    error.value = ''
    try {
      const rows = await getAll()
      printRows.value = rows.map((row) => columns.map((column) => column.value(row)))
      await nextTick()
      const clearPrint = () => { printRows.value = null }
      window.addEventListener('afterprint', clearPrint, { once: true })
      window.print()
      setTimeout(clearPrint, 60000)
    } catch {
      error.value = 'Could not prepare the filtered report for printing.'
    } finally {
      busy.value = false
    }
  }
  function toggleRow(id: number) {
    selected.value = selected.value.includes(id) ? selected.value.filter((value) => value !== id) : [...selected.value, id]
  }
  const allSelected = computed(() => Boolean(getId && sortedRows.value.length && sortedRows.value.every((row) => selected.value.includes(getId(row)))))
  function toggleAll() {
    selected.value = allSelected.value || !getId ? [] : sortedRows.value.map(getId)
  }
  async function exportCsv(filename: string, onlySelected = false) {
    if (busy.value) return
    busy.value = true
    error.value = ''
    try {
      const rows = onlySelected && getId
        ? sortedRows.value.filter((row) => selected.value.includes(getId(row)))
        : await getAll()
      const escape = (value: unknown) => '"' + String(value ?? '').replaceAll('"', '""') + '"'
      const csv = [columns.map((column) => escape(column.label)).join(','), ...rows.map((row) => columns.map((column) => escape(column.value(row))).join(','))].join('\r\n')
      const url = URL.createObjectURL(new Blob(['\uFEFF', csv], { type: 'text/csv;charset=utf-8' }))
      const link = document.createElement('a')
      link.href = url
      link.download = filename + '.csv'
      link.click()
      setTimeout(() => URL.revokeObjectURL(url), 1000)
    } catch {
      error.value = 'Could not export the filtered results. Please try again.'
    } finally {
      busy.value = false
    }
  }
  return { sortedRows, sortColumn, ascending, toggleSort, selected, allSelected, toggleRow, toggleAll, exportCsv, busy, error, printRows, printColumns, preparePrint }
}
