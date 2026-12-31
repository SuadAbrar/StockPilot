<script setup lang="ts">
import { computed, onMounted } from 'vue'
import { RouterLink } from 'vue-router'
import AppIcon, { type AppIconName } from '@/components/layout/AppIcon.vue'
import DashboardMovementPanel from '@/components/dashboard/DashboardMovementPanel.vue'
import DashboardStatCard from '@/components/dashboard/DashboardStatCard.vue'
import PageHeader from '@/components/ui/PageHeader.vue'
import StateBanner from '@/components/ui/StateBanner.vue'
import { useAuthStore } from '@/stores/auth'
import { useDashboardStore } from '@/stores/dashboard'
import { formatCurrency, formatExpiryCountdown } from '@/utils/formatters'

const auth = useAuthStore()
const dashboard = useDashboardStore()
const canViewValuation = computed(() => auth.can('reports.valuation.view'))
const canViewStockLevelsReport = computed(() => auth.can('reports.stock-levels.view'))
const canViewProducts = computed(() => auth.can('products.view'))
const canViewSuppliers = computed(() => auth.can('suppliers.view'))
const canViewCategories = computed(() => auth.can('categories.view'))
const canViewBatches = computed(() => auth.can('batches.view'))
const canViewLowStock = computed(() => auth.can('alerts.low-stock.view'))
const canViewExpiring = computed(() => auth.can('alerts.expiry.view'))
const canViewExpired = computed(() => auth.can('expired-stock.view'))
const canViewAlerts = computed(
  () => canViewLowStock.value || canViewExpiring.value || canViewExpired.value,
)
const canViewExpiryAlerts = computed(() => canViewExpiring.value || canViewExpired.value)
const canViewCatalogLinks = computed(
  () => canViewProducts.value || canViewSuppliers.value || canViewCategories.value,
)
const visibleLowStockCount = computed(
  () => (canViewLowStock.value ? (dashboard.summary?.counts.low_stock_products ?? 0) : 0),
)
const visibleExpiringCount = computed(
  () => (canViewExpiring.value ? (dashboard.summary?.counts.expiring_batches ?? 0) : 0),
)
const visibleExpiredCount = computed(
  () => (canViewExpired.value ? (dashboard.summary?.counts.expired_batches ?? 0) : 0),
)
const hasVisibleAlerts = computed(
  () => visibleLowStockCount.value + visibleExpiringCount.value + visibleExpiredCount.value > 0,
)
const hasAnyAlerts = computed(() => {
  const counts = dashboard.summary?.counts

  return Boolean(counts && (counts.low_stock_products || counts.expiring_batches || counts.expired_batches))
})

const summaryCards = computed(() => {
  const counts = dashboard.summary?.counts

  if (!counts) return []

  const stock = dashboard.summary!.stock
  const valuation = dashboard.summary!.valuation
  const cards = []

  if (valuation) {
    cards.push({ label: 'Available value', value: formatCurrency(valuation.available), note: 'Acquisition cost', icon: 'reports' as AppIconName, tone: 'forest' as const })
  }

  cards.push(
    { label: 'Available units', value: stock.available_quantity, note: 'Non-expired stock', icon: 'batches' as AppIconName, tone: 'emerald' as const },
    { label: 'Low-stock products', value: counts.low_stock_products, note: 'At or below reorder level', icon: 'alerts' as AppIconName, tone: counts.low_stock_products ? 'amber' as const : 'emerald' as const },
    { label: 'Expiring batches', value: counts.expiring_batches, note: 'Within ' + (dashboard.summary?.expiring_within_days ?? 30) + ' days', icon: 'batches' as AppIconName, tone: counts.expiring_batches ? 'amber' as const : 'emerald' as const },
  )

  return cards
})

const stockMetrics = computed(() => {
  const stock = dashboard.summary?.stock

  if (!stock) return []

  return [
    { label: 'Physical stock', value: stock.physical_quantity, note: 'All positive batches', tone: 'forest' },
    { label: 'Available stock', value: stock.available_quantity, note: 'Non-expired batches', tone: 'emerald' },
    { label: 'Expired stock', value: stock.expired_quantity, note: 'Held in expired batches', tone: 'red' },
  ]
})

