<script setup lang="ts">
defineProps<{ count: number; selectedCount?: number; printable?: boolean; busy?: boolean; error?: string }>()
const emit = defineEmits<{ export: [selected: boolean]; print: [] }>()
</script>
<template>
  <div class="table-tools">
    <span>Filtered results</span>
    <button type="button" class="btn btn--secondary btn--sm" :disabled="!count || busy" @click="emit('export', false)">Export CSV</button>
    <button v-if="selectedCount" type="button" class="btn btn--secondary btn--sm" :disabled="busy" @click="emit('export', true)">Export selected ({{ selectedCount }})</button>
    <button v-if="printable" type="button" class="btn btn--secondary btn--sm"  :disabled="busy" @click="emit('print')">Print report</button>
    <span v-if="busy" role="status">Preparing results…</span>
    <span v-if="error" role="alert">{{ error }}</span>
  </div>
</template>
<style scoped>
.table-tools { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; padding: 10px 20px; }
.table-tools > span { color: var(--color-muted); font-size: var(--text-caption); margin-right: auto; }
</style>
