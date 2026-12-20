<script setup lang="ts">
import { computed } from 'vue'

const props = defineProps<{ availableStock: number; reorderLevel: number }>()

const status = computed(() => {
  if (props.availableStock === 0) return { label: 'Out of stock', tone: 'red' }
  if (props.availableStock <= props.reorderLevel) return { label: 'Low stock', tone: 'amber' }

  return { label: 'In stock', tone: 'green' }
})
</script>

<template>
  <span class="stock-badge" :class="`stock-badge--${status.tone}`"><i></i>{{ status.label }}</span>
</template>

<style scoped>
.stock-badge { display: inline-flex; align-items: center; gap: 6px; padding: 5px 8px; border-radius: 7px; font-size: 9px; font-weight: 650; white-space: nowrap; }
.stock-badge i { width: 5px; height: 5px; border-radius: 50%; background: currentColor; }
.stock-badge--green { color: #19734e; background: #eaf6ef; }
.stock-badge--amber { color: #98690d; background: #fff5df; }
.stock-badge--red { color: #b73530; background: #fff0ee; }
</style>