const valuationMetrics = computed(() => {
  const valuation = dashboard.summary?.valuation

  if (!valuation) return []

  return [
    { label: 'Physical value', value: formatCurrency(valuation.physical), note: 'Includes expired stock' },
    { label: 'Available value', value: formatCurrency(valuation.available), note: 'Non-expired stock' },
    { label: 'Expired value', value: formatCurrency(valuation.expired), note: 'Acquisition cost' },
  ]
})

function loadDashboard(): void {
  void dashboard.fetchDashboard({
    lowStock: canViewLowStock.value,
    expiring: canViewExpiring.value,
    expired: canViewExpired.value,
  })
}

onMounted(loadDashboard)

function retryDashboard(): void {
  loadDashboard()
}
</script>

<template>
  <section class="page-stack dashboard-view">
    <PageHeader
      kicker="PHARMACY OPERATIONS"
      title="Inventory at a glance"
      subtitle="Monitor stock health, expiry risk, and the latest activity across GreenCross Pharmacy."
    >
      <template #actions>
        <button
          class="btn btn--secondary"
          type="button"
          :disabled="dashboard.loading"
          @click="retryDashboard"
        >
          <AppIcon name="refresh" :size="16" :class="{ 'refresh-spin': dashboard.loading }" />
          <span>{{ dashboard.loading ? 'Refreshing…' : 'Refresh' }}</span>
        </button>
      </template>
    </PageHeader>

    <StateBanner
      v-if="dashboard.errors.summary && !dashboard.summary"
      tone="error"
      title="Dashboard summary unavailable"
      :message="dashboard.errors.summary"
      action-label="Try again"
      @action="retryDashboard"
    />

    <div
      v-else-if="dashboard.loading && !dashboard.summary"
      class="summary-grid"
      aria-label="Loading dashboard summary"
    >
      <div v-for="card in 4" :key="card" class="stat-placeholder">
        <span class="skeleton-line" style="width: 48%"></span>
        <span class="skeleton-line" style="width: 30%; height: 24px"></span>
        <span class="skeleton-line" style="width: 65%"></span>
      </div>
    </div>

    <div v-else-if="dashboard.summary" class="summary-grid">
      <DashboardStatCard
        v-for="card in summaryCards"
        :key="card.label"
        :label="card.label"
        :value="card.value"
        :note="card.note"
        :icon="card.icon"
        :tone="card.tone"
      />
    </div>

    <section v-if="dashboard.summary && canViewAlerts" class="surface-card attention-panel">
      <div class="table-header">
        <h2 class="table-header__title">Needs attention</h2>
        <RouterLink to="/alerts" class="row-action">View alerts <AppIcon name="arrow-right" :size="14" /></RouterLink>
      </div>
      <div class="attention-list">
        <RouterLink v-if="canViewExpired && visibleExpiredCount" to="/alerts?tab=expired" class="attention-item attention-item--danger">
          <span>Expired batches with stock</span><strong>{{ visibleExpiredCount }}</strong>
        </RouterLink>
        <RouterLink v-if="canViewLowStock && visibleLowStockCount" to="/alerts?tab=low-stock" class="attention-item attention-item--warning">
          <span>Products below reorder threshold</span><strong>{{ visibleLowStockCount }}</strong>
        </RouterLink>
        <RouterLink v-if="canViewExpiring && visibleExpiringCount" to="/alerts?tab=expiring" class="attention-item attention-item--warning">
          <span>Batches expiring soon</span><strong>{{ visibleExpiringCount }}</strong>
        </RouterLink>
        <p v-if="!hasVisibleAlerts" class="attention-empty">
          {{ hasAnyAlerts ? 'No visible alert categories for your permissions.' : 'No current inventory alerts.' }}
        </p>
      </div>
    </section>
    <div v-if="dashboard.summary && canViewCatalogLinks" class="catalog-summary">
      <RouterLink v-if="canViewProducts" to="/products">{{ dashboard.summary.counts.active_products }} active products</RouterLink>
      <RouterLink v-if="canViewSuppliers" to="/suppliers">{{ dashboard.summary.counts.active_suppliers }} active suppliers</RouterLink>
      <RouterLink v-if="canViewCategories" to="/categories">{{ dashboard.summary.counts.categories }} categories</RouterLink>
    </div>

    <div class="overview-grid">
      <section class="surface-card">
        <div class="table-header">
          <div>
            <p class="section-kicker">Quantity snapshot</p>
            <h2 class="table-header__title">Stock on hand</h2>
          </div>
          <RouterLink v-if="canViewStockLevelsReport" to="/reports/stock-levels" class="row-action">
            <span>Stock report</span>
            <AppIcon name="arrow-right" :size="14" />
          </RouterLink>
        </div>

        <div v-if="dashboard.errors.summary && !dashboard.summary" class="panel-state-wrap">
          <StateBanner tone="error" :message="dashboard.errors.summary" />
        </div>
        <div v-else-if="dashboard.loading && !dashboard.summary" class="metric-skeleton">
          <span v-for="metric in 3" :key="metric" class="skeleton-line" style="height: 44px"></span>
        </div>
        <div v-else class="quantity-grid">
          <div
            v-for="metric in stockMetrics"
            :key="metric.label"
            class="quantity-cell"
            :class="`quantity-cell--${metric.tone}`"
          >
            <span class="quantity-label">
              <span class="quantity-mark" aria-hidden="true"></span>
              {{ metric.label }}
            </span>
            <strong class="tabular-nums">
              {{ metric.value.toLocaleString() }} <small>units</small>
            </strong>
            <span class="quantity-note">{{ metric.note }}</span>
          </div>
        </div>
      </section>

      <section class="surface-card">
        <div class="table-header">
          <div>
            <p class="section-kicker">Acquisition cost · ETB</p>
            <h2 class="table-header__title">Inventory valuation</h2>
          </div>
          <RouterLink
            v-if="canViewValuation && dashboard.summary?.valuation"
            to="/reports/inventory-valuation"
            class="row-action"
          >
            <span>Full report</span>
            <AppIcon name="arrow-right" :size="14" />
          </RouterLink>
        </div>

        <div v-if="dashboard.errors.summary && !dashboard.summary" class="panel-state-wrap">
          <StateBanner tone="error" :message="dashboard.errors.summary" />
        </div>
        <div v-else-if="dashboard.loading && !dashboard.summary" class="valuation-skeleton">
          <span v-for="metric in 3" :key="metric" class="skeleton-line" style="height: 22px"></span>
        </div>
        <div v-else-if="dashboard.summary?.valuation" class="valuation-list">
          <div v-for="metric in valuationMetrics" :key="metric.label" class="valuation-row">
            <div>
              <strong>{{ metric.label }}</strong>
              <small>{{ metric.note }}</small>
            </div>
            <span class="tabular-nums">{{ metric.value }}</span>
          </div>
        </div>
        <p v-else class="valuation-restricted">
          Inventory valuation is not available for your account.
        </p>
      </section>
    </div>

    <StateBanner
      v-if="dashboard.errors.summary && dashboard.summary"
      tone="warning"
      :message="`Summary refresh failed: ${dashboard.errors.summary}`"
    />

    <div class="activity-grid">
      <DashboardMovementPanel
        :movements="dashboard.recentMovements"
        :loading="dashboard.loading && dashboard.recentMovements.length === 0 && !dashboard.errors.movements"
        :error="dashboard.errors.movements"
        @retry="retryDashboard"
      />

      <aside class="alerts-column" aria-label="Inventory alerts">
        <section class="surface-card">
          <div class="table-header">
            <div>
              <p class="section-kicker">Replenishment</p>
              <h2 class="table-header__title">Low stock</h2>
            </div>
            <span
              v-if="canViewLowStock && dashboard.summary"
              class="alert-total tabular-nums"
              :class="
                dashboard.summary.counts.low_stock_products > 0
                  ? 'alert-total--amber'
                  : 'alert-total--ok'
              "
            >
              {{ dashboard.summary.counts.low_stock_products }}
            </span>
          </div>

          <div v-if="!canViewLowStock" class="alert-empty">
            Low-stock alerts are not available for your account.
          </div>
          <div
            v-else-if="dashboard.loading && dashboard.lowStockAlerts.length === 0 && !dashboard.errors.lowStock"
            class="alert-loading"
          >
            <span v-for="item in 3" :key="item" class="skeleton-line" style="height: 20px"></span>
          </div>
          <div v-else-if="dashboard.errors.lowStock" class="panel-state-wrap">
            <StateBanner
              tone="error"
              :message="dashboard.errors.lowStock"
              action-label="Retry"
              @action="retryDashboard"
            />
          </div>
          <div v-else-if="dashboard.lowStockAlerts.length === 0" class="alert-empty">
            No low-stock products.
          </div>
          <ul v-else class="alert-list">
            <li v-for="product in dashboard.lowStockAlerts" :key="product.id">
              <RouterLink :to="`/products/${product.id}`" class="alert-row-link">
                <span class="alert-icon alert-icon--amber">
                  <AppIcon name="products" :size="16" />
                </span>
                <span class="alert-copy">
                  <strong>{{ product.name }}</strong>
                  <small class="tabular-nums">
                    {{ product.available_stock.toLocaleString() }} available · reorder at
                    {{ product.reorder_level.toLocaleString() }}
                  </small>
                </span>
                <span class="shortage-pill tabular-nums">
                  −{{ product.shortage_quantity.toLocaleString() }}
                </span>
              </RouterLink>
            </li>
          </ul>

          <RouterLink v-if="canViewLowStock" to="/alerts?tab=low-stock" class="alert-footer-link">
            <span>All low-stock alerts</span>
            <AppIcon name="arrow-right" :size="14" />
          </RouterLink>
        </section>

        <section class="surface-card">
          <div class="table-header">
            <div>
              <p class="section-kicker">Expiry watch</p>
              <h2 class="table-header__title">Expiry alerts</h2>
            </div>
            <RouterLink v-if="canViewBatches" to="/batches" class="row-action">
              <span>Batches</span>
              <AppIcon name="arrow-right" :size="14" />
            </RouterLink>
          </div>

          <div v-if="!canViewExpiryAlerts" class="alert-empty">
            Expiry alerts are not available for your account.
          </div>
          <div
            v-else-if="
              dashboard.loading &&
              dashboard.expiringAlerts.length === 0 &&
              dashboard.expiredAlerts.length === 0 &&
              !dashboard.errors.expiring &&
              !dashboard.errors.expired
            "
            class="alert-loading"
          >
            <span v-for="item in 2" :key="item" class="skeleton-line" style="height: 20px"></span>
          </div>
          <div v-else-if="dashboard.errors.expiring || dashboard.errors.expired" class="panel-state-wrap">
            <StateBanner
              tone="error"
              :message="dashboard.errors.expiring ?? dashboard.errors.expired ?? ''"
              action-label="Retry"
              @action="retryDashboard"
            />
          </div>
          <div
            v-else-if="dashboard.expiringAlerts.length === 0 && dashboard.expiredAlerts.length === 0"
            class="alert-empty"
          >
            No batches with expiry concerns.
          </div>
          <ul v-else class="alert-list">
            <li v-for="batch in dashboard.expiredAlerts.slice(0, 2)" :key="`expired-${batch.id}`">
              <RouterLink :to="`/products/${batch.product.id}`" class="alert-row-link">
                <span class="alert-icon alert-icon--red">
                  <AppIcon name="batches" :size="16" />
                </span>
                <span class="alert-copy">
                  <strong>{{ batch.product.name }}</strong>
                  <small class="tabular-nums">
                    <span class="code-mono">{{ batch.batch_number }}</span> ·
                    {{ batch.quantity_on_hand.toLocaleString() }} units
                  </small>
                </span>
                <span class="expiry-status expiry-status--red">
                  {{ formatExpiryCountdown(batch.days_until_expiry, true, 'short') }}
                </span>
              </RouterLink>
            </li>
            <li v-for="batch in dashboard.expiringAlerts.slice(0, 3)" :key="`expiring-${batch.id}`">
              <RouterLink :to="`/products/${batch.product.id}`" class="alert-row-link">
                <span class="alert-icon alert-icon--amber">
                  <AppIcon name="batches" :size="16" />
                </span>
                <span class="alert-copy">
                  <strong>{{ batch.product.name }}</strong>
                  <small class="tabular-nums">
                    <span class="code-mono">{{ batch.batch_number }}</span> ·
                    {{ batch.quantity_on_hand.toLocaleString() }} units
                  </small>
                </span>
                <span class="expiry-status expiry-status--amber">
                  {{ formatExpiryCountdown(batch.days_until_expiry, false, 'short') }}
                </span>
              </RouterLink>
            </li>
          </ul>

          <RouterLink v-if="canViewExpiryAlerts" to="/alerts?tab=expiring" class="alert-footer-link">
            <span>Review expiry alerts</span>
            <AppIcon name="arrow-right" :size="14" />
          </RouterLink>
        </section>
      </aside>
    </div>
  </section>
