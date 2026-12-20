<script setup lang="ts">
import { useRoute } from 'vue-router'
import AppIcon from './AppIcon.vue'

const emit = defineEmits<{ toggleMenu: [] }>()
const route = useRoute()
const formattedDate = new Intl.DateTimeFormat('en', {
  weekday: 'short',
  day: 'numeric',
  month: 'short',
}).format(new Date())
</script>

<template>
  <header class="topbar">
    <button class="menu-button" type="button" aria-label="Open navigation" @click="emit('toggleMenu')">
      <AppIcon name="menu" />
    </button>
    <div class="page-context">
      <span class="breadcrumb">GREEN CROSS PHARMACY <span>/</span> INVENTORY</span>
      <h1>{{ route.meta.title ?? 'StockPilot' }}</h1>
    </div>
    <div class="topbar-right">
      <div class="date-chip"><span class="date-dot"></span><span>{{ formattedDate }}</span></div>
      <div class="topbar-divider"></div>
      <div class="workspace-user" aria-label="GreenCross Pharmacy workspace">
        <span class="user-avatar">GC</span>
        <span class="user-copy"><strong>GreenCross</strong><small>Pharmacy team</small></span>
      </div>
    </div>
  </header>
</template>

<style scoped>
.topbar { position: sticky; top: 0; z-index: 15; display: flex; min-height: 84px; align-items: center; justify-content: space-between; padding: 0 38px; border-bottom: 1px solid var(--color-line); background: #ffffffed; backdrop-filter: blur(12px); }
.page-context { display: grid; gap: 4px; }
.breadcrumb { color: #87948f; font-size: 9px; font-weight: 700; letter-spacing: 1px; }
.breadcrumb span { padding: 0 5px; color: #bac4c0; }
h1 { margin: 0; color: var(--color-ink); font-size: 20px; font-weight: 700; letter-spacing: -.45px; }
.topbar-right { display: flex; align-items: center; gap: 18px; }
.date-chip { display: flex; align-items: center; gap: 8px; color: #596a64; font-size: 11px; font-weight: 550; }
.date-dot { width: 7px; height: 7px; border-radius: 50%; background: var(--color-emerald); }
.topbar-divider { width: 1px; height: 31px; background: var(--color-line); }
.workspace-user { display: flex; align-items: center; gap: 9px; }
.user-avatar { display: grid; width: 35px; height: 35px; place-items: center; border: 1px solid #d1e7da; border-radius: 50%; color: #176346; background: var(--color-pale); font-size: 10px; font-weight: 800; }
.user-copy { display: grid; gap: 3px; }
.user-copy strong { color: #253b33; font-size: 11px; font-weight: 650; }
.user-copy small { color: #86918d; font-size: 10px; }
.menu-button { display: none; width: 36px; height: 36px; place-items: center; border: 1px solid var(--color-line); border-radius: 9px; color: #3f574e; background: white; }
@media (max-width: 1000px) {
  .topbar { min-height: 72px; gap: 12px; padding: 0 22px; }
  .menu-button { display: grid; flex: 0 0 36px; }
  .page-context { margin-right: auto; }
}
@media (max-width: 560px) {
  .topbar { padding: 0 15px; }
  .topbar-right { gap: 11px; }
  .date-chip { display: none; }
  .topbar-divider, .user-copy { display: none; }
  h1 { font-size: 17px; }
  .breadcrumb { font-size: 8px; }
}
</style>
