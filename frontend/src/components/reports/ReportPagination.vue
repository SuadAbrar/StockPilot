<script setup lang="ts">
import { computed } from 'vue'
import type { PaginationMeta } from '@/types/api'

const props = defineProps<{ pagination: PaginationMeta | null; loading: boolean }>()
const emit = defineEmits<{ page: [value: number] }>()
const label = computed(() => props.pagination ? `Showing ${props.pagination.from ?? 0}–${props.pagination.to ?? 0} of ${props.pagination.total} rows` : '')
</script>

<template>
  <div v-if="pagination && pagination.total > 0" class="report-pagination"><span>{{ label }}</span><div><button type="button" :disabled="loading || pagination.current_page <= 1" @click="emit('page', pagination.current_page - 1)">← Previous</button><span>Page {{ pagination.current_page }} of {{ pagination.last_page }}</span><button type="button" :disabled="loading || pagination.current_page >= pagination.last_page" @click="emit('page', pagination.current_page + 1)">Next →</button></div></div>
</template>

<style scoped>
.report-pagination { display: flex; min-height: 45px; align-items: center; justify-content: space-between; gap: 9px; padding: 7px 13px; border-top: 1px solid #edf1ee; color: #8a9690; font-size: 8px; }
.report-pagination > div { display: flex; align-items: center; gap: 8px; }
.report-pagination button { padding: 5px 7px; border: 1px solid #e0e8e3; border-radius: 6px; color: #496055; background: white; font-size: 7px; }
.report-pagination button:disabled { opacity: .4; }
@media (max-width: 560px) { .report-pagination { align-items: flex-start; flex-direction: column; } .report-pagination > div { width: 100%; justify-content: space-between; } }
</style>
