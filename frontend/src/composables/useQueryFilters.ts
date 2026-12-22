import { nextTick, onBeforeUnmount, watch } from 'vue'
import { useRoute, useRouter, type LocationQuery, type LocationQueryRaw } from 'vue-router'

export function useQueryFilters<T extends object>(filters: T, reload: () => void, extraKeys: string[] = []) {
  const route = useRoute()
  const router = useRouter()
  const defaults = { ...Object.fromEntries(extraKeys.map((key) => [key, undefined])), ...filters } as Record<string, unknown>
  const state = filters as Record<string, unknown>
  const keys = Object.keys(defaults)
  let hydrating = false
  let timer: ReturnType<typeof setTimeout> | undefined
  let lastWritten = ''
  function read(query: LocationQuery) {
    hydrating = true
    for (const key of keys) {
      const raw = query[key]
      const value = typeof raw === 'string' ? raw : undefined
      const initial = defaults[key]
      if (value === undefined) state[key] = initial
      else if (typeof initial === 'number' || key.endsWith('_id')) {
        const number = Number(value)
        state[key] = Number.isFinite(number) && number > 0 ? number : initial
      } else if (typeof initial === 'boolean' || key === 'is_active') {
        state[key] = value === 'true' ? true : value === 'false' ? false : initial
      } else state[key] = value
    }
    hydrating = false
  }
  function encode(): LocationQueryRaw {
    const result: LocationQueryRaw = {}
    for (const key of keys) {
      const value = state[key]
      if (value !== undefined && value !== null && value !== '' && value !== defaults[key]) result[key] = String(value)
    }
    return result
  }
  function signature(query: LocationQueryRaw) {
    return JSON.stringify(Object.entries(query).sort(([a], [b]) => a.localeCompare(b)))
  }
  function filterSignature() {
    return JSON.stringify(keys.filter((key) => key !== 'page' && key !== 'per_page').map((key) => state[key]))
  }
  read(route.query)
  let previousFilters = filterSignature()
  watch(filters, () => {
    if (hydrating) return
    clearTimeout(timer)
    timer = setTimeout(() => {
      const current = filterSignature()
      if (current !== previousFilters && 'page' in state) {
        hydrating = true
        state.page = 1
        hydrating = false
      }
      previousFilters = current
      const query = encode()
      lastWritten = signature(query)
      if (lastWritten !== signature(route.query)) void router.replace({ query })
      reload()
    }, 250)
  }, { deep: true, flush: 'sync' })
  watch(() => route.query, (query) => {
    if (signature(query) === lastWritten) return
    clearTimeout(timer)
    read(query)
    previousFilters = filterSignature()
    reload()
  })
  onBeforeUnmount(() => clearTimeout(timer))
  return { flush: () => nextTick() }
}
