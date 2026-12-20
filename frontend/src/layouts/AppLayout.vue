<script setup lang="ts">
import { ref } from 'vue'
import { RouterView } from 'vue-router'
import AppSidebar from '@/components/layout/AppSidebar.vue'
import AppTopbar from '@/components/layout/AppTopbar.vue'

const mobileNavOpen = ref(false)
</script>

<template>
  <div class="app-shell">
    <AppSidebar :open="mobileNavOpen" @navigate="mobileNavOpen = false" />
    <div class="main-column">
      <AppTopbar @toggle-menu="mobileNavOpen = !mobileNavOpen" />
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
