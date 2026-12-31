import { ref } from 'vue'

export type Appearance = 'light' | 'dark' | 'system'

const STORAGE_KEY = 'stockpilot-appearance'
const THEME_COLORS: Record<'light' | 'dark', string> = {
  light: '#131c3f',
  dark: '#0b1120',
}
const appearance = ref<Appearance>('system')
let media: MediaQueryList | undefined
let initialized = false

function resolvedTheme(): 'light' | 'dark' {
  return appearance.value === 'dark' ||
    (appearance.value === 'system' && Boolean(media?.matches))
    ? 'dark'
    : 'light'
}

function applyAppearance(): void {
  const theme = resolvedTheme()
  document.documentElement.dataset.theme = theme

  const meta = document.querySelector<HTMLMetaElement>('meta[name="theme-color"]')
  if (meta) meta.content = THEME_COLORS[theme]
}

function handleStorage(event: StorageEvent): void {
  if (event.key !== STORAGE_KEY) return
  if (event.newValue === 'light' || event.newValue === 'dark' || event.newValue === 'system') {
    appearance.value = event.newValue
    applyAppearance()
  }
}

export function initializeAppearance(): void {
  if (initialized || typeof window === 'undefined') return
  initialized = true

  try {
    const saved = localStorage.getItem(STORAGE_KEY)
    if (saved === 'light' || saved === 'dark' || saved === 'system') appearance.value = saved
  } catch { /* Use the system preference when storage is unavailable. */ }

  media = window.matchMedia('(prefers-color-scheme: dark)')
  media.addEventListener('change', applyAppearance)
  window.addEventListener('storage', handleStorage)
  applyAppearance()
}

export function useAppearance() {
  initializeAppearance()

  function setAppearance(value: Appearance): void {
    appearance.value = value
    try { localStorage.setItem(STORAGE_KEY, value) } catch { /* Storage may be unavailable. */ }
    applyAppearance()
  }

  return { appearance, setAppearance }
}
