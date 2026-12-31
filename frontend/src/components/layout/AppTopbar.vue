<script setup lang="ts">
import { computed, onMounted, onUnmounted, ref } from 'vue'
import { RouterLink, useRoute, useRouter } from 'vue-router'
import AppIcon from './AppIcon.vue'
import AppearanceToggle from './AppearanceToggle.vue'
import GlobalSearch from './GlobalSearch.vue'
import NotificationCenter from './NotificationCenter.vue'
import { useAuthStore } from '@/stores/auth'

defineProps<{
  menuOpen?: boolean
}>()

const emit = defineEmits<{ toggleMenu: [] }>()
const route = useRoute()
const router = useRouter()
const auth = useAuthStore()
const userMenuOpen = ref(false)
const loggingOut = ref(false)
const userMenuRef = ref<HTMLElement | null>(null)

const canReceiveStock = computed(() => auth.can('stock.receive'))
const canIssueStock = computed(() => auth.can('stock.issue'))
const primaryRole = computed(() => auth.roles[0] ?? 'Staff')

const userInitials = computed(() => {
  const user = auth.user

  if (!user) return '?'

  const initials = user.name
    .split(/\s+/)
    .filter(Boolean)
    .slice(0, 2)
    .map((part) => part[0])
    .join('')

  return (initials || user.email[0] || '?').toUpperCase()
})

function handleDocumentClick(event: MouseEvent): void {
  if (!userMenuOpen.value) return

  const target = event.target

  if (target instanceof Node && !userMenuRef.value?.contains(target)) {
    userMenuOpen.value = false
  }
}

function handleEscape(event: KeyboardEvent): void {
  if (event.key === 'Escape') {
    userMenuOpen.value = false
  }
}

async function handleLogout(): Promise<void> {
  if (loggingOut.value) return

  loggingOut.value = true

  try {
    await auth.logout()
    userMenuOpen.value = false

    if (router.currentRoute.value.name !== 'login') {
      await router.replace({ name: 'login' })
    }
  } finally {
    loggingOut.value = false
  }
}

onMounted(() => {
  document.addEventListener('click', handleDocumentClick)
  window.addEventListener('keydown', handleEscape)
})

onUnmounted(() => {
  document.removeEventListener('click', handleDocumentClick)
  window.removeEventListener('keydown', handleEscape)
})

const sectionLabel = computed(() => {
  const section = typeof route.meta.section === 'string' ? route.meta.section : 'Inventory'
  return section.toLowerCase().replace(/^./, (letter) => letter.toUpperCase())
})

const pageTitle = computed(() => (typeof route.meta.title === 'string' ? route.meta.title : ''))
</script>

