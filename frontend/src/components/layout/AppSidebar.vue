<script setup lang="ts">
import { computed, nextTick, onUnmounted, ref, watch } from 'vue'
import { RouterLink, useRoute } from 'vue-router'
import AppBrand from './AppBrand.vue'
import AppIcon, { type AppIconName } from './AppIcon.vue'
import { useSidebar } from '@/composables/useSidebar'
import { useAuthStore } from '@/stores/auth'
import { useDashboardStore } from '@/stores/dashboard'

interface NavLink {
  label: string
  to: string
  icon: AppIconName
  permissions?: string[]
  permissionMode?: 'all' | 'any'
}

const props = defineProps<{ open?: boolean }>()
const emit = defineEmits<{ navigate: [] }>()
const route = useRoute()
const auth = useAuthStore()
const dashboard = useDashboardStore()
const { mode, isMobile, toggle } = useSidebar()
const collapsed = computed(() => mode.value === 'rail')
const reportsOpen = ref(route.path.startsWith('/reports/'))
const sidebarRef = ref<HTMLElement | null>(null)
let previouslyFocused: HTMLElement | null = null

watch(
  () => route.path,
  (path) => {
    if (path.startsWith('/reports/')) reportsOpen.value = true
  },
)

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
  { label: 'Expired disposal', to: '/expired-stock/dispose', icon: 'trash', permissions: ['expired-stock.dispose'] },
  { label: 'Movements', to: '/movements', icon: 'movements', permissions: ['stock-movements.view'] },
]

const insightDefinitions: NavLink[] = [
  {
    label: 'Alerts',
    to: '/alerts',
    icon: 'alerts',
    permissions: ['alerts.low-stock.view', 'alerts.expiry.view', 'expired-stock.view'],
    permissionMode: 'any',
  },
]

const reportDefinitions: NavLink[] = [
  { label: 'Stock levels', to: '/reports/stock-levels', icon: 'reports', permissions: ['reports.stock-levels.view'] },
  { label: 'Valuation', to: '/reports/inventory-valuation', icon: 'reports', permissions: ['reports.valuation.view'] },
  { label: 'Movements', to: '/reports/stock-movements', icon: 'reports', permissions: ['reports.movements.view'] },
  { label: 'Expiry', to: '/reports/expiry', icon: 'reports', permissions: ['reports.expiry.view'] },
]

