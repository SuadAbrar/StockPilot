<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { RouterLink, useRoute } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { useDashboardStore } from '@/stores/dashboard'
import AppIcon, { type AppIconName } from './AppIcon.vue'

interface NavLink {
  label: string
  to: string
  icon: AppIconName
  permissions?: string[]
  permissionMode?: 'all' | 'any'
  planned?: boolean
}

defineProps<{ open?: boolean }>()
const emit = defineEmits<{ navigate: [] }>()
const route = useRoute()
const auth = useAuthStore()
const dashboard = useDashboardStore()
const reportsOpen = ref(route.path.startsWith('/reports/'))

watch(() => route.path, (path) => {
  if (path.startsWith('/reports/')) reportsOpen.value = true
})

function ensureDashboardSummary(): void {
  if (
    route.path !== '/' &&
    auth.can('dashboard.view') &&
    !dashboard.summary &&
    !dashboard.loading
  ) {
    void dashboard.fetchDashboard({
      lowStock: auth.can('alerts.low-stock.view'),
      expiring: auth.can('alerts.expiry.view'),
      expired: auth.can('expired-stock.view'),
    })
  }
}

watch(() => auth.user?.id, ensureDashboardSummary, { immediate: true })

function canAccess(item: NavLink): boolean {
  if (!item.permissions?.length) return true

  return auth.satisfies(item.permissions, item.permissionMode ?? 'all')
}

function isActive(path: string): boolean {
  if (path === '/') return route.path === '/'

  return route.path === path || route.path.startsWith(path + '/')
}

const primaryDefinitions: NavLink[] = [
  { label: 'Dashboard', to: '/', icon: 'dashboard', permissions: ['dashboard.view'] },
  { label: 'Products', to: '/products', icon: 'products', permissions: ['products.view'] },
  { label: 'Categories', to: '/categories', icon: 'categories', permissions: ['categories.view'] },
  { label: 'Suppliers', to: '/suppliers', icon: 'suppliers', permissions: ['suppliers.view'] },
  { label: 'Batches & expiry', to: '/batches', icon: 'batches', permissions: ['batches.view'] },
]

const stockDefinitions: NavLink[] = [
  { label: 'Stock in', to: '/stock/in', icon: 'stock-in', permissions: ['stock.receive'] },
  { label: 'Stock out', to: '/stock/out', icon: 'stock-out', permissions: ['stock.issue'] },
  { label: 'Movements', to: '/movements', icon: 'movements', permissions: ['stock-movements.view'] },
  { label: 'Receive review', to: '/stock/receive-review', icon: 'clock', permissions: ['stock.receive-review'], planned: true },
  { label: 'Issue exceptions', to: '/stock/issue-exception', icon: 'alert-triangle', permissions: ['stock.issue-exception'], planned: true },
  { label: 'Stock adjustments', to: '/stock-adjustments', icon: 'edit', permissions: ['stock-adjustments.view'], planned: true },
]

const insightDefinitions: NavLink[] = [
  {
    label: 'Alerts',
    to: '/alerts',
    icon: 'alerts',
    permissions: ['alerts.low-stock.view', 'alerts.expiry.view', 'expired-stock.view'],
    permissionMode: 'any',
  },
  { label: 'Expired disposal', to: '/expired-stock/dispose', icon: 'trash', permissions: ['expired-stock.dispose'], planned: true },
]

const reportDefinitions: NavLink[] = [
  { label: 'Stock levels', to: '/reports/stock-levels', icon: 'reports', permissions: ['reports.stock-levels.view'] },
  { label: 'Valuation', to: '/reports/inventory-valuation', icon: 'reports', permissions: ['reports.valuation.view'] },
  { label: 'Movements', to: '/reports/stock-movements', icon: 'reports', permissions: ['reports.movements.view'] },
  { label: 'Expiry', to: '/reports/expiry', icon: 'reports', permissions: ['reports.expiry.view'] },
]

const adminDefinitions: NavLink[] = [
  { label: 'Users', to: '/users', icon: 'users', permissions: ['users.view'], planned: true },
  { label: 'Audit logs', to: '/audit-logs', icon: 'clock', permissions: ['audit-logs.view'], planned: true },
  { label: 'Settings', to: '/settings', icon: 'settings', permissions: ['settings.view'], planned: true },
]

const primaryLinks = computed(() => primaryDefinitions.filter(canAccess))
const stockLinks = computed(() => stockDefinitions.filter(canAccess))
const insightLinks = computed(() => insightDefinitions.filter(canAccess))
const reportLinks = computed(() => reportDefinitions.filter(canAccess))
const adminLinks = computed(() => adminDefinitions.filter(canAccess))

const totalAlertsCount = computed(() => {
  const counts = dashboard.summary?.counts

  if (!counts) return 0

  const lowStock = auth.can('alerts.low-stock.view') ? counts.low_stock_products : 0
  const expiring = auth.can('alerts.expiry.view') ? counts.expiring_batches : 0
  const expired = auth.can('expired-stock.view') ? counts.expired_batches : 0

  return lowStock + expiring + expired
})
</script>

