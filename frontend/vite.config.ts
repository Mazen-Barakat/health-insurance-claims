import { defineConfig } from 'vite'
import react from '@vitejs/plugin-react'

/**
 * Address the dev server forwards `/api` requests to. Inside Docker this is
 * the nginx service; outside Docker it falls back to the published API port.
 */
const apiProxyTarget = process.env.API_PROXY_TARGET ?? 'http://localhost:8080'

// https://vite.dev/config/
export default defineConfig({
  plugins: [react()],
  server: {
    host: '0.0.0.0',
    port: 5173,
    strictPort: true,
    watch: {
      usePolling: process.env.CHOKIDAR_USEPOLLING === 'true',
    },
    proxy: {
      '/api': {
        target: apiProxyTarget,
        changeOrigin: true,
      },
    },
  },
})