const adminDefinitions: NavLink[] = [
  { label: 'Staff accounts', to: '/users', icon: 'users', permissions: ['users.view'] },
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

function collapsedLabel(item: NavLink): string | undefined {
  if (!collapsed.value) return undefined

  if (item.to === '/alerts' && totalAlertsCount.value > 0) {
    return `${item.label}, ${totalAlertsCount.value} active alerts`
  }

  return item.label
}

function focusableItems(): HTMLElement[] {
  if (!sidebarRef.value) return []

  return Array.from(
    sidebarRef.value.querySelectorAll<HTMLElement>('a[href], button:not([disabled])'),
  ).filter((element) => element.offsetParent !== null)
}

function handleKeydown(event: KeyboardEvent): void {
  if (event.key !== 'Tab' || !props.open || !isMobile.value || !sidebarRef.value) return

  const items = focusableItems()
  if (!items.length) return

  const first = items[0]
  const last = items[items.length - 1]
  if (!first || !last) return

  const active = document.activeElement

  if (event.shiftKey && (active === first || !sidebarRef.value.contains(active))) {
    event.preventDefault()
    last.focus()
  } else if (!event.shiftKey && (active === last || !sidebarRef.value.contains(active))) {
    event.preventDefault()
    first.focus()
  }
}

function stopTrap(): void {
  document.removeEventListener('keydown', handleKeydown)
}

watch(
  () => props.open,
  async (open) => {
    if (!isMobile.value) return

    if (open) {
      previouslyFocused = document.activeElement instanceof HTMLElement ? document.activeElement : null
      document.addEventListener('keydown', handleKeydown)
      await nextTick()
      sidebarRef.value?.querySelector<HTMLElement>('.sidebar__close')?.focus()
    } else {
      stopTrap()
      previouslyFocused?.focus()
      previouslyFocused = null
    }
  },
)

watch(isMobile, (mobile) => {
  if (!mobile) {
    stopTrap()
    if (props.open) emit('navigate')
  }
})

onUnmounted(stopTrap)
</script>

<template>
  <div v-if="open" class="sidebar-scrim" aria-hidden="true" @click="emit('navigate')"></div>
  <aside
    id="main-sidebar"
    ref="sidebarRef"
    class="sidebar"
    :class="{ 'sidebar--rail': collapsed, 'sidebar--open': open }"
    aria-label="Main navigation"
    :role="isMobile && open ? 'dialog' : undefined"
    :aria-modal="isMobile && open ? 'true' : undefined"
  >
    <div class="sidebar__head">
      <RouterLink class="brand" to="/" @click="emit('navigate')">
        <AppBrand :compact="collapsed" />
      </RouterLink>
      <button
        v-if="isMobile"
        type="button"
        class="sidebar-toggle sidebar__close"
        aria-label="Close navigation"
        @click="emit('navigate')"
      >
        <AppIcon name="close" :size="18" />
      </button>
      <button
        v-else
        type="button"
        class="sidebar-toggle"
        :aria-label="collapsed ? 'Expand sidebar' : 'Collapse sidebar'"
        :title="collapsed ? 'Expand sidebar' : 'Collapse sidebar'"
        @click="toggle"
      >
        <AppIcon :name="collapsed ? 'panel-left-open' : 'panel-left-close'" :size="18" />
      </button>
    </div>

    <nav class="nav-groups" aria-label="Primary">
      <section v-if="primaryLinks.length" class="nav-group" aria-label="Workspace">
        <p class="nav-heading">Workspace</p>
        <RouterLink
          v-for="item in primaryLinks"
          :key="item.to"
          :to="item.to"
          class="nav-link"
          :class="{ 'nav-link--active': isActive(item.to) }"
          :aria-current="isActive(item.to) ? 'page' : undefined"
          :aria-label="collapsedLabel(item)"
          :title="collapsed ? item.label : undefined"
          @click="emit('navigate')"
        >
          <AppIcon :name="item.icon" :size="19" class="nav-icon" />
          <span class="nav-label">{{ item.label }}</span>
        </RouterLink>
      </section>

      <section v-if="stockLinks.length" class="nav-group" aria-label="Stock operations">
        <p class="nav-heading">Stock operations</p>
        <RouterLink
          v-for="item in stockLinks"
          :key="item.to"
          :to="item.to"
          class="nav-link"
          :class="{ 'nav-link--active': isActive(item.to) }"
          :aria-current="isActive(item.to) ? 'page' : undefined"
          :aria-label="collapsedLabel(item)"
          :title="collapsed ? item.label : undefined"
          @click="emit('navigate')"
        >
          <AppIcon :name="item.icon" :size="19" class="nav-icon" />
          <span class="nav-label">{{ item.label }}</span>
        </RouterLink>
      </section>

      <section v-if="insightLinks.length" class="nav-group" aria-label="Insights">
        <p class="nav-heading">Insights</p>
        <RouterLink
          v-for="item in insightLinks"
          :key="item.to"
          :to="item.to"
          class="nav-link"
          :class="{ 'nav-link--active': isActive(item.to) }"
          :aria-current="isActive(item.to) ? 'page' : undefined"
          :aria-label="collapsedLabel(item)"
          :title="collapsed ? item.label : undefined"
          @click="emit('navigate')"
        >
          <AppIcon :name="item.icon" :size="19" class="nav-icon" />
          <span class="nav-label">{{ item.label }}</span>
          <span
            v-if="item.to === '/alerts' && totalAlertsCount > 0"
            class="nav-badge tabular-nums"
            :aria-label="String(totalAlertsCount) + ' active alerts'"
          >
            {{ totalAlertsCount > 99 ? '99+' : totalAlertsCount }}
          </span>
        </RouterLink>
      </section>

      <section v-if="reportLinks.length" class="nav-group" aria-label="Reports">
        <button
          v-if="!collapsed"
          class="nav-heading report-toggle"
          type="button"
          :aria-expanded="reportsOpen"
          aria-controls="sidebar-reports"
          @click="reportsOpen = !reportsOpen"
        >
          <span>Reports</span>
          <AppIcon
            name="chevron-down"
            :size="14"
            class="report-chevron"
            :class="{ 'report-chevron--open': reportsOpen }"
          />
        </button>
        <div v-show="reportsOpen || collapsed" id="sidebar-reports" class="report-links">
          <RouterLink
            v-for="item in reportLinks"
            :key="item.to"
            :to="item.to"
            class="nav-link nav-link--nested"
            :class="{ 'nav-link--active': route.path === item.to }"
            :aria-current="route.path === item.to ? 'page' : undefined"
            :aria-label="collapsed ? item.label : undefined"
            :title="collapsed ? item.label : undefined"
            @click="emit('navigate')"
          >
            <AppIcon v-if="collapsed" name="reports" :size="19" class="nav-icon" />
            <span v-else class="report-indicator" aria-hidden="true"></span>
            <span class="nav-label">{{ item.label }}</span>
          </RouterLink>
        </div>
      </section>

      <section v-if="adminLinks.length" class="nav-group" aria-label="Administration">
        <p class="nav-heading">Administration</p>
        <RouterLink
          v-for="item in adminLinks"
          :key="item.to"
          :to="item.to"
          class="nav-link"
          :class="{ 'nav-link--active': isActive(item.to) }"
          :aria-current="isActive(item.to) ? 'page' : undefined"
          :aria-label="collapsedLabel(item)"
          :title="collapsed ? item.label : undefined"
          @click="emit('navigate')"
        >
          <AppIcon :name="item.icon" :size="19" class="nav-icon" />
          <span class="nav-label">{{ item.label }}</span>
        </RouterLink>
      </section>
    </nav>
  </aside>
</template>

<style scoped>
.sidebar-scrim {
  display: none;
}

.sidebar {
  position: sticky;
  top: 0;
  z-index: 30;
  display: flex;
  height: 100vh;
  max-height: 100vh;
  flex-direction: column;
  align-self: start;
  padding: 16px 12px 12px;
  border-right: 1px solid var(--color-sidebar-border);
  color: var(--color-sidebar-text);
  background: var(--color-sidebar);
}

.sidebar__head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 8px;
  padding: 0 2px 12px 4px;
}

