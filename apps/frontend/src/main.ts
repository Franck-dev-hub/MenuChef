import './assets/main.css'

import { createApp } from 'vue'
import App from './App.vue'
import { applyLocale, i18n } from './i18n'
import router from './router'

const app = createApp(App)

app.use(router)
app.use(i18n)
applyLocale(navigator.languages)

app.mount('#app')