<template>
  <div v-if="open" class="sidebar-scrim" aria-hidden="true" @click="emit('navigate')"></div>
  <aside id="main-sidebar" class="sidebar" :class="{ 'sidebar--open': open }" aria-label="Main navigation">
    <RouterLink class="brand" to="/" @click="emit('navigate')">
      <span class="brand-mark" aria-hidden="true"><span></span><span></span><span></span></span>
      <span class="brand-copy"><strong>StockPilot</strong><small>Pharmacy inventory</small></span>
    </RouterLink>
    <div class="pharmacy-switcher">
      <span class="pharmacy-avatar" aria-hidden="true">GC</span>
      <span class="pharmacy-copy"><strong>GreenCross</strong><small>Pharmacy workspace</small></span>
    </div>
    <nav class="nav-groups">
      <section v-if="primaryLinks.length" class="nav-group" aria-label="Workspace">
        <p class="nav-heading">WORKSPACE</p>
        <RouterLink v-for="item in primaryLinks" :key="item.to" :to="item.to" class="nav-link"
          :class="{ 'nav-link--active': isActive(item.to) }" @click="emit('navigate')">
          <AppIcon :name="item.icon" :size="18" /><span>{{ item.label }}</span>
          <span v-if="item.planned" class="nav-planned">Planned</span>
        </RouterLink>
      </section>
      <section v-if="stockLinks.length" class="nav-group" aria-label="Stock operations">
        <p class="nav-heading">STOCK OPERATIONS</p>
        <RouterLink v-for="item in stockLinks" :key="item.to" :to="item.to" class="nav-link"
          :class="{ 'nav-link--active': isActive(item.to) }" @click="emit('navigate')">
          <AppIcon :name="item.icon" :size="18" /><span>{{ item.label }}</span>
          <span v-if="item.planned" class="nav-planned">Planned</span>
        </RouterLink>
      </section>
      <section v-if="insightLinks.length" class="nav-group" aria-label="Insights">
        <p class="nav-heading">INSIGHTS</p>
        <RouterLink v-for="item in insightLinks" :key="item.to" :to="item.to" class="nav-link"
          :class="{ 'nav-link--active': isActive(item.to) }" @click="emit('navigate')">
          <AppIcon :name="item.icon" :size="18" /><span>{{ item.label }}</span>
          <span v-if="item.to === '/alerts' && totalAlertsCount > 0" class="nav-badge tabular-nums" :aria-label="String(totalAlertsCount) + ' active alerts'">
            {{ totalAlertsCount > 99 ? '99+' : totalAlertsCount }}
          </span>
          <span v-else-if="item.planned" class="nav-planned">Planned</span>
        </RouterLink>
      </section>
      <section v-if="reportLinks.length" class="nav-group" aria-label="Reports">
        <button class="nav-heading report-toggle" type="button" :aria-expanded="reportsOpen" aria-controls="sidebar-reports" @click="reportsOpen = !reportsOpen">
          <span>REPORTS</span><span aria-hidden="true">{{ reportsOpen ? '−' : '+' }}</span>
        </button>
        <div v-show="reportsOpen" id="sidebar-reports" class="report-links">
          <RouterLink v-for="item in reportLinks" :key="item.to" :to="item.to" class="nav-link nav-link--nested"
            :class="{ 'nav-link--active': route.path === item.to }" @click="emit('navigate')">
            <span class="report-indicator" aria-hidden="true"></span><span>{{ item.label }}</span>
          </RouterLink>
        </div>
      </section>
      <section v-if="adminLinks.length" class="nav-group" aria-label="Administration">
        <p class="nav-heading">ADMINISTRATION</p>
        <RouterLink v-for="item in adminLinks" :key="item.to" :to="item.to" class="nav-link"
          :class="{ 'nav-link--active': isActive(item.to) }" @click="emit('navigate')">
          <AppIcon :name="item.icon" :size="18" /><span>{{ item.label }}</span>
          <span v-if="item.planned" class="nav-planned">Planned</span>
        </RouterLink>
      </section>
    </nav>
    <div class="sidebar-footer">
      <div class="footer-icon"><AppIcon name="reports" :size="18" /></div>
      <div><strong>Inventory clarity</strong><small>Keep every batch in view.</small></div>
    </div>
  </aside>
</template>