</template>

<style scoped>
.refresh-spin {
  animation: spin 0.8s linear infinite;
}

@keyframes spin {
  to {
    transform: rotate(360deg);
  }
}

.summary-grid {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 12px;
}

.stat-placeholder {
  display: grid;
  min-height: 88px;
  align-content: center;
  gap: 10px;
  padding: 14px;
  border: 0;
  border-radius: var(--radius-lg);
  background: var(--color-white);
}

.attention-list { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 220px), 1fr)); gap: 8px; padding: 8px 16px; }
.attention-item { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 10px 12px; border: 1px solid; border-radius: var(--radius-md); text-decoration: none; font-size: var(--text-ui); }
.attention-item--danger { color: var(--status-danger-text); background: var(--status-danger-bg); border-color: var(--status-danger-border); }
.attention-item--warning { color: var(--status-warning-text); background: var(--status-warning-bg); border-color: var(--status-warning-border); }
.attention-item:hover { text-decoration: underline; }
.attention-empty { margin: 0; color: var(--color-muted); }
.catalog-summary { display: flex; flex-wrap: wrap; gap: 8px 20px; color: var(--color-muted); font-size: var(--text-ui); }
.catalog-summary a:hover { color: var(--color-emerald); text-decoration: underline; }

.overview-grid {
  display: grid;
  grid-template-columns: 1.1fr 0.9fr;
  gap: 12px;
}

