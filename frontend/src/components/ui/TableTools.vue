<script setup lang="ts">
import { computed } from 'vue'
import { useAuthStore } from '@/stores/auth'

defineProps<{ count: number; selectedCount?: number; printable?: boolean; busy?: boolean; error?: string }>()
const emit = defineEmits<{ export: [selected: boolean]; print: [] }>()
const auth = useAuthStore()
const canExport = computed(() => auth.can('reports.export'))
</script>
<template>
  <div class="table-tools">
    <span>Filtered results</span>
    <button v-if="canExport" type="button" class="btn btn--secondary btn--sm" :disabled="!count || busy" @click="emit('export', false)">Export CSV</button>
    <button v-if="canExport && selectedCount" type="button" class="btn btn--secondary btn--sm" :disabled="busy" @click="emit('export', true)">Export selected ({{ selectedCount }})</button>
    <button v-if="canExport && printable" type="button" class="btn btn--secondary btn--sm" :disabled="busy" @click="emit('print')">Print report</button>
    <span v-if="busy" role="status">Preparing results…</span>
    <span v-if="error" role="alert">{{ error }}</span>
  </div>
</template>
<style scoped>
.table-tools { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; padding: 10px 20px; }
.table-tools > span { color: var(--color-muted); font-size: var(--text-caption); margin-right: auto; }
</style>
