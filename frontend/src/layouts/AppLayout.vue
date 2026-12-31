<script setup lang="ts">
import { onUnmounted, ref, watch } from 'vue'
import { RouterView, useRoute } from 'vue-router'
import AppSidebar from '@/components/layout/AppSidebar.vue'
import AppTopbar from '@/components/layout/AppTopbar.vue'
import StateBanner from '@/components/ui/StateBanner.vue'
import { useSidebar } from '@/composables/useSidebar'
import { useAuthStore } from '@/stores/auth'

const route = useRoute()
const authStore = useAuthStore()
const { mode } = useSidebar()
const mobileNavOpen = ref(false)

function handleEscape(event: KeyboardEvent): void {
  if (event.key === 'Escape' && mobileNavOpen.value) {
    mobileNavOpen.value = false
  }
}

watch(() => route.fullPath, () => {
  authStore.clearForbiddenMessage()
  mobileNavOpen.value = false
})

watch(mode, (nextMode) => {
  if (nextMode !== 'drawer') mobileNavOpen.value = false
})

watch(mobileNavOpen, (isOpen) => {
  if (isOpen) {
    document.body.style.overflow = 'hidden'
    window.addEventListener('keydown', handleEscape)
  } else {
    document.body.style.overflow = ''
    window.removeEventListener('keydown', handleEscape)
  }
})

onUnmounted(() => {
  document.body.style.overflow = ''
  window.removeEventListener('keydown', handleEscape)
})
</script>

<template>
  <div
    class="app-shell"
    :class="{
      'app-shell--rail': mode === 'rail',
      'app-shell--drawer': mode === 'drawer',
    }"
  >
    <AppSidebar :open="mobileNavOpen" @navigate="mobileNavOpen = false" />
    <div class="main-column">
      <AppTopbar :menu-open="mobileNavOpen" @toggle-menu="mobileNavOpen = !mobileNavOpen" />
      <main class="main-content">
        <StateBanner
          v-if="authStore.forbiddenMessage"
          class="global-forbidden-banner"
          tone="error"
          title="Action not permitted"
          :message="authStore.forbiddenMessage"
          action-label="Dismiss"
          @action="authStore.clearForbiddenMessage()"
        />
        <RouterView />
      </main>
      <footer class="app-footer">
        <span>StockPilot <span class="footer-separator">·</span> GreenCross Pharmacy</span>
        <span>Inventory operations workspace</span>
      </footer>
    </div>
  </div>
</template>

<style scoped>
.global-forbidden-banner {
  margin-bottom: 12px;
}
</style>