<style scoped>
.sidebar-scrim { display: none; }
.sidebar {
  position: fixed; inset: 0 auto 0 0; z-index: 30; display: flex; width: var(--sidebar-width);
  flex-direction: column; padding: 16px 12px 12px; color: #e4f0eb; background: var(--color-sidebar);
}
.brand { display: flex; align-items: center; gap: 10px; padding: 0 6px 14px; border-radius: var(--radius-md); color: white; text-decoration: none; }
.brand-mark { display: flex; width: 36px; height: 36px; flex: 0 0 36px; align-items: center; justify-content: center; gap: 3px; border: 1px solid rgba(255,255,255,.24); border-radius: var(--radius-lg); background: rgba(255,255,255,.08); }
.brand-mark span { display: block; width: 5px; border-radius: 4px; background: var(--color-sidebar-accent); }
.brand-mark span:nth-child(1) { height: 13px; opacity: .72; }
.brand-mark span:nth-child(2) { height: 21px; }
.brand-mark span:nth-child(3) { height: 16px; opacity: .85; }
.brand-copy, .pharmacy-copy { display: grid; gap: 2px; }
.brand-copy strong { font-size: 18px; font-weight: 700; letter-spacing: -.02em; line-height: 1.15; }
.brand-copy small { color: #a9cbc0; font-size: 11px; font-weight: 600; }
.pharmacy-switcher { display: flex; align-items: center; gap: 8px; padding: 8px; margin: 0 0 14px; border: 1px solid rgba(255,255,255,.14); border-radius: var(--radius-lg); background: rgba(255,255,255,.06); }
.pharmacy-avatar { display: grid; width: 32px; height: 32px; flex: 0 0 32px; place-items: center; border-radius: var(--radius-md); color: #fff; background: var(--color-action); font-size: 12px; font-weight: 700; }
.pharmacy-copy { min-width: 0; }
.pharmacy-copy strong { overflow: hidden; color: white; font-size: 14px; font-weight: 600; text-overflow: ellipsis; white-space: nowrap; }
.pharmacy-copy small, .sidebar-footer small { color: #b4d2c7; font-size: 12px; }
.nav-groups { display: grid; min-height: 0; flex: 1; align-content: start; gap: 12px; overflow-y: auto; scrollbar-width: thin; }
.nav-group, .report-links { display: grid; gap: 2px; }
.nav-heading { padding: 0 10px; margin: 0 0 3px; color: #9ec2b5; font-size: 11px; font-weight: 700; letter-spacing: .06em; }
.report-toggle { display: flex; justify-content: space-between; align-items: center; width: 100%; border: 0; background: transparent; cursor: pointer; }
.report-toggle:hover { color: white; }
.nav-link { position: relative; display: flex; min-height: 35px; align-items: center; gap: 9px; padding: 0 10px; border-radius: var(--radius-md); color: #d4e6df; font-size: var(--text-ui); font-weight: 500; text-decoration: none; transition: color .15s ease, background-color .15s ease; }
.nav-link:hover { color: white; background: rgba(255,255,255,.07); }
.nav-link:focus-visible { outline: 2px solid var(--color-sidebar-accent); outline-offset: -2px; }
.nav-link--active { color: white; background: rgba(255,255,255,.13); font-weight: 600; }
.nav-link--active::before { position: absolute; top: 7px; bottom: 7px; left: -12px; width: 3px; border-radius: 0 3px 3px 0; background: var(--color-sidebar-accent); content: ''; }
.nav-link--active :deep(svg) { color: var(--color-sidebar-accent); }
.nav-link--nested { min-height: 32px; padding-left: 16px; font-size: var(--text-ui); }
.report-indicator { width: 6px; height: 6px; border-radius: 50%; background: #8eb5a7; }
.nav-link--nested.nav-link--active .report-indicator { background: var(--color-sidebar-accent); }
.nav-badge { display: inline-flex; min-width: 22px; height: 20px; align-items: center; justify-content: center; padding: 0 6px; margin-left: auto; border-radius: var(--radius-sm); color: #142622; background: var(--status-warning-accent); font-size: 11px; font-weight: 700; }
.nav-planned { padding: 2px 6px; margin-left: auto; border: 1px solid rgba(255,255,255,.16); border-radius: 999px; color: #a9cbc0; font-size: 9px; font-weight: 700; letter-spacing: .04em; text-transform: uppercase; white-space: nowrap; }
.sidebar-footer { display: flex; align-items: center; gap: 8px; padding: 10px 6px 2px; margin-top: 10px; border-top: 1px solid rgba(255,255,255,.14); }
.footer-icon { display: grid; width: 30px; height: 30px; flex: 0 0 30px; place-items: center; border-radius: var(--radius-md); color: var(--color-sidebar-accent); background: rgba(255,255,255,.08); }
.sidebar-footer div:last-child { display: grid; gap: 2px; }
.sidebar-footer strong { color: #eff7f3; font-size: 13px; font-weight: 600; }
@media (max-width: 1100px) {
  .sidebar { visibility: hidden; transform: translateX(-100%); transition: transform .2s ease, visibility .2s; box-shadow: 14px 0 40px rgba(16,41,35,.25); }
  .sidebar--open { visibility: visible; transform: translateX(0); }
  .sidebar-scrim { position: fixed; inset: 0; z-index: 29; display: block; background: rgba(16,41,35,.45); }
}
</style>
