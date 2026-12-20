<script setup lang="ts">
import { RouterLink } from 'vue-router'
import AppIcon, { type AppIconName } from './AppIcon.vue'

defineProps<{ open?: boolean }>()
const emit = defineEmits<{ navigate: [] }>()

const primaryLinks = [
  { label: 'Dashboard', to: '/', icon: 'dashboard' },
  { label: 'Products', to: '/products', icon: 'products' },
  { label: 'Categories', to: '/categories', icon: 'categories' },
  { label: 'Suppliers', to: '/suppliers', icon: 'suppliers' },
  { label: 'Batches & expiry', to: '/batches', icon: 'batches' },
] satisfies { label: string; to: string; icon: AppIconName }[]

const stockLinks = [
  { label: 'Stock in', to: '/stock/in', icon: 'stock-in' },
  { label: 'Stock out', to: '/stock/out', icon: 'stock-out' },
  { label: 'Movements', to: '/movements', icon: 'movements' },
] satisfies { label: string; to: string; icon: AppIconName }[]

const insightLinks = [
  { label: 'Alerts', to: '/alerts', icon: 'alerts' },
] satisfies { label: string; to: string; icon: AppIconName }[]

const reportLinks = [
  { label: 'Stock levels', to: '/reports/stock-levels' },
  { label: 'Valuation', to: '/reports/inventory-valuation' },
  { label: 'Movements', to: '/reports/stock-movements' },
  { label: 'Expiry', to: '/reports/expiry' },
]
</script>

