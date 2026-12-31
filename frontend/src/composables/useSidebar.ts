import { computed, ref } from 'vue'

export type SidebarPreference = 'expanded' | 'rail'
export type SidebarMode = 'expanded' | 'rail' | 'drawer'

const STORAGE_KEY = 'stockpilot-sidebar'
const preference = ref<SidebarPreference | null>(null)
const compactViewport = ref(false)
const mobileViewport = ref(false)

let initialized = false
let compactQuery: MediaQueryList | undefined
let mobileQuery: MediaQueryList | undefined

function readPreference(): void {
  try {
    const saved = localStorage.getItem(STORAGE_KEY)
    if (saved === 'expanded' || saved === 'rail') preference.value = saved
  } catch { /* Use the viewport default when storage is unavailable. */ }
}

function syncViewport(): void {
  compactViewport.value = compactQuery?.matches ?? false
  mobileViewport.value = mobileQuery?.matches ?? false
}

export function initializeSidebar(): void {
  if (initialized || typeof window === 'undefined') return

  initialized = true
  readPreference()
  compactQuery = window.matchMedia('(min-width: 1024px) and (max-width: 1439.98px)')
  mobileQuery = window.matchMedia('(max-width: 1023.98px)')
  compactQuery.addEventListener('change', syncViewport)
  mobileQuery.addEventListener('change', syncViewport)
  syncViewport()
}

export function useSidebar() {
  initializeSidebar()

  const mode = computed<SidebarMode>(() => {
    if (mobileViewport.value) return 'drawer'
    if (preference.value) return preference.value
    return compactViewport.value ? 'rail' : 'expanded'
  })
  const expanded = computed(() => mode.value === 'expanded')
  const isMobile = computed(() => mode.value === 'drawer')

  function setPreference(value: SidebarPreference): void {
    preference.value = value
    try { localStorage.setItem(STORAGE_KEY, value) } catch { /* Storage may be unavailable. */ }
  }

  function toggle(): void {
    if (mobileViewport.value) return
    setPreference(expanded.value ? 'rail' : 'expanded')
  }

  return { mode, expanded, isMobile, preference, setPreference, toggle }
}
