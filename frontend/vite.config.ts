import { fileURLToPath, URL } from 'node:url'

import { defineConfig } from 'vite'
import vue from '@vitejs/plugin-vue'
import vueDevTools from 'vite-plugin-vue-devtools'

// https://vite.dev/config/
export default defineConfig({
  plugins: [vue(), vueDevTools()],
  resolve: {
    alias: {
      '@': fileURLToPath(new URL('./src', import.meta.url)),
    },
  },
  server: {
    strictPort: true,
    // En développement, /api est relayé vers l'API : le front et l'API partagent
    // la même origine (pas de CORS, cookie de renouvellement SameSite=Strict utilisable).
    proxy: {
      '/api': {
        target: process.env.API_PROXY_TARGET ?? 'http://localhost:8180',
        // Transmet l'adresse IP du navigateur (X-Forwarded-For) : journal d'audit et
        // limitation des tentatives de connexion (RG-SEC-03, RG-SEC-11)
        xfwd: true,
      },
    },
  },
})