<template>
  <div v-if="open" class="sidebar-scrim" @click="emit('navigate')"></div>
  <aside class="sidebar" :class="{ 'sidebar--open': open }" aria-label="Main navigation">
    <RouterLink class="brand" to="/" @click="emit('navigate')">
      <span class="brand-mark" aria-hidden="true">
        <span></span><span></span><span></span>
      </span>
      <span class="brand-copy">
        <strong>StockPilot</strong>
        <small>PHARMACY INVENTORY</small>
      </span>
    </RouterLink>

    <div class="pharmacy-switcher">
      <span class="pharmacy-avatar">GC</span>
      <span class="pharmacy-copy"><strong>GreenCross</strong><small>Pharmacy workspace</small></span>
      <span class="workspace-dot" aria-label="Workspace selected"></span>
    </div>

    <nav class="nav-groups">
      <section class="nav-group" aria-label="Workspace">
        <p class="nav-heading">WORKSPACE</p>
        <RouterLink
          v-for="item in primaryLinks"
          :key="item.to"
          :to="item.to"
          class="nav-link"
          :class="{ 'nav-link--active': $route.path === item.to || (item.to !== '/' && $route.path.startsWith(item.to)) }"
          @click="emit('navigate')"
        >
          <AppIcon :name="item.icon" />
          <span>{{ item.label }}</span>
        </RouterLink>
      </section>

      <section class="nav-group" aria-label="Stock operations">
        <p class="nav-heading">STOCK OPERATIONS</p>
        <RouterLink
          v-for="item in stockLinks"
          :key="item.to"
          :to="item.to"
          class="nav-link"
          :class="{ 'nav-link--active': $route.path.startsWith(item.to) }"
          @click="emit('navigate')"
        >
          <AppIcon :name="item.icon" />
          <span>{{ item.label }}</span>
        </RouterLink>
      </section>

      <section class="nav-group" aria-label="Insights">
        <p class="nav-heading">INSIGHTS</p>
        <RouterLink
          v-for="item in insightLinks"
          :key="item.to"
          :to="item.to"
          class="nav-link"
          :class="{ 'nav-link--active': item.to === '/reports/stock-levels' ? $route.path.startsWith('/reports') : $route.path === item.to }"
          @click="emit('navigate')"
        >
          <AppIcon :name="item.icon" />
          <span>{{ item.label }}</span>
        </RouterLink>
      </section>

      <section class="nav-group" aria-label="Reports">
        <p class="nav-heading">REPORTS</p>
        <RouterLink
          v-for="item in reportLinks"
          :key="item.to"
          :to="item.to"
          class="nav-link nav-link--nested"
          :class="{ 'nav-link--active': $route.path === item.to }"
          @click="emit('navigate')"
        >
          <span class="report-indicator"></span>
          <span>{{ item.label }}</span>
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
.sidebar { position: fixed; inset: 0 auto 0 0; z-index: 30; display: flex; width: 264px; flex-direction: column; padding: 25px 16px 17px; color: #d8e7e1; background: var(--color-forest); }
.brand { display: flex; align-items: center; gap: 11px; padding: 0 9px 25px; color: white; text-decoration: none; }
.brand-mark { display: flex; width: 38px; height: 38px; align-items: center; justify-content: center; gap: 3px; border: 1px solid #ffffff3b; border-radius: 12px; background: #ffffff14; }
.brand-mark span { display: block; width: 5px; border-radius: 4px; background: #76d5a7; }
.brand-mark span:nth-child(1) { height: 13px; opacity: .68; }
.brand-mark span:nth-child(2) { height: 21px; }
.brand-mark span:nth-child(3) { height: 16px; opacity: .82; }
.brand-copy { display: grid; gap: 3px; }
.brand-copy strong { font-size: 16px; font-weight: 700; letter-spacing: -.35px; }
.brand-copy small { color: #9dbab0; font-size: 9px; font-weight: 700; letter-spacing: 1.2px; }
.pharmacy-switcher { display: flex; align-items: center; gap: 10px; padding: 12px 10px; margin: 0 0 25px; border: 1px solid #ffffff20; border-radius: 12px; background: #ffffff0d; }
.pharmacy-avatar { display: grid; width: 34px; height: 34px; flex: 0 0 34px; place-items: center; border-radius: 10px; color: #d8f5e5; background: #16865b; font-size: 11px; font-weight: 800; }
.pharmacy-copy { display: grid; min-width: 0; gap: 3px; }
.pharmacy-copy strong { overflow: hidden; color: #fff; font-size: 12px; font-weight: 650; text-overflow: ellipsis; white-space: nowrap; }
.pharmacy-copy small { color: #9dbab0; font-size: 10px; }
.workspace-dot { width: 7px; height: 7px; margin-left: auto; border-radius: 50%; background: #62cf92; box-shadow: 0 0 0 3px #62cf9221; }
.nav-groups { display: grid; min-height: 0; flex: 1; gap: 23px; overflow-y: auto; scrollbar-width: thin; }
.nav-group { display: grid; gap: 4px; }
.nav-heading { padding: 0 11px; margin: 0 0 5px; color: #789c90; font-size: 9px; font-weight: 750; letter-spacing: 1.1px; }
.nav-link { position: relative; display: flex; min-height: 42px; align-items: center; gap: 12px; padding: 0 11px; border-radius: 9px; color: #b6ccc4; font-size: 12px; font-weight: 540; text-decoration: none; transition: color .15s ease, background .15s ease; }
.nav-link:hover { color: white; background: #ffffff0c; }
.nav-link--active { color: #fff; background: #ffffff16; font-weight: 650; }
.nav-link--active::before { position: absolute; top: 10px; bottom: 10px; left: -16px; width: 3px; border-radius: 0 3px 3px 0; background: #55c68a; content: ''; }
.nav-link--active :deep(svg) { color: #79d6a4; }
.nav-link--nested { min-height: 35px; padding-left: 16px; font-size: 11px; }
.report-indicator { width: 5px; height: 5px; border-radius: 50%; background: #789c90; }
.nav-link--nested.nav-link--active .report-indicator { background: #79d6a4; }
.sidebar-footer { display: flex; align-items: center; gap: 10px; padding: 13px 10px; margin-top: auto; border-top: 1px solid #ffffff1c; }
.footer-icon { display: grid; width: 31px; height: 31px; flex: 0 0 31px; place-items: center; border-radius: 9px; color: #86d7ad; background: #ffffff10; }
.sidebar-footer div:last-child { display: grid; gap: 3px; }
.sidebar-footer strong { color: #eaf4ef; font-size: 11px; font-weight: 650; }
.sidebar-footer small { color: #91aea2; font-size: 10px; }
@media (max-width: 1000px) {
  .sidebar { transform: translateX(-100%); transition: transform .2s ease; box-shadow: 14px 0 40px #10292325; }
  .sidebar--open { transform: translateX(0); }
  .sidebar-scrim { position: fixed; inset: 0; z-index: 29; display: block; background: #10292366; }
}
</style>
