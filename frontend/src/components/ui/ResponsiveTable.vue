<script setup lang="ts">
import { onMounted, onUnmounted, ref } from 'vue'

const container = ref<HTMLElement | null>(null)
const sortOptions = ref<{ index: number; label: string }[]>([])
const activeSort = ref(-1)
const descending = ref(false)
let observer: MutationObserver | undefined

function updateLabels() {
  const table = container.value?.querySelector('table')
  if (!table) return
  const headers = Array.from(table.querySelectorAll('thead th'))
  const labels = headers.map((header) => {
    const button = header.querySelector('button')
    return (button?.firstChild?.textContent ?? header.textContent ?? '').trim()
  })
  for (const row of table.querySelectorAll('tbody tr')) {
    Array.from(row.querySelectorAll('td')).forEach((cell, index) => {
      cell.dataset.label = cell.colSpan > 1 ? '' : labels[index] ?? ''
    })
  }
  sortOptions.value = headers.flatMap((header, index) => {
    const button = header.querySelector('button')
    return button ? [{ index, label: labels[index] ?? '' }] : []
  })
  activeSort.value = headers.findIndex((header) => ['ascending', 'descending'].includes(header.getAttribute('aria-sort') ?? ''))
  descending.value = headers[activeSort.value]?.getAttribute('aria-sort') === 'descending'
}
function sort(index: number) {
  container.value?.querySelectorAll('thead th')[index]?.querySelector('button')?.click()
}
onMounted(() => {
  updateLabels()
  observer = new MutationObserver(updateLabels)
  if (container.value) observer.observe(container.value, { childList: true, subtree: true, attributes: true, attributeFilter: ['aria-sort'] })
})
onUnmounted(() => observer?.disconnect())
</script>
<template>
  <div class="responsive-table">
    <div v-if="sortOptions.length" class="mobile-sort">
      <label>Sort by
        <select class="ui-select" :value="activeSort" @change="sort(Number(($event.target as HTMLSelectElement).value))">
          <option :value="-1" disabled>Choose column</option>
          <option v-for="option in sortOptions" :key="option.index" :value="option.index">{{ option.label }}</option>
        </select>
      </label>
      <button v-if="activeSort >= 0" class="btn btn--secondary btn--sm" type="button" @click="sort(activeSort)">
        {{ descending ? 'Descending' : 'Ascending' }}
      </button>
    </div>
    <div ref="container" class="table-scroll"><slot /></div>
  </div>
</template>
<style scoped>
.mobile-sort { display: none; }
@media (max-width: 720px) {
  .mobile-sort { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; padding: 10px 14px; }
  .mobile-sort label { display: flex; align-items: center; gap: 8px; color: var(--color-muted); }
  .mobile-sort select { width: auto; }
  .table-scroll { max-height: none; overflow: visible; padding: 0 12px 12px; }
  .table-scroll :deep(.data-table), .table-scroll :deep(tbody), .table-scroll :deep(tr), .table-scroll :deep(td) { display: block; width: 100%; }
  .table-scroll :deep(thead) { display: none; }
  .table-scroll :deep(tbody tr) { padding: 12px; margin-bottom: 8px; border-radius: var(--radius-lg); background: var(--color-surface-subtle); }
  .table-scroll :deep(td), .table-scroll :deep(td:first-child), .table-scroll :deep(td:last-child) {
    display: block; position: relative;
    min-height: 0; padding: 5px 0 5px 38%; border: 0; text-align: left; overflow-wrap: anywhere;
  }
  .table-scroll :deep(td[data-label]:not([data-label='']))::before { content: attr(data-label); position: absolute; left: 0; width: 35%; color: var(--color-muted); font-weight: 600; }
  .table-scroll :deep(td[data-label=""]), .table-scroll :deep(td[colspan]) { display: block; padding-left: 0; }
  .table-scroll :deep(.cell-link), .table-scroll :deep(.cell-stack), .table-scroll :deep(.product-cell), .table-scroll :deep(.supplier-cell) { min-width: 0; max-width: none; }
  .table-scroll :deep(.cell-primary), .table-scroll :deep(.cell-secondary) { white-space: normal; }
  .table-scroll :deep(.status-badge) { justify-self: start; }
}
</style>
