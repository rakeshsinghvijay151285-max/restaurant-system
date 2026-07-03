import { defineConfig } from 'vite'
import react from '@vitejs/plugin-react'

/** Vite config: React, proxy to Laravel API in dev for CORS-free requests */
export default defineConfig({
  plugins: [react()],
  server: {
    port: 3000,
    proxy: {
      '/api': {
        target: 'http://localhost:8000',
        changeOrigin: true,
      },
      '/sanctum': {
        target: 'http://localhost:8000',
        changeOrigin: true,
      },
    },
  },
})
