import '@fontsource-variable/plus-jakarta-sans'
import '@fontsource-variable/jetbrains-mono'
import './assets/main.css'

import { createApp } from 'vue'
import { createPinia } from 'pinia'

import App from './App.vue'
import router from './router'
import { initializeAppearance } from './composables/useAppearance'

initializeAppearance()

const app = createApp(App)

app.use(createPinia())
app.use(router)

app.mount('#app')
