<script setup lang="ts">
export type AppIconName =
  | 'dashboard'
  | 'products'
  | 'categories'
  | 'suppliers'
  | 'batches'
  | 'stock-in'
  | 'stock-out'
  | 'movements'
  | 'alerts'
  | 'reports'
  | 'menu'
  | 'close'
  | 'chevron'
  | 'search'
  | 'plus'
  | 'refresh'
  | 'check'
  | 'arrow-left'
  | 'arrow-right'
  | 'alert-triangle'
  | 'info'
  | 'trash'
  | 'edit'
  | 'bell'
  | 'sun'
  | 'moon'
  | 'monitor'
  | 'clock'
  | 'minus'
  | 'more'
  | 'user'
  | 'users'
  | 'settings'
  | 'logout'
  | 'panel-left-close'
  | 'panel-left-open'
  | 'chevron-down'
  | 'download'
  | 'printer'

withDefaults(
  defineProps<{
    name: AppIconName
    size?: number
  }>(),
  { size: 20 },
)

const paths: Record<AppIconName, string> = {
  user: 'M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2 M12 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8Z',
  more: 'M5 12h.01 M12 12h.01 M19 12h.01',
  users: 'M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2 M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8Z M22 21v-2a4 4 0 0 0-3-3.87 M16 3.13a4 4 0 0 1 0 7.75',
  settings: 'M12 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6Z M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09a1.65 1.65 0 0 0-1-1.51 1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09a1.65 1.65 0 0 0 1.51-1 1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1Z',
  logout: 'M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4 M16 17l5-5-5-5 M21 12H9',
  bell: 'M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9 M10 21h4',
  sun: 'M12 3v2 M12 19v2 M3 12h2 M19 12h2 M5.6 5.6l1.5 1.5 M16.9 16.9l1.5 1.5 M18.4 5.6l-1.5 1.5 M7.1 16.9l-1.5 1.5 M16 12a4 4 0 1 0-8 0 4 4 0 0 0 8 0Z',
  moon: 'M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79Z',
  monitor: 'M3 4h18v12H3z M8 20h8 M12 16v4',
  'panel-left-close': 'M3 5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z M9 3v18 M16 15l-3-3 3-3',
  'panel-left-open': 'M3 5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z M9 3v18 M14 9l3 3-3 3',
  'chevron-down': 'm6 9 6 6 6-6',
  download: 'M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4 M7 10l5 5 5-5 M12 15V3',
  printer: 'M6 9V2h12v7 M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2 M6 14h12v8H6z',
  clock: 'M22 12a10 10 0 1 0-20 0 10 10 0 0 0 20 0Z M12 6v6l4 2',
  minus: 'M5 12h14',
  dashboard: 'M3 3h8v8H3z M13 3h8v5h-8z M13 10h8v11h-8z M3 13h8v8H3z',
  products: 'M12 3 3.5 7.5 12 12l8.5-4.5L12 3Z M3.5 12 12 16.5l8.5-4.5 M3.5 16.5 12 21l8.5-4.5',
  categories: 'M4 4h7v7H4z M14 4h6v7h-6z M4 14h7v6H4z M14 14h6v6h-6z',
  suppliers: 'M3 21h18 M5 21V7l7-4 7 4v14 M9 21v-7h6v7 M9 9h.01 M15 9h.01',
  batches: 'M4 7h16 M6 4h12l2 3v13H4V7l2-3Z M9 11h6 M9 15h6',
  'stock-in': 'M12 4v12 M7 11l5 5 5-5 M4 20h16',
  'stock-out': 'M12 20V8 M7 13l5-5 5 5 M4 4h16',
  movements: 'M4 7h14l-3-3 M20 17H6l3 3 M18 7a6 6 0 0 1 1 8 M6 17a6 6 0 0 1-1-8',
  alerts: 'M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9 M10 21h4',
  reports: 'M5 3h10l4 4v14H5z M14 3v5h5 M8 12h8 M8 16h8',
  menu: 'M4 6h16 M4 12h16 M4 18h16',
  close: 'm6 6 12 12 M18 6 6 18',
  chevron: 'm9 18 6-6-6-6',
  search: 'M11 19a8 8 0 1 0 0-16 8 8 0 0 0 0 16Z M21 21l-4.35-4.35',
  plus: 'M12 5v14 M5 12h14',
  refresh: 'M21 12a9 9 0 1 1-2.64-6.36 M21 3v6h-6',
  check: 'M20 6 9 17l-5-5',
  'arrow-left': 'M19 12H5 M12 19l-7-7 7-7',
  'arrow-right': 'M5 12h14 M12 5l7 7-7 7',
  'alert-triangle': 'M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0Z M12 9v4 M12 17h.01',
  info: 'M12 22a10 10 0 1 0 0-20 10 10 0 0 0 0 20Z M12 16v-4 M12 8h.01',
  trash: 'M3 6h18 M8 6V4h8v2 M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6 M10 11v6 M14 11v6',
  edit: 'M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7 M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5Z',
}
</script>

<template>
  <svg
    :width="size"
    :height="size"
    viewBox="0 0 24 24"
    fill="none"
    stroke="currentColor"
    stroke-width="1.8"
    stroke-linecap="round"
    stroke-linejoin="round"
    aria-hidden="true"
  >
    <path :d="paths[name]" />
  </svg>
</template>
