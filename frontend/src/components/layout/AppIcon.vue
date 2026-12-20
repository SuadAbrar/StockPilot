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

withDefaults(
  defineProps<{
    name: AppIconName
    size?: number
  }>(),
  { size: 20 },
)

const paths: Record<string, string> = {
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
}
</script>

<template>
  <svg
    :width="size"
    :height="size"
    viewBox="0 0 24 24"
    fill="none"
    stroke="currentColor"
    stroke-width="1.7"
    stroke-linecap="round"
    stroke-linejoin="round"
    aria-hidden="true"
  >
    <path :d="paths[name]" />
  </svg>
</template>
