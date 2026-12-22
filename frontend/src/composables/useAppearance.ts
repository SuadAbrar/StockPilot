import { ref } from 'vue'

export type Appearance = 'light' | 'dark' | 'system'
const appearance = ref<Appearance>('system')
let media: MediaQueryList | undefined

function applyAppearance() {
  const dark = appearance.value === 'dark' || (appearance.value === 'system' && Boolean(media?.matches))
  document.documentElement.dataset.theme = dark ? 'dark' : 'light'
}

export function initializeAppearance() {
  try {
    const saved = localStorage.getItem('stockpilot-appearance')
    if (saved === 'light' || saved === 'dark' || saved === 'system') appearance.value = saved
  } catch { /* Use the system preference when storage is unavailable. */ }
  media = window.matchMedia('(prefers-color-scheme: dark)')
  media.addEventListener('change', applyAppearance)
  applyAppearance()
}

export function useAppearance() {
  function setAppearance(value: Appearance) {
    appearance.value = value
    try { localStorage.setItem('stockpilot-appearance', value) } catch { /* Storage may be unavailable. */ }
    applyAppearance()
  }
  return { appearance, setAppearance }
}
