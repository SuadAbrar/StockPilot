<script setup lang="ts">
import { computed } from 'vue'
import StatusBadge, { type StatusTone } from '@/components/ui/StatusBadge.vue'

const props = defineProps<{ availableStock: number; reorderLevel: number }>()

const status = computed<{ label: string; tone: StatusTone }>(() => {
  if (props.availableStock === 0) return { label: 'Out of stock', tone: 'danger' }
  if (props.availableStock <= props.reorderLevel) return { label: 'Low stock', tone: 'warning' }

  return { label: 'In stock', tone: 'success' }
})
</script>

<template>
  <StatusBadge :label="status.label" :tone="status.tone" />
</template>
