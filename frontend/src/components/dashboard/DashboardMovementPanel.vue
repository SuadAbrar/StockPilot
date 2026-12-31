<script setup lang="ts">
import { computed } from 'vue'
import ResponsiveTable from '@/components/ui/ResponsiveTable.vue'
import { RouterLink } from 'vue-router'
import AppIcon from '@/components/layout/AppIcon.vue'
import EmptyState from '@/components/ui/EmptyState.vue'
import StateBanner from '@/components/ui/StateBanner.vue'
import StatusBadge, { type StatusTone } from '@/components/ui/StatusBadge.vue'
import { formatShortDate } from '@/utils/formatters'
import { useAuthStore } from '@/stores/auth'
import type { DashboardMovement } from '@/types/dashboard'

const auth = useAuthStore()
const canViewHistory = computed(() => auth.can('stock-movements.view'))

defineProps<{
  movements: DashboardMovement[]
  loading: boolean
  error: string | null
}>()

defineEmits<{ retry: [] }>()

const movementConfig: Record<DashboardMovement['type'], { label: string; tone: StatusTone }> = {
  in: { label: 'Stock in', tone: 'success' },
  out: { label: 'Stock out', tone: 'info' },
  adjustment: { label: 'Adjustment', tone: 'neutral' },
}

function formatQuantity(movement: DashboardMovement): string {
  if (movement.type === 'adjustment') {
    return `${movement.quantity > 0 ? '+' : ''}${movement.quantity.toLocaleString()}`
  }

  return movement.quantity.toLocaleString()
}
</script>

<template>
  <section class="surface-card movement-panel">
    <div class="table-header">
      <div>
        <p class="panel-kicker">Latest activity</p>
        <h2 class="table-header__title">Recent stock movements</h2>
      </div>
      <RouterLink v-if="canViewHistory" to="/movements" class="row-action">
        <span>View history</span>
        <AppIcon name="arrow-right" :size="14" />
      </RouterLink>
    </div>

    <div v-if="loading" class="movement-skeleton" aria-label="Loading stock movements">
      <div v-for="row in 4" :key="row" class="skeleton-row">
        <span class="skeleton-line"></span>
        <span class="skeleton-line"></span>
        <span class="skeleton-line"></span>
      </div>
    </div>

    <div v-else-if="error" class="panel-state-wrap">
      <StateBanner
        tone="error"
        title="Movements unavailable"
        :message="error"
        action-label="Retry"
        @action="$emit('retry')"
      />
    </div>

    <EmptyState
      v-else-if="movements.length === 0"
      icon="movements"
      title="No stock movements yet"
      description="Receipts, issues, and adjustments will appear here after they are recorded."
    />

    <ResponsiveTable v-else>
      <table class="data-table">
        <thead>
          <tr>
            <th>Product</th>
            <th>Type</th>
            <th>Batch</th>
            <th class="num-col">Quantity</th>
            <th>Date</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="movement in movements" :key="movement.id">
            <td>
              <div class="cell-stack">
                <strong class="cell-primary product-name">{{ movement.batch.product.name }}</strong>
                <span class="cell-secondary code-mono">{{ movement.batch.product.sku }}</span>
              </div>
            </td>
            <td>
              <StatusBadge
                :label="movementConfig[movement.type].label"
                :tone="movementConfig[movement.type].tone"
              />
            </td>
            <td>
              <span class="code-mono batch-number">{{ movement.batch.batch_number }}</span>
            </td>
            <td class="num-col">
              <strong
                class="movement-quantity tabular-nums"
                :class="`movement-quantity--${movement.type}`"
              >
                {{ formatQuantity(movement) }}
              </strong>
            </td>
            <td class="movement-date tabular-nums">{{ formatShortDate(movement.created_at) }}</td>
          </tr>
        </tbody>
      </table>
        </ResponsiveTable>
  </section>
</template>

<style scoped>
.panel-kicker {
  margin: 0 0 3px;
  color: var(--color-emerald);
  font-size: var(--text-caption);
  font-weight: 700;
  letter-spacing: 0.06em;
}

.product-name {
  overflow: hidden;
  max-width: 240px;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.batch-number {
  color: var(--color-ink-secondary);
  font-size: var(--text-caption);
  font-weight: 500;
}

.movement-quantity {
  font-size: var(--text-body);
  font-weight: 700;
}

.movement-quantity--in {
  color: var(--status-success-text);
}

.movement-quantity--out {
  color: var(--status-info-text);
}

.movement-quantity--adjustment {
  color: var(--status-neutral-text);
}

.movement-date {
  color: var(--color-muted);
  white-space: nowrap;
}

.panel-state-wrap {
  padding: 14px 16px;
}

.movement-skeleton {
  display: grid;
  padding: 8px 16px;
}

.skeleton-row {
  display: grid;
  height: 44px;
  grid-template-columns: 1.6fr 1fr 1fr;
  align-items: center;
  gap: 12px;
  border-bottom: 1px solid var(--color-line-subtle);
}

.skeleton-row:last-child {
  border-bottom: 0;
}

@media (max-width: 620px) {
  th:nth-child(3),
  td:nth-child(3) {
    display: none;
  }
}
</style>
