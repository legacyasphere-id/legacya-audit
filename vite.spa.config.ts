import { copyFileSync, existsSync } from 'node:fs'
import { fileURLToPath, URL } from 'node:url'
import { defineConfig } from 'vite'
import vue from '@vitejs/plugin-vue'

export default defineConfig({
  plugins: [
    vue(),
    {
      name: 'copy-cloudflare-redirects',
      closeBundle() {
        if (existsSync('public/_redirects')) {
          copyFileSync('public/_redirects', 'dist-spa/_redirects')
        }
      },
    },
  ],
  publicDir: false,
  resolve: {
    alias: {
      '@': fileURLToPath(new URL('./resources/js', import.meta.url)),
    },
  },
  build: {
    outDir: 'dist-spa',
    emptyOutDir: true,
  },
})
