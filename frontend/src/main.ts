import '@fontsource-variable/plus-jakarta-sans'
import '@fontsource-variable/jetbrains-mono'
import './assets/main.css'

import { createApp } from 'vue'
import { createPinia } from 'pinia'

import App from './App.vue'
import router from './router'
import { initializeAppearance } from './composables/useAppearance'
import { setApiAuthHandlers } from './services/apiClient'
import { useAuthStore } from './stores/auth'

initializeAppearance()

const app = createApp(App)
const pinia = createPinia()

app.use(pinia)

const authStore = useAuthStore(pinia)

setApiAuthHandlers({
  onUnauthorized: () => {
    const currentRoute = router.currentRoute.value
    const wasAuthenticated = Boolean(authStore.user)

    authStore.clearAuth()

    if (!currentRoute.matched.length || currentRoute.name === 'login' || !wasAuthenticated) {
      return
    }

    void router.replace({
      name: 'login',
      query: currentRoute.fullPath && currentRoute.fullPath !== '/' ? { redirect: currentRoute.fullPath } : {},
    })
  },
  onForbidden: (details) => {
    authStore.setForbiddenMessage(details.message || 'You do not have permission to perform this action.')
  },
})

app.use(router)

void router.isReady().then(() => {
  app.mount('#app')
})
