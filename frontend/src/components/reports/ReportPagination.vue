<script setup lang="ts">
import AppPagination from '@/components/ui/AppPagination.vue'
import type { PaginationMeta } from '@/types/api'

defineProps<{ pagination: PaginationMeta | null; loading: boolean }>()
const emit = defineEmits<{ page: [value: number]; size: [value: number] }>()
</script>

<template>
  <AppPagination
    :pagination="pagination"
    :loading="loading"
    item-label="rows"
    @page="emit('page', $event)"
    @size="emit('size', $event)"
  />
</template>
