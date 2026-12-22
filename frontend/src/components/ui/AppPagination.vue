<script setup lang="ts">
import { computed } from 'vue'
import AppIcon from '@/components/layout/AppIcon.vue'
import type { PaginationMeta } from '@/types/api'

const props = withDefaults(
  defineProps<{
    pagination: PaginationMeta | null
    loading: boolean
    itemLabel?: string
  }>(),
  {
    itemLabel: 'items',
  },
)

const emit = defineEmits<{ page: [value: number]; size: [value: number] }>()

const summaryLabel = computed(() => {
  if (!props.pagination) return ''
  const { from, to, total } = props.pagination
  return `Showing ${from ?? 0}–${to ?? 0} of ${total.toLocaleString()} ${props.itemLabel}`
})
const pageNumbers = computed(() => {
  if (!props.pagination) return []
  const { current_page: current, last_page: last } = props.pagination
  return [...new Set([1, current - 1, current, current + 1, last])]
    .filter((page) => page >= 1 && page <= last).sort((a, b) => a - b)
})

</script>

<template>
  <div v-if="pagination && pagination.total > 0" class="app-pagination">
    <span class="app-pagination__summary tabular-nums">{{ summaryLabel }}</span>
    <label class="page-size">Rows
      <select class="ui-select" :value="pagination.per_page" :disabled="loading"
        @change="emit('size', Number(($event.target as HTMLSelectElement).value))">
        <option v-if="![25, 50, 100].includes(pagination.per_page)" :value="pagination.per_page">{{ pagination.per_page }}</option>
        <option :value="25">25</option><option :value="50">50</option><option :value="100">100</option>
      </select>
    </label>
    <div class="app-pagination__controls">
      <button
        type="button"
        class="btn btn--secondary btn--sm"
        :disabled="loading || pagination.current_page <= 1"
        @click="emit('page', pagination.current_page - 1)"
      >
        <AppIcon name="arrow-left" :size="14" />
        <span>Previous</span>
      </button>
      <button v-for="page in pageNumbers" :key="page" type="button" class="btn btn--secondary btn--sm"
        :aria-current="page === pagination.current_page ? 'page' : undefined" :disabled="loading"
        @click="emit('page', page)">{{ page }}</button>
      <button
        type="button"
        class="btn btn--secondary btn--sm"
        :disabled="loading || pagination.current_page >= pagination.last_page"
        @click="emit('page', pagination.current_page + 1)"
      >
        <span>Next</span>
        <AppIcon name="arrow-right" :size="14" />
      </button>
    </div>
  </div>
</template>

<style scoped>
.app-pagination {
  display: flex;
  flex-wrap: wrap;
  min-height: 44px;
  align-items: center;
  justify-content: space-between;
  gap: 8px 12px;
  padding: 6px var(--space-panel);
  border-top: 1px solid var(--color-line-subtle);
  color: var(--color-muted);
  font-size: var(--text-ui);
}

.page-size { display: flex; align-items: center; gap: 8px; }
.page-size select { width: auto; min-height: 32px; }
.app-pagination__controls [aria-current='page'] { color: var(--status-success-text); background: var(--status-success-bg); border-color: var(--status-success-border); }
.app-pagination__controls {
  display: flex;
  align-items: center;
  flex-wrap: wrap;
  gap: 6px;
}

.app-pagination__page {
  color: var(--color-ink-secondary);
  font-weight: 500;
  white-space: nowrap;
}

@media (max-width: 600px) {
  .app-pagination {
    align-items: flex-start;
    flex-direction: column;
    padding: 12px 16px;
  }

  .app-pagination__controls {
    width: 100%;
    justify-content: space-between;
  }
}
</style>