<template>
  <header class="topbar">
    <div class="topbar__left">
      <button
        class="menu-button"
        type="button"
        :aria-label="menuOpen ? 'Close navigation' : 'Open navigation'"
        aria-controls="main-sidebar"
        :aria-expanded="Boolean(menuOpen)"
        @click="emit('toggleMenu')"
      >
        <AppIcon :name="menuOpen ? 'close' : 'menu'" :size="20" />
      </button>
      <div class="page-context">
        <span class="breadcrumb">
          <span class="breadcrumb__workspace">GreenCross Pharmacy</span>
          <span aria-hidden="true">/</span>
          <span>{{ sectionLabel }}</span>
          <template v-if="pageTitle && pageTitle.toLowerCase() !== sectionLabel.toLowerCase()">
            <span aria-hidden="true">/</span>
            <span class="breadcrumb__current">{{ pageTitle }}</span>
          </template>
        </span>
      </div>
    </div>

    <div class="topbar__right">
      <div class="workspace-tools">
        <GlobalSearch />
        <NotificationCenter />
        <AppearanceToggle />
      </div>
      <div class="topbar-divider" aria-hidden="true"></div>
      <div v-if="canReceiveStock || canIssueStock" class="quick-actions">
        <RouterLink v-if="canReceiveStock" to="/stock/in" class="btn btn--soft btn--sm">
          <AppIcon name="stock-in" :size="15" />
          <span>Receive stock</span>
        </RouterLink>
        <RouterLink v-if="canIssueStock" to="/stock/out" class="btn btn--primary btn--sm">
          <AppIcon name="stock-out" :size="15" />
          <span>Issue stock</span>
        </RouterLink>
      </div>
      <div ref="userMenuRef" class="user-menu">
        <button
          type="button"
          class="user-menu__trigger"
          aria-haspopup="menu"
          :aria-expanded="userMenuOpen"
          @click="userMenuOpen = !userMenuOpen"
        >
          <span class="user-avatar" aria-hidden="true">{{ userInitials }}</span>
          <span class="user-menu__identity">
            <strong>{{ auth.user?.name ?? 'Account' }}</strong>
            <small>{{ primaryRole }}</small>
          </span>
          <AppIcon name="chevron" :size="14" class="user-menu__chevron" :class="{ 'user-menu__chevron--open': userMenuOpen }" />
        </button>
        <div v-if="userMenuOpen" class="user-menu__popover" role="menu" aria-label="Account menu">
          <div class="user-menu__summary">
            <span class="user-avatar user-avatar--large" aria-hidden="true">{{ userInitials }}</span>
            <div>
              <strong>{{ auth.user?.name }}</strong>
              <small>{{ auth.user?.email }}</small>
              <span class="user-menu__roles">{{ auth.roles.length ? auth.roles.join(' · ') : 'No assigned role' }}</span>
            </div>
          </div>
          <div class="user-menu__divider" aria-hidden="true"></div>
          <RouterLink
            to="/profile"
            class="user-menu__item user-menu__item--account"
            role="menuitem"
            @click="userMenuOpen = false"
          >
            <AppIcon name="user" :size="16" />
            <span>My profile</span>
          </RouterLink>
          <button type="button" class="user-menu__item" role="menuitem" :disabled="loggingOut" @click="handleLogout">
            <AppIcon name="logout" :size="16" />
            <span>{{ loggingOut ? 'Signing out…' : 'Sign out' }}</span>
          </button>
        </div>
      </div>
    </div>
  </header>
</template>

<style scoped>
.topbar {
  position: sticky;
  top: 0;
  z-index: 15;
  display: flex;
  min-height: 56px;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  padding: 0 var(--space-page);
  border-bottom: 1px solid var(--color-line);
  background: var(--color-topbar);
  backdrop-filter: blur(12px);
}

.topbar__left {
  display: flex;
  min-width: 0;
  align-items: center;
  gap: 12px;
}

.page-context {
  display: grid;
  min-width: 0;
  gap: 2px;
}

