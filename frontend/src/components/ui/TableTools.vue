<script setup lang="ts">
import { computed } from 'vue'
import AppIcon from '@/components/layout/AppIcon.vue'
import { useAuthStore } from '@/stores/auth'

defineProps<{ count: number; selectedCount?: number; printable?: boolean; busy?: boolean; error?: string }>()
const emit = defineEmits<{ export: [selected: boolean]; print: [] }>()
const auth = useAuthStore()
const canExport = computed(() => auth.can('reports.export'))
</script>
<template>
  <div class="table-tools">
    <span>Filtered results</span>
    <button v-if="canExport" type="button" class="btn btn--secondary btn--sm" :disabled="!count || busy" @click="emit('export', false)">
      <AppIcon name="download" :size="14" /><span>Export CSV</span>
    </button>
    <button v-if="canExport && selectedCount" type="button" class="btn btn--secondary btn--sm" :disabled="busy" @click="emit('export', true)">
      <AppIcon name="download" :size="14" /><span>Export selected ({{ selectedCount }})</span>
    </button>
    <button v-if="canExport && printable" type="button" class="btn btn--secondary btn--sm" :disabled="busy" @click="emit('print')">
      <AppIcon name="printer" :size="14" /><span>Print report</span>
    </button>
    <span v-if="busy" role="status">Preparing results…</span>
    <span v-if="error" role="alert">{{ error }}</span>
  </div>
</template>
<style scoped>
.table-tools { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; padding: 10px 20px; }
.table-tools > span { color: var(--color-muted); font-size: var(--text-caption); margin-right: auto; }
</style>
