import './assets/main.css'

import { createApp } from 'vue'
import App from './App.vue'
import { i18n, startLocale } from './i18n'
import router from './router'

const app = createApp(App)

app.use(router)
app.use(i18n)
startLocale(navigator.languages)

app.mount('#app')