.breadcrumb {
  display: flex;
  min-width: 0;
  align-items: center;
  gap: 4px;
  overflow: hidden;
  color: var(--color-muted);
  font-size: var(--text-caption);
  font-weight: 600;
  letter-spacing: 0.02em;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.breadcrumb > span {
  flex: 0 0 auto;
}

.breadcrumb > span[aria-hidden='true'] {
  color: var(--color-line-strong);
}

.breadcrumb__workspace {
  flex: 0 1 auto;
  overflow: hidden;
  text-overflow: ellipsis;
}

.breadcrumb__current {
  min-width: 0;
  overflow: hidden;
  color: var(--color-ink);
  font-weight: 600;
  text-overflow: ellipsis;
}

.topbar__right {
  display: flex;
  flex: 0 0 auto;
  align-items: center;
  gap: 10px;
}

.workspace-tools {
  display: flex;
  align-items: center;
  gap: 4px;
}

.topbar-divider {
  width: 1px;
  height: 24px;
  background: var(--color-line);
}

.quick-actions {
  display: flex;
  align-items: center;
  gap: 8px;
}

.user-menu {
  position: relative;
}

.user-menu__trigger {
  display: flex;
  min-height: var(--control-height);
  align-items: center;
  gap: 8px;
  padding: 0 6px;
  border: 1px solid transparent;
  border-radius: var(--radius-md);
  color: var(--color-ink);
  background: transparent;
}

.user-menu__trigger:hover,
.user-menu__trigger[aria-expanded='true'] {
  border-color: var(--color-line);
  background: var(--color-surface-subtle);
}

.user-avatar {
  display: grid;
  width: 30px;
  height: 30px;
  flex: 0 0 30px;
  place-items: center;
  border-radius: 50%;
  color: var(--color-on-action);
  background: var(--color-brand);
  font-size: 11px;
  font-weight: 700;
  letter-spacing: 0.02em;
}

.user-avatar--large {
  width: 36px;
  height: 36px;
  flex-basis: 36px;
  font-size: 12px;
}

.user-menu__identity {
  display: grid;
  gap: 1px;
  text-align: left;
}

.user-menu__identity strong {
  max-width: 116px;
  overflow: hidden;
  color: var(--color-ink);
  font-size: var(--text-ui);
  font-weight: 600;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.user-menu__identity small {
  color: var(--color-muted);
  font-size: 11px;
  font-weight: 600;
}

.user-menu__chevron {
  color: var(--color-muted);
  transform: rotate(90deg);
  transition: transform 0.15s ease;
}

.user-menu__chevron--open {
  transform: rotate(-90deg);
}

.user-menu__popover {
  position: absolute;
  top: calc(100% + 8px);
  right: 0;
  z-index: 50;
  width: 260px;
  padding: 10px;
  border: 1px solid var(--color-line);
  border-radius: var(--radius-lg);
  background: var(--color-white);
  box-shadow: var(--shadow-elevated);
}

.user-menu__summary {
  display: flex;
  align-items: flex-start;
  gap: 10px;
  padding: 4px;
}

.user-menu__summary > div {
  display: grid;
  min-width: 0;
  gap: 2px;
}

.user-menu__summary strong {
  color: var(--color-ink);
  font-size: var(--text-ui);
  font-weight: 700;
}

.user-menu__summary small {
  overflow: hidden;
  color: var(--color-muted);
  font-size: var(--text-caption);
  text-overflow: ellipsis;
  white-space: nowrap;
}

.user-menu__roles {
  color: var(--status-success-text);
  font-size: 11px;
  font-weight: 600;
}

.user-menu__divider {
  height: 1px;
  margin: 8px 0;
  background: var(--color-line-subtle);
}

.user-menu__item {
  display: flex;
  width: 100%;
  min-height: 36px;
  align-items: center;
  gap: 8px;
  padding: 0 8px;
  border: 0;
  border-radius: var(--radius-md);
  color: var(--status-danger-text);
  background: transparent;
  font-size: var(--text-ui);
  font-weight: 600;
  text-align: left;
}

.user-menu__item:hover:not(:disabled) {
  background: var(--status-danger-bg);
}

.user-menu__item--account {
  color: var(--color-ink-secondary);
  text-decoration: none;
}

.user-menu__item--account:hover {
  color: var(--color-ink);
  background: var(--color-surface-subtle);
}

.user-menu__item:disabled {
  cursor: not-allowed;
  opacity: 0.6;
}

.menu-button {
  display: none;
  width: var(--control-height);
  height: var(--control-height);
  flex: 0 0 var(--control-height);
  place-items: center;
  border: 1px solid var(--color-line);
  border-radius: var(--radius-md);
  color: var(--color-ink-secondary);
  background: var(--color-white);
}

.menu-button:hover {
  background: var(--color-surface-subtle);
}

@media (max-width: 1280px) {
  .user-menu__identity {
    display: none;
  }
}

@media (max-width: 1023.98px) {
  .topbar {
    padding: 0 22px;
  }

  .menu-button {
    display: grid;
  }
}

@media (max-width: 720px) {
  .quick-actions,
  .topbar-divider {
    display: none;
  }
}

@media (max-width: 559.98px) {
  .topbar {
    gap: 6px;
    padding: 0 14px;
  }

  .topbar__left,
  .topbar__right,
  .workspace-tools {
    gap: 6px;
  }

  .page-context {
    display: none;
  }

  .user-menu__chevron {
    display: none;
  }
}

@media (prefers-reduced-motion: reduce) {
  .user-menu__chevron {
    transition: none;
  }
}
</style>
