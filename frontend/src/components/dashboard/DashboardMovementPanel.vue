<script setup lang="ts">
import { RouterLink } from 'vue-router'
import type { DashboardMovement } from '@/types/dashboard'

defineProps<{
  movements: DashboardMovement[]
  loading: boolean
  error: string | null
}>()

defineEmits<{ retry: [] }>()

const movementLabel: Record<DashboardMovement['type'], string> = {
  in: 'Stock in',
  out: 'Stock out',
  adjustment: 'Adjustment',
}

function formatMovementDate(value: string | null): string {
  if (!value) return '—'

  const date = new Date(value)

  return Number.isNaN(date.getTime())
    ? '—'
    : new Intl.DateTimeFormat('en', { day: '2-digit', month: 'short' }).format(date)
}

function formatQuantity(movement: DashboardMovement): string {
  if (movement.type === 'adjustment') {
    return `${movement.quantity > 0 ? '+' : ''}${movement.quantity}`
  }

  return String(movement.quantity)
}
</script>

<template>
  <section class="panel movement-panel">
    <div class="panel-heading">
      <div><p class="panel-kicker">LATEST ACTIVITY</p><h3>Recent stock movements</h3></div>
      <RouterLink to="/movements" class="text-link">View history <span aria-hidden="true">→</span></RouterLink>
    </div>

    <div v-if="loading" class="movement-skeleton" aria-label="Loading stock movements">
      <div v-for="row in 4" :key="row" class="skeleton-row"><span></span><span></span><span></span></div>
    </div>
    <div v-else-if="error" class="panel-message panel-message--error" role="alert">
      <span>{{ error }}</span><button type="button" @click="$emit('retry')">Retry</button>
    </div>
    <div v-else-if="movements.length === 0" class="panel-message">
      <strong>No stock movements yet</strong><span>Receipts and issues will appear here after they are recorded.</span>
    </div>
    <div v-else class="table-wrap">
      <table>
        <thead><tr><th>PRODUCT</th><th>TYPE</th><th>BATCH</th><th>QUANTITY</th><th>DATE</th></tr></thead>
        <tbody>
          <tr v-for="movement in movements" :key="movement.id">
            <td><strong class="product-name">{{ movement.batch.product.name }}</strong><small>{{ movement.batch.product.sku }}</small></td>
            <td><span class="movement-type" :class="`movement-type--${movement.type}`"><i></i>{{ movementLabel[movement.type] }}</span></td>
            <td class="batch-number">{{ movement.batch.batch_number }}</td>
            <td class="movement-quantity" :class="`movement-quantity--${movement.type}`">{{ formatQuantity(movement) }}</td>
            <td class="movement-date">{{ formatMovementDate(movement.created_at) }}</td>
          </tr>
        </tbody>
      </table>
    </div>
  </section>
</template>

<style scoped>
.panel { min-width: 0; overflow: hidden; border: 1px solid #e7ede9; border-radius: 14px; background: white; box-shadow: 0 4px 18px #183c2b05; }
.panel-heading { display: flex; min-height: 78px; align-items: center; justify-content: space-between; gap: 12px; padding: 15px 19px; border-bottom: 1px solid #eff2f0; }
.panel-kicker { margin: 0 0 5px; color: #829189; font-size: 8px; font-weight: 750; letter-spacing: 1px; }
h3 { margin: 0; color: #213930; font-size: 14px; font-weight: 700; letter-spacing: -.2px; }
.text-link { flex: 0 0 auto; color: #16865b; font-size: 10px; font-weight: 650; text-decoration: none; }
.text-link:hover { color: #0f6844; }
.text-link span { padding-left: 3px; }
.table-wrap { overflow-x: auto; }
table { width: 100%; border-collapse: collapse; text-align: left; }
th { height: 37px; padding: 0 12px; color: #92a099; background: #fbfcfb; font-size: 8px; font-weight: 700; letter-spacing: .55px; white-space: nowrap; }
th:first-child, td:first-child { padding-left: 19px; }
td { height: 57px; padding: 8px 12px; border-top: 1px solid #f0f3f1; color: #53645c; font-size: 10px; white-space: nowrap; }
td:first-child { min-width: 145px; }
td:first-child strong, td:first-child small { display: block; }
.product-name { overflow: hidden; max-width: 200px; color: #283d34; font-size: 10px; font-weight: 650; text-overflow: ellipsis; }
td:first-child small { padding-top: 4px; color: #9aa59f; font-size: 9px; }
.movement-type { display: inline-flex; align-items: center; gap: 6px; }
.movement-type i { width: 6px; height: 6px; border-radius: 50%; background: #16865b; }
.movement-type--out i { background: #527caa; }
.movement-type--adjustment i { background: #bd8317; }
.batch-number { color: #75847d; font-size: 9px; }
.movement-quantity { color: #16865b; font-weight: 700; }
.movement-quantity--out { color: #426b96; }
.movement-quantity--adjustment { color: #a06d10; }
.movement-date { color: #89968f; font-size: 9px; }
.panel-message { display: grid; min-height: 148px; align-content: center; justify-items: center; gap: 6px; padding: 22px; color: #84928b; font-size: 10px; text-align: center; }
.panel-message strong { color: #41564c; font-size: 11px; }
.panel-message--error { color: #9b3333; }
.panel-message button { padding: 6px 10px; border: 1px solid #efcdca; border-radius: 7px; color: #a3332d; background: #fff7f6; font-size: 10px; }
.movement-skeleton { display: grid; padding: 15px 19px; }
.skeleton-row { display: grid; height: 49px; grid-template-columns: 1.6fr 1fr 1fr; align-items: center; gap: 15px; border-bottom: 1px solid #f0f3f1; }
.skeleton-row span { width: 70%; height: 8px; border-radius: 5px; background: linear-gradient(90deg, #f0f4f1, #e7eee9, #f0f4f1); background-size: 200% 100%; animation: shimmer 1.5s infinite; }
.skeleton-row span:nth-child(2) { width: 55%; }
.skeleton-row span:nth-child(3) { width: 75%; }
@keyframes shimmer { to { background-position: -200% 0; } }
@media (max-width: 620px) {
  .panel-heading { padding: 14px; }
  th:nth-child(3), td:nth-child(3) { display: none; }
  th:first-child, td:first-child { padding-left: 14px; }
  td { padding-right: 8px; padding-left: 8px; }
  .text-link { font-size: 9px; }
}
@media (prefers-reduced-motion: reduce) { .skeleton-row span { animation: none; } }
</style>
