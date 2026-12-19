import { fileURLToPath, URL } from 'node:url'

import { defineConfig, loadEnv } from 'vite'
import vue from '@vitejs/plugin-vue'
import vueDevTools from 'vite-plugin-vue-devtools'

export default defineConfig(({ mode }) => {
  // No VITE_ prefix: the API address stays on the server, out of the browser bundle.
  const env = loadEnv(mode, process.cwd(), '')
  const api = {
    target: env.API_PROXY_TARGET || 'http://localhost:8000',
    // Keeps the front's Host: the session cookie stays on its domain, no CORS.
    changeOrigin: false,
  }

  return {
    plugins: [vue(), vueDevTools()],
    // Without these vue-i18n flags, the console warns and the bundle keeps the legacy API.
    define: {
      __VUE_I18N_LEGACY_API__: false,
      __VUE_I18N_FULL_INSTALL__: true,
      __INTLIFY_PROD_DEVTOOLS__: false,
    },
    resolve: {
      alias: {
        '@': fileURLToPath(new URL('./src', import.meta.url)),
      },
    },
    server: {
      // Reachable from outside the Node container.
      host: true,
      port: 5173,
      strictPort: true,
      // A test browser on the Compose network calls the dev server by its service name.
      allowedHosts: ['frontend'],
      proxy: {
        '/api': api,
        // The API docs page loads its styles and scripts from the API's public bundles.
        '/bundles': api,
      },
    },
  }
})