.section-kicker {
  margin: 0 0 3px;
  color: var(--color-muted);
  font-size: var(--text-caption);
  font-weight: 700;
  letter-spacing: 0.06em;
}

.panel-state-wrap {
  padding: 12px 16px;
}

.quantity-grid {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  padding: 20px 10px;
}

.quantity-cell {
  display: grid;
  gap: 6px;
  padding: 0 14px;
}

.quantity-cell + .quantity-cell {
  border-left: 1px solid var(--color-line-subtle);
}

.quantity-label {
  display: inline-flex;
  align-items: center;
  gap: 7px;
  color: var(--color-muted);
  font-size: var(--text-ui);
  font-weight: 500;
}

.quantity-mark {
  width: 7px;
  height: 7px;
  flex: 0 0 7px;
  border-radius: 50%;
  background: var(--color-forest);
}

.quantity-cell--emerald .quantity-mark {
  background: var(--color-emerald);
}

.quantity-cell--red .quantity-mark {
  background: var(--status-danger-text);
}

.quantity-cell strong {
  color: var(--color-ink);
  font-size: clamp(18px, 1.7vw, 21px);
  font-weight: 700;
  letter-spacing: -0.02em;
  white-space: nowrap;
}

.quantity-cell strong small {
  color: var(--color-muted);
  font-size: var(--text-caption);
  font-weight: 500;
}

