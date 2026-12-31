<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { useRouter } from 'vue-router'
import AppIcon from '@/components/layout/AppIcon.vue'
import WorkspaceDialog from '@/components/ui/WorkspaceDialog.vue'
import { alertService } from '@/services/alertService'
import { useAuthStore } from '@/stores/auth'

type Notice = { key: string; label: string; detail: string; tone: 'danger' | 'warning'; path: string }
const router = useRouter()
const auth = useAuthStore()
const open = ref(false)
const notices = ref<Notice[]>([])
const read = ref<string[]>([])
const loading = ref(false)
const error = ref('')
const unread = computed(() => notices.value.filter((notice) => !read.value.includes(notice.key)).length)
const canViewNotifications = computed(() => auth.canAny([
  'expired-stock.view',
  'alerts.expiry.view',
  'alerts.low-stock.view',
]))
const readStorageKey = computed(() => (auth.user ? `stockpilot-read-notices:${auth.user.id}` : ''))

function saveRead() {
  if (!readStorageKey.value) return

  try { localStorage.setItem(readStorageKey.value, JSON.stringify(read.value)) } catch { /* Storage may be unavailable. */ }
}
function markRead(key: string) {
  if (!read.value.includes(key)) { read.value = [...read.value, key]; saveRead() }
}
function markAllRead() {
  read.value = [...new Set([...read.value, ...notices.value.map((notice) => notice.key)])]
  saveRead()
}
function visit(notice: Notice) {
  markRead(notice.key)
  open.value = false
  void router.push(notice.path)
}
async function refresh() {
  if (loading.value || !canViewNotifications.value) return
  loading.value = true
  error.value = ''
  const [expired, expiring, low] = await Promise.allSettled([
    auth.can('expired-stock.view') ? alertService.getExpired({ page: 1, per_page: 5 }) : Promise.resolve(null),
    auth.can('alerts.expiry.view') ? alertService.getExpiring({ within_days: 30, page: 1, per_page: 5 }) : Promise.resolve(null),
    auth.can('alerts.low-stock.view') ? alertService.getLowStock({ page: 1, per_page: 5 }) : Promise.resolve(null),
  ])
  const next: Notice[] = []
  if (expired.status === 'fulfilled' && expired.value) for (const batch of expired.value.data) next.push({
    key: 'expired-' + batch.id, label: 'Expired batch', detail: batch.batch_number + ' · ' + (batch.product?.name ?? 'Product'),
    tone: 'danger', path: '/alerts?tab=expired&product_id=' + batch.product_id,
  })
  if (expiring.status === 'fulfilled' && expiring.value) for (const batch of expiring.value.data) next.push({
    key: 'expiring-' + batch.id, label: 'Expiring soon', detail: batch.batch_number + ' · ' + (batch.product?.name ?? 'Product'),
    tone: 'warning', path: '/alerts?tab=expiring&product_id=' + batch.product_id,
  })
  if (low.status === 'fulfilled' && low.value) for (const product of low.value.data) next.push({
    key: 'low-' + product.id, label: product.available_stock === 0 ? 'Out of stock' : 'Low stock',
    detail: product.name + ' · ' + product.available_stock + ' available',
    tone: product.available_stock === 0 ? 'danger' : 'warning', path: '/products/' + product.id,
  })
  notices.value = next.sort((a, b) => Number(b.tone === 'danger') - Number(a.tone === 'danger'))
  if ([expired, expiring, low].some((result) => result.status === 'rejected')) error.value = 'Some alerts could not be loaded. Refresh to try again.'
  loading.value = false
}
function show() { open.value = true; void refresh() }
function loadSavedReadNotices(): void {
  read.value = []

  if (!readStorageKey.value) return

  try {
    const saved: unknown = JSON.parse(localStorage.getItem(readStorageKey.value) ?? '[]')
    if (Array.isArray(saved)) read.value = saved.filter((value): value is string => typeof value === 'string')
  } catch { /* Start with unread notices when storage is unavailable. */ }
}

watch(
  () => auth.user?.id,
  (userId) => {
    notices.value = []
    error.value = ''
    loadSavedReadNotices()

    if (userId && canViewNotifications.value) {
      void refresh()
    }
  },
  { immediate: true },
)
</script>
<template>
  <button v-if="canViewNotifications" type="button" class="workspace-icon-button notification-button" :aria-label="'Notifications, ' + unread + ' unread'" title="Notifications" @click="show">
    <AppIcon name="bell" :size="19" /><span v-if="unread" class="notification-count">{{ unread }}</span>
  </button>
  <WorkspaceDialog v-if="canViewNotifications" :open="open" title="Notifications" @close="open = false">
    <div class="notification-actions">
      <span>{{ unread }} unread in recent alerts</span>
      <button type="button" class="btn btn--secondary btn--sm" :disabled="!unread" @click="markAllRead">Mark all read</button>
    </div>
    <p v-if="loading" role="status">Loading alerts…</p>
    <p v-if="error" class="filter-note" role="status">{{ error }} <button class="inline-retry" @click="refresh">Refresh</button></p>
    <ul class="notification-list">
      <li v-for="notice in notices" :key="notice.key">
        <button type="button" class="notification-item" @click="visit(notice)">
          <AppIcon :name="notice.tone === 'danger' ? 'alert-triangle' : 'info'" :size="19" :class="'notice-' + notice.tone" />
          <span><strong>{{ notice.label }}</strong><small>{{ notice.detail }}</small></span>
          <span v-if="!read.includes(notice.key)" class="unread-label">Unread</span>
        </button>
      </li>
    </ul>
    <p v-if="!loading && !error && !notices.length">No current inventory alerts.</p>
    <button type="button" class="btn btn--secondary" @click="open = false; router.push('/alerts')">View all alerts</button>
  </WorkspaceDialog>
</template>
<style scoped>
.notification-button { position: relative; }
.notification-count { position: absolute; top: -5px; right: -5px; min-width: 18px; padding: 1px 4px; border-radius: var(--radius-sm); color: #142622; background: var(--status-warning-accent); font-size: var(--text-caption); font-weight: 700; }
.notification-actions { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 8px; color: var(--color-muted); font-size: var(--text-ui); }
.notification-list { display: grid; gap: 4px; padding: 0; margin: 12px 0; list-style: none; }
.notification-item { display: flex; width: 100%; align-items: center; gap: 10px; padding: 10px; border: 0; border-radius: var(--radius-md); color: var(--color-ink); background: var(--color-surface-subtle); text-align: left; }
.notification-item:hover { background: var(--color-hover); }
.notification-item > span:first-of-type { display: grid; flex: 1; }
.notification-item small, .unread-label { color: var(--color-muted); font-size: var(--text-caption); }
.notice-danger { color: var(--status-danger-text); }
.notice-warning { color: var(--status-warning-text); }
</style>
