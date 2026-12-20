<script setup lang="ts">
import { computed, onMounted } from 'vue'
import { RouterLink } from 'vue-router'
import AppIcon from '@/components/layout/AppIcon.vue'
import DashboardMovementPanel from '@/components/dashboard/DashboardMovementPanel.vue'
import DashboardStatCard from '@/components/dashboard/DashboardStatCard.vue'
import { useDashboardStore } from '@/stores/dashboard'
import type { AppIconName } from '@/components/layout/AppIcon.vue'
import type { ExpiryAlert } from '@/types/dashboard'

const dashboard = useDashboardStore()

const summaryCards = computed(() => {
  const counts = dashboard.summary?.counts

  if (!counts) return []

  return [
    { label: 'Active products', value: counts.active_products, note: 'In the product catalog', icon: 'products' as AppIconName, tone: 'forest' as const },
    { label: 'Active suppliers', value: counts.active_suppliers, note: 'Ready to supply stock', icon: 'suppliers' as AppIconName, tone: 'emerald' as const },
    { label: 'Categories', value: counts.categories, note: 'Medicine groups', icon: 'categories' as AppIconName, tone: 'forest' as const },
    { label: 'Low-stock products', value: counts.low_stock_products, note: 'At or below reorder level', icon: 'alerts' as AppIconName, tone: counts.low_stock_products > 0 ? 'amber' as const : 'emerald' as const },
    { label: 'Expiring batches', value: counts.expiring_batches, note: `Within ${dashboard.summary?.expiring_within_days ?? 30} days`, icon: 'batches' as AppIconName, tone: counts.expiring_batches > 0 ? 'amber' as const : 'emerald' as const },
    { label: 'Expired batches', value: counts.expired_batches, note: 'With remaining stock', icon: 'batches' as AppIconName, tone: counts.expired_batches > 0 ? 'red' as const : 'emerald' as const },
  ]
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

const pageDate = new Intl.DateTimeFormat('en', {
  weekday: 'long',
  day: 'numeric',
  month: 'long',
}).format(new Date())

onMounted(() => {
  void dashboard.fetchDashboard()
})

function formatCurrency(amount: string): string {
  return new Intl.NumberFormat('en-ET', {
    style: 'currency',
    currency: 'ETB',
    maximumFractionDigits: 2,
  }).format(Number(amount))
}

function expiryLabel(batch: ExpiryAlert, expired = false): string {
  if (expired) {
    const days = Math.abs(batch.days_until_expiry)
    return `${days} day${days === 1 ? '' : 's'} overdue`
  }

  if (batch.days_until_expiry === 0) return 'Expires today'

  return `In ${batch.days_until_expiry} day${batch.days_until_expiry === 1 ? '' : 's'}`
}

function retryDashboard(): void {
  void dashboard.fetchDashboard()
}
</script>

<template>
  <section class="dashboard-view">
    <div class="dashboard-heading">
      <div>
        <p class="dashboard-eyebrow">PHARMACY OPERATIONS</p>
        <h2>Inventory at a glance</h2>
        <p class="dashboard-subtitle">Monitor stock health, expiry risk, and the latest activity across GreenCross Pharmacy.</p>
      </div>
      <div class="heading-actions">
        <span class="today-chip"><span></span>{{ pageDate }}</span>
        <button class="refresh-button" type="button" :disabled="dashboard.loading" @click="retryDashboard">
          <span :class="{ 'refresh-spin': dashboard.loading }">↻</span> Refresh
        </button>
      </div>
    </div>

    <div v-if="dashboard.errors.summary && !dashboard.summary" class="summary-error" role="alert">
      <div><strong>Dashboard summary unavailable</strong><span>{{ dashboard.errors.summary }}</span></div>
      <button type="button" @click="retryDashboard">Try again</button>
    </div>
    <div v-else-if="dashboard.loading && !dashboard.summary" class="summary-grid" aria-label="Loading dashboard summary">
      <div v-for="card in 6" :key="card" class="stat-placeholder"><span></span><span></span><span></span></div>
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

    <div class="overview-grid">
      <section class="overview-panel stock-panel">
        <div class="section-heading">
          <div><p class="section-kicker">QUANTITY SNAPSHOT</p><h3>Stock on hand</h3></div>
          <RouterLink to="/reports/stock-levels" class="panel-link">Stock report <span>→</span></RouterLink>
        </div>
        <div v-if="dashboard.errors.summary && !dashboard.summary" class="small-error">{{ dashboard.errors.summary }}</div>
        <div v-else-if="dashboard.loading && !dashboard.summary" class="metric-skeleton"><span v-for="metric in 3" :key="metric"></span></div>
        <div v-else class="quantity-grid">
          <div v-for="metric in stockMetrics" :key="metric.label" class="quantity-cell" :class="`quantity-cell--${metric.tone}`">
            <span class="quantity-mark"></span>
            <span class="quantity-label">{{ metric.label }}</span>
            <strong>{{ metric.value.toLocaleString() }} <small>units</small></strong>
            <span class="quantity-note">{{ metric.note }}</span>
          </div>
        </div>
      </section>

      <section class="overview-panel valuation-panel">
        <div class="section-heading">
          <div><p class="section-kicker">ACQUISITION COST · ETB</p><h3>Inventory valuation</h3></div>
          <RouterLink to="/reports/inventory-valuation" class="panel-link">Full report <span>→</span></RouterLink>
        </div>
        <div v-if="dashboard.errors.summary && !dashboard.summary" class="small-error">{{ dashboard.errors.summary }}</div>
        <div v-else-if="dashboard.loading && !dashboard.summary" class="valuation-skeleton"><span v-for="metric in 3" :key="metric"></span></div>
        <div v-else class="valuation-list">
          <div v-for="metric in valuationMetrics" :key="metric.label" class="valuation-row">
            <div><strong>{{ metric.label }}</strong><small>{{ metric.note }}</small></div>
            <span>{{ metric.value }}</span>
          </div>
        </div>
      </section>
    </div>

    <div v-if="dashboard.errors.summary && dashboard.summary" class="inline-warning" role="status">
      Summary refresh failed: {{ dashboard.errors.summary }}
    </div>

    <div class="activity-grid">
      <DashboardMovementPanel
        :movements="dashboard.recentMovements"
        :loading="dashboard.loading && dashboard.recentMovements.length === 0 && !dashboard.errors.movements"
        :error="dashboard.errors.movements"
        @retry="retryDashboard"
      />

      <aside class="alerts-column" aria-label="Inventory alerts">
        <section class="alert-panel">
          <div class="alert-heading">
            <div><p class="section-kicker">REPLENISHMENT</p><h3>Low stock</h3></div>
            <span v-if="dashboard.summary" class="alert-total alert-total--amber">{{ dashboard.summary.counts.low_stock_products }}</span>
          </div>
          <div v-if="dashboard.loading && dashboard.lowStockAlerts.length === 0 && !dashboard.errors.lowStock" class="alert-loading"><span v-for="item in 3" :key="item"></span></div>
          <div v-else-if="dashboard.errors.lowStock" class="alert-state alert-state--error" role="alert">
            <span>{{ dashboard.errors.lowStock }}</span><button type="button" @click="retryDashboard">Retry</button>
          </div>
          <div v-else-if="dashboard.lowStockAlerts.length === 0" class="alert-state">No low-stock products.</div>
          <ul v-else class="alert-list">
            <li v-for="product in dashboard.lowStockAlerts" :key="product.id">
              <span class="alert-icon alert-icon--amber"><AppIcon name="products" :size="15" /></span>
              <span class="alert-copy"><strong>{{ product.name }}</strong><small>{{ product.available_stock }} available · reorder at {{ product.reorder_level }}</small></span>
              <span class="shortage-pill">−{{ product.shortage_quantity }}</span>
            </li>
          </ul>
          <RouterLink to="/alerts" class="alert-footer-link">All low-stock alerts <span>→</span></RouterLink>
        </section>

        <section class="alert-panel expiry-panel">
          <div class="alert-heading">
            <div><p class="section-kicker">EXPIRY WATCH</p><h3>Expiry alerts</h3></div>
            <RouterLink to="/batches" class="panel-link">Batches <span>→</span></RouterLink>
          </div>
          <div v-if="dashboard.loading && dashboard.expiringAlerts.length === 0 && dashboard.expiredAlerts.length === 0 && !dashboard.errors.expiring && !dashboard.errors.expired" class="alert-loading"><span v-for="item in 2" :key="item"></span></div>
          <div v-else-if="dashboard.errors.expiring || dashboard.errors.expired" class="alert-state alert-state--error" role="alert">
            <span>{{ dashboard.errors.expiring ?? dashboard.errors.expired }}</span><button type="button" @click="retryDashboard">Retry</button>
          </div>
          <div v-else-if="dashboard.expiringAlerts.length === 0 && dashboard.expiredAlerts.length === 0" class="alert-state">No batches with expiry concerns.</div>
          <ul v-else class="alert-list alert-list--expiry">
            <li v-for="batch in dashboard.expiredAlerts.slice(0, 2)" :key="`expired-${batch.id}`">
              <span class="alert-icon alert-icon--red"><AppIcon name="batches" :size="15" /></span>
              <span class="alert-copy"><strong>{{ batch.product.name }}</strong><small>{{ batch.batch_number }} · {{ batch.quantity_on_hand }} units</small></span>
              <span class="expiry-status expiry-status--red">{{ expiryLabel(batch, true) }}</span>
            </li>
            <li v-for="batch in dashboard.expiringAlerts.slice(0, 3)" :key="`expiring-${batch.id}`">
              <span class="alert-icon alert-icon--amber"><AppIcon name="batches" :size="15" /></span>
              <span class="alert-copy"><strong>{{ batch.product.name }}</strong><small>{{ batch.batch_number }} · {{ batch.quantity_on_hand }} units</small></span>
              <span class="expiry-status expiry-status--amber">{{ expiryLabel(batch) }}</span>
            </li>
          </ul>
          <RouterLink to="/alerts" class="alert-footer-link">Review expiry alerts <span>→</span></RouterLink>
        </section>
      </aside>
    </div>
  </section>
</template>

<style scoped>
.dashboard-view { display: grid; max-width: 1420px; gap: 20px; margin: 0 auto; }
.dashboard-heading { display: flex; align-items: flex-end; justify-content: space-between; gap: 18px; padding: 1px 0 2px; }
.dashboard-eyebrow, .section-kicker { margin: 0 0 6px; color: #16865b; font-size: 8px; font-weight: 750; letter-spacing: 1.05px; }
.dashboard-heading h2 { margin: 0; color: #172b27; font-size: clamp(24px, 3vw, 30px); font-weight: 730; letter-spacing: -.9px; }
.dashboard-subtitle { margin: 7px 0 0; color: #788780; font-size: 11px; }
.heading-actions { display: flex; align-items: center; gap: 10px; }
.today-chip { display: flex; align-items: center; gap: 7px; padding: 8px 10px; border: 1px solid #e6ece8; border-radius: 8px; color: #697870; background: #fff; font-size: 9px; white-space: nowrap; }
.today-chip span { width: 6px; height: 6px; border-radius: 50%; background: #16865b; }
.refresh-button { display: inline-flex; align-items: center; gap: 6px; padding: 8px 11px; border: 1px solid #dbe8df; border-radius: 8px; color: #28684a; background: #fff; font-size: 10px; font-weight: 650; }
.refresh-button:disabled { cursor: wait; opacity: .7; }
.refresh-button span { font-size: 15px; line-height: .7; }
.refresh-spin { animation: spin .8s linear infinite; }
@keyframes spin { to { transform: rotate(360deg); } }
.summary-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 11px; }
.stat-placeholder { display: grid; min-height: 112px; align-content: center; gap: 9px; padding: 17px; border: 1px solid #e8eeea; border-radius: 13px; background: white; }
.stat-placeholder span { width: 44%; height: 8px; border-radius: 6px; background: #edf2ee; }
.stat-placeholder span:nth-child(2) { width: 25%; height: 20px; }
.stat-placeholder span:nth-child(3) { width: 61%; height: 6px; }
.summary-error { display: flex; align-items: center; justify-content: space-between; gap: 14px; padding: 16px; border: 1px solid #f0d8d5; border-radius: 12px; color: #a4413a; background: #fff8f7; }
.summary-error div { display: grid; gap: 4px; font-size: 10px; }
.summary-error strong { font-size: 11px; }
.summary-error button, .alert-state button { padding: 6px 9px; border: 1px solid #efcdca; border-radius: 7px; color: #a3332d; background: white; font-size: 9px; }
.overview-grid { display: grid; grid-template-columns: 1.1fr .9fr; gap: 13px; }
.overview-panel { min-width: 0; border: 1px solid #e7ede9; border-radius: 14px; background: white; box-shadow: 0 4px 18px #183c2b05; }
.section-heading, .alert-heading { display: flex; min-height: 64px; align-items: center; justify-content: space-between; gap: 12px; padding: 12px 17px; border-bottom: 1px solid #eff2f0; }
.section-kicker { margin-bottom: 4px; color: #87958d; font-size: 7px; }
h3 { margin: 0; color: #213930; font-size: 12px; font-weight: 700; }
.panel-link { flex: 0 0 auto; color: #16865b; font-size: 9px; font-weight: 650; text-decoration: none; }
.panel-link span { padding-left: 3px; }
.quantity-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); padding: 17px 10px; }
.quantity-cell { position: relative; display: grid; gap: 6px; padding: 0 11px; }
.quantity-cell + .quantity-cell { border-left: 1px solid #eef2ef; }
.quantity-mark { width: 6px; height: 6px; border-radius: 50%; background: #123b35; }
.quantity-cell--emerald .quantity-mark { background: #16865b; }
.quantity-cell--red .quantity-mark { background: #dc2626; }
.quantity-label { color: #79877f; font-size: 9px; }
.quantity-cell strong { color: #263d33; font-size: clamp(17px, 2vw, 23px); font-weight: 730; letter-spacing: -.5px; white-space: nowrap; }
.quantity-cell strong small { color: #9aa69f; font-size: 9px; font-weight: 500; letter-spacing: 0; }
.quantity-note { color: #a0aaa4; font-size: 8px; }
.valuation-list { padding: 3px 17px; }
.valuation-row { display: flex; min-height: 43px; align-items: center; justify-content: space-between; gap: 10px; border-bottom: 1px solid #f0f3f1; }
.valuation-row:last-child { border-bottom: 0; }
.valuation-row div { display: grid; gap: 3px; }
.valuation-row strong { color: #51635a; font-size: 9px; font-weight: 650; }
.valuation-row small { color: #a0aaa4; font-size: 8px; }
.valuation-row > span { color: #203b30; font-size: 12px; font-weight: 700; white-space: nowrap; }
.metric-skeleton, .valuation-skeleton { display: grid; min-height: 106px; grid-template-columns: repeat(3, 1fr); align-items: center; gap: 10px; padding: 16px; }
.metric-skeleton span, .valuation-skeleton span { height: 33px; border-radius: 7px; background: #f0f4f1; }
.valuation-skeleton { min-height: 140px; grid-template-columns: 1fr; }
.valuation-skeleton span { height: 19px; }
.small-error { padding: 18px; color: #a4413a; font-size: 10px; }
.inline-warning { padding: 9px 12px; border: 1px solid #f1dfbd; border-radius: 8px; color: #8a691c; background: #fffaf0; font-size: 9px; }
.activity-grid { display: grid; grid-template-columns: minmax(0, 1.5fr) minmax(280px, .8fr); align-items: start; gap: 13px; }
.alerts-column { display: grid; gap: 13px; }
.alert-panel { min-width: 0; overflow: hidden; border: 1px solid #e7ede9; border-radius: 14px; background: white; box-shadow: 0 4px 18px #183c2b05; }
.alert-heading { min-height: 61px; padding: 11px 15px; }
.alert-total { display: grid; min-width: 24px; height: 24px; place-items: center; padding: 0 6px; border-radius: 8px; font-size: 10px; font-weight: 750; }
.alert-total--amber { color: #93620a; background: #fff3d6; }
.alert-list { display: grid; margin: 0; padding: 3px 14px; list-style: none; }
.alert-list li { display: flex; min-width: 0; min-height: 53px; align-items: center; gap: 9px; border-bottom: 1px solid #f1f3f2; }
.alert-list li:last-child { border-bottom: 0; }
.alert-icon { display: grid; width: 29px; height: 29px; flex: 0 0 29px; place-items: center; border-radius: 9px; }
.alert-icon--amber { color: #a37212; background: #fff5df; }
.alert-icon--red { color: #c03a36; background: #fff0ee; }
.alert-copy { display: grid; min-width: 0; flex: 1; gap: 4px; }
.alert-copy strong { overflow: hidden; color: #34483f; font-size: 9px; font-weight: 650; text-overflow: ellipsis; white-space: nowrap; }
.alert-copy small { overflow: hidden; color: #98a39d; font-size: 8px; text-overflow: ellipsis; white-space: nowrap; }
.shortage-pill { flex: 0 0 auto; padding: 4px 6px; border-radius: 6px; color: #95620a; background: #fff6e3; font-size: 9px; font-weight: 750; }
.expiry-status { flex: 0 0 auto; font-size: 8px; font-weight: 700; white-space: nowrap; }
.expiry-status--amber { color: #a37112; }
.expiry-status--red { color: #bd3934; }
.alert-footer-link { display: block; padding: 9px 15px 11px; border-top: 1px solid #eff2f0; color: #16865b; font-size: 8px; font-weight: 650; text-decoration: none; }
.alert-footer-link span { float: right; }
.alert-state { display: grid; min-height: 82px; align-content: center; justify-items: center; gap: 7px; padding: 12px; color: #84928b; font-size: 9px; text-align: center; }
.alert-state--error { color: #a4413a; }
.alert-loading { display: grid; gap: 13px; padding: 14px; }
.alert-loading span { height: 19px; border-radius: 6px; background: #f0f4f1; }
@media (max-width: 1180px) {
  .activity-grid { grid-template-columns: minmax(0, 1.2fr) minmax(260px, .8fr); }
  .overview-grid { grid-template-columns: 1fr; }
}
@media (max-width: 900px) {
  .summary-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
  .activity-grid { grid-template-columns: 1fr; }
  .alerts-column { grid-template-columns: repeat(2, minmax(0, 1fr)); align-items: start; }
}
@media (max-width: 620px) {
  .dashboard-view { gap: 14px; }
  .dashboard-heading { align-items: flex-start; flex-direction: column; }
  .heading-actions { width: 100%; justify-content: space-between; }
  .summary-grid { gap: 8px; }
  .quantity-grid { padding: 14px 5px; }
  .quantity-cell { padding: 0 7px; }
  .quantity-label { font-size: 8px; }
  .quantity-cell strong { font-size: 17px; }
  .quantity-note { font-size: 7px; }
  .alerts-column { grid-template-columns: 1fr; }
}
@media (max-width: 420px) {
  .summary-grid { grid-template-columns: 1fr; }
}
@media (prefers-reduced-motion: reduce) { .refresh-spin { animation: none; } }
</style>