.quantity-note {
  color: var(--color-muted-soft);
  font-size: var(--text-caption);
}

.valuation-list {
  padding: 4px 16px;
}

.valuation-row {
  display: flex;
  min-height: 44px;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  border-bottom: 1px solid var(--color-line-subtle);
}

.valuation-row:last-child {
  border-bottom: 0;
}

.valuation-row div {
  display: grid;
  gap: 2px;
}

.valuation-row strong {
  color: var(--color-ink-secondary);
  font-size: var(--text-ui);
  font-weight: 600;
}

.valuation-row small {
  color: var(--color-muted);
  font-size: var(--text-caption);
}

.valuation-row > span {
  color: var(--color-ink);
  font-size: var(--text-body);
  font-weight: 700;
  white-space: nowrap;
}

.metric-skeleton,
.valuation-skeleton {
  display: grid;
  min-height: 92px;
  grid-template-columns: repeat(3, 1fr);
  align-items: center;
  gap: 12px;
  padding: 14px 16px;
}

.valuation-skeleton {
  min-height: 128px;
  grid-template-columns: 1fr;
}

.activity-grid {
  display: grid;
  grid-template-columns: minmax(0, 1.45fr) minmax(300px, 0.85fr);
  align-items: start;
  gap: 12px;
}

.alerts-column {
  display: grid;
  gap: 12px;
}

