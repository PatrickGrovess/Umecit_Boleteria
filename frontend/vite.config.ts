import { defineConfig } from 'vite'
import react from '@vitejs/plugin-react'
import tailwindcss from '@tailwindcss/vite'

// Host-run Vite reaches the Docker-published Nginx port. Compose overrides this
// with its internal service hostname (`http://nginx:80`).
const backendTarget = process.env.VITE_PROXY_TARGET ?? 'http://127.0.0.1:8080'

export default defineConfig({
  plugins: [react(), tailwindcss()],
  server: {
    host: '0.0.0.0',
    port: 5173,
    strictPort: true,
    watch: { usePolling: true },
    proxy: Object.fromEntries(['/api', '/sanctum', '/login', '/register', '/logout', '/storage'].map((path) => [path, { target: backendTarget, changeOrigin: true }])),
  },
})