.brand {
  display: flex;
  min-width: 0;
  align-items: center;
  border-radius: var(--radius-md);
  color: #fff;
  text-decoration: none;
  --app-brand-muted: var(--color-sidebar-muted);
  --app-brand-title: 18px;
  --app-brand-subtitle: 11px;
}

.brand:focus-visible {
  outline: 2px solid var(--color-sidebar-accent);
  outline-offset: 2px;
}

.sidebar-toggle {
  display: grid;
  width: 32px;
  height: 32px;
  flex: 0 0 32px;
  place-items: center;
  border: 0;
  border-radius: var(--radius-md);
  color: var(--color-sidebar-muted);
  background: transparent;
  transition: color 0.15s ease, background-color 0.15s ease;
}

.sidebar-toggle:hover {
  color: #fff;
  background: var(--color-sidebar-hover);
}

.sidebar-toggle:focus-visible {
  outline: 2px solid var(--color-sidebar-accent);
  outline-offset: -2px;
}

.nav-groups {
  display: grid;
  min-height: 0;
  flex: 1;
  align-content: start;
  gap: 14px;
  overflow-y: auto;
  overflow-x: hidden;
  padding: 2px 0 4px;
  scrollbar-width: thin;
  scrollbar-color: rgba(255, 255, 255, 0.18) transparent;
}

.nav-group,
.report-links {
  display: grid;
  gap: 2px;
}

.nav-heading {
  padding: 0 10px;
  margin: 0 0 4px;
  color: var(--color-sidebar-muted);
  font-size: 11px;
  font-weight: 700;
  letter-spacing: 0.08em;
  text-transform: uppercase;
}

.report-toggle {
  display: flex;
  width: 100%;
  align-items: center;
  justify-content: space-between;
  padding: 0 10px;
  border: 0;
  border-radius: var(--radius-sm);
  background: transparent;
  cursor: pointer;
}

.report-toggle:hover {
  color: var(--color-sidebar-text);
}