.alert-total {
  display: grid;
  min-width: 28px;
  height: 28px;
  place-items: center;
  padding: 0 8px;
  border-radius: var(--radius-md);
  font-size: var(--text-ui);
  font-weight: 700;
}

.alert-total--amber {
  color: var(--status-warning-text);
  background: var(--status-warning-bg);
}

.alert-total--ok {
  color: var(--status-success-text);
  background: var(--status-success-bg);
}

.alert-list {
  display: grid;
  margin: 0;
  padding: 4px 12px;
  list-style: none;
}

.alert-list li + li {
  border-top: 1px solid var(--color-line-subtle);
}

.alert-row-link {
  display: flex;
  min-width: 0;
  min-height: 46px;
  align-items: center;
  gap: 11px;
  padding: 8px;
  border-radius: var(--radius-md);
  text-decoration: none;
  transition: background-color 0.12s ease;
}

.alert-row-link:hover {
  background: var(--color-surface-subtle);
}

.alert-row-link:hover .alert-copy strong {
  color: var(--color-emerald);
}

.alert-icon {
  display: grid;
  width: 34px;
  height: 34px;
  flex: 0 0 34px;
  place-items: center;
  border-radius: var(--radius-md);
}

.alert-icon--amber {
  color: var(--status-warning-text);
  background: var(--status-warning-bg);
}

.alert-icon--red {
  color: var(--status-danger-text);
  background: var(--status-danger-bg);
}

.alert-copy {
  display: grid;
  min-width: 0;
  flex: 1;
  gap: 2px;
}

.alert-copy strong {
  overflow: hidden;
  color: var(--color-ink);
  font-size: var(--text-ui);
  font-weight: 600;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.alert-copy small {
  overflow: hidden;
  color: var(--color-muted);
  font-size: var(--text-caption);
  text-overflow: ellipsis;
  white-space: nowrap;
}

.shortage-pill {
  flex: 0 0 auto;
  padding: 4px 8px;
  border: 1px solid var(--status-warning-border);
  border-radius: var(--radius-sm);
  color: var(--status-warning-text);
  background: var(--status-warning-bg);
  font-size: var(--text-caption);
  font-weight: 700;
}

.expiry-status {
  flex: 0 0 auto;
  font-size: var(--text-caption);
  font-weight: 600;
  white-space: nowrap;
}

.expiry-status--amber {
  color: var(--status-warning-text);
}

.expiry-status--red {
  color: var(--status-danger-text);
}

.alert-footer-link {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 8px 16px;
  border-top: 1px solid var(--color-line-subtle);
  color: var(--color-emerald);
  font-size: var(--text-ui);
  font-weight: 600;
  text-decoration: none;
}

.alert-footer-link:hover {
  background: var(--color-surface-subtle);
}

.alert-empty,
.valuation-restricted {
  display: grid;
  min-height: 92px;
  place-items: center;
  padding: 12px;
  margin: 0;
  color: var(--color-muted);
  font-size: var(--text-ui);
  text-align: center;
}

.alert-loading {
  display: grid;
  gap: 12px;
  padding: 12px 16px;
}

@media (max-width: 1180px) {
  .overview-grid {
    grid-template-columns: 1fr;
  }
}

@media (min-width: 1101px) and (max-width: 1250px) {
  .summary-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}

@media (max-width: 960px) {
  .summary-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

  .activity-grid {
    grid-template-columns: 1fr;
  }

  .alerts-column {
    grid-template-columns: repeat(2, minmax(0, 1fr));
    align-items: start;
  }
}

@media (max-width: 640px) {
  .quantity-grid {
    grid-template-columns: 1fr;
    gap: 12px;
    padding: 12px 16px;
  }

  .quantity-cell {
    padding: 0;
  }

  .quantity-cell + .quantity-cell {
    padding-top: 14px;
    border-top: 1px solid var(--color-line-subtle);
    border-left: 0;
  }

  .alerts-column {
    grid-template-columns: 1fr;
  }
}

@media (max-width: 480px) {
  .summary-grid {
    grid-template-columns: 1fr;
  }
}

@media (prefers-reduced-motion: reduce) {
  .refresh-spin {
    animation: none;
  }
}
</style>
