<script setup lang="ts">
import { onUnmounted, ref, watch } from 'vue'
import { RouterView } from 'vue-router'
import AppSidebar from '@/components/layout/AppSidebar.vue'
import AppTopbar from '@/components/layout/AppTopbar.vue'

const mobileNavOpen = ref(false)

function handleEscape(event: KeyboardEvent): void {
  if (event.key === 'Escape' && mobileNavOpen.value) {
    mobileNavOpen.value = false
  }
}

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
  <div class="app-shell">
    <AppSidebar :open="mobileNavOpen" @navigate="mobileNavOpen = false" />
    <div class="main-column">
      <AppTopbar :menu-open="mobileNavOpen" @toggle-menu="mobileNavOpen = !mobileNavOpen" />
      <main class="main-content">
        <RouterView />
      </main>
      <footer class="app-footer">
        <span>StockPilot <span class="footer-separator">·</span> GreenCross Pharmacy</span>
        <span>Inventory operations workspace</span>
      </footer>
    </div>
  </div>
</template>