.report-toggle:focus-visible {
  outline: 2px solid var(--color-sidebar-accent);
  outline-offset: 2px;
}

.report-chevron {
  transform: rotate(-90deg);
  transition: transform 0.18s ease;
}

.report-chevron--open {
  transform: rotate(0deg);
}

.nav-link {
  position: relative;
  display: flex;
  min-height: 36px;
  align-items: center;
  gap: 10px;
  padding: 0 10px;
  border-radius: var(--radius-md);
  color: var(--color-sidebar-text);
  font-size: var(--text-ui);
  font-weight: 500;
  text-decoration: none;
  transition: color 0.15s ease, background-color 0.15s ease;
}

.nav-link:hover {
  color: #fff;
  background: var(--color-sidebar-hover);
}

.nav-link:focus-visible {
  outline: 2px solid var(--color-sidebar-accent);
  outline-offset: -2px;
}

.nav-link--active {
  color: #fff;
  background: var(--color-sidebar-active);
  font-weight: 600;
}

.nav-link--active::before {
  position: absolute;
  top: 8px;
  bottom: 8px;
  left: 0;
  width: 3px;
  border-radius: 3px;
  background: var(--color-sidebar-accent);
  content: '';
}

.nav-link--active .nav-icon {
  color: var(--color-sidebar-accent);
}

.nav-icon {
  flex: 0 0 auto;
}

.nav-label {
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.nav-link--nested {
  min-height: 32px;
  padding-left: 16px;
}

.report-indicator {
  width: 6px;
  height: 6px;
  flex: 0 0 6px;
  border-radius: 50%;
  background: var(--color-sidebar-muted);
}

.nav-link--nested.nav-link--active .report-indicator {
  background: var(--color-sidebar-accent);
}

.nav-badge {
  display: inline-flex;
  min-width: 22px;
  height: 20px;
  align-items: center;
  justify-content: center;
  padding: 0 6px;
  margin-left: auto;
  border-radius: var(--radius-sm);
  color: #131c3f;
  background: var(--status-warning-accent);
  font-size: 11px;
  font-weight: 700;
}

.sidebar--rail {
  padding: 16px 10px 12px;
}

.sidebar--rail .sidebar__head {
  flex-direction: column;
  gap: 10px;
  padding: 2px 0 12px;
}

.sidebar--rail .brand {
  justify-content: center;
}

.sidebar--rail .nav-groups {
  gap: 10px;
}

.sidebar--rail .nav-heading {
  display: none;
}

.sidebar--rail .nav-group + .nav-group {
  padding-top: 10px;
  border-top: 1px solid var(--color-sidebar-border);
}

.sidebar--rail .nav-link {
  min-height: 40px;
  justify-content: center;
  gap: 0;
  padding: 0;
}

.sidebar--rail .nav-link--nested {
  padding-left: 0;
}

.sidebar--rail .nav-label {
  display: none;
}

.sidebar--rail .nav-badge {
  position: absolute;
  top: 2px;
  right: 2px;
  min-width: 16px;
  height: 16px;
  padding: 0 4px;
  margin: 0;
  font-size: 9px;
  line-height: 1;
}

@media (max-width: 1023.98px) {
  .sidebar {
    position: fixed;
    inset: 0 auto 0 0;
    z-index: 40;
    width: var(--sidebar-width-mobile);
    max-width: 86vw;
    visibility: hidden;
    transform: translateX(-100%);
    transition: transform 0.2s ease, visibility 0.2s;
    box-shadow: 14px 0 40px rgba(8, 14, 40, 0.35);
  }

  .sidebar--open {
    visibility: visible;
    transform: translateX(0);
  }

  .sidebar-scrim {
    position: fixed;
    inset: 0;
    z-index: 39;
    display: block;
    background: var(--color-scrim);
    backdrop-filter: blur(2px);
  }
}

@media (pointer: coarse) {
  .nav-link,
  .sidebar-toggle {
    min-height: 44px;
  }

  .sidebar-toggle {
    width: 44px;
    height: 44px;
    flex-basis: 44px;
  }
}

@media (prefers-reduced-motion: reduce) {
  .sidebar,
  .report-chevron {
    transition: none;
  }
}
</style>
