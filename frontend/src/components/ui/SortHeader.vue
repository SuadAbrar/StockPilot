<script setup lang="ts">
defineProps<{ label: string; index: number; active: number; ascending: boolean; numeric?: boolean }>()
const emit = defineEmits<{ sort: [index: number] }>()
</script>
<template>
  <th scope="col" :class="{ 'num-col': numeric }" :aria-sort="active === index ? (ascending ? 'ascending' : 'descending') : 'none'">
    <button class="sort-header" type="button" @click="emit('sort', index)">
      {{ label }} <span aria-hidden="true">{{ active === index ? (ascending ? '↑' : '↓') : '↕' }}</span>
    </button>
  </th>
</template>
<style scoped>
.sort-header { display: inline-flex; align-items: center; gap: 5px; padding: 0; border: 0; color: inherit; background: transparent; font: inherit; }
.sort-header span { color: var(--color-muted); }
.sort-header:hover { color: var(--color-emerald); }
</style>
