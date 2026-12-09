import { copyFileSync, existsSync } from 'node:fs'
import { fileURLToPath, URL } from 'node:url'
import { defineConfig } from 'vite'
import vue from '@vitejs/plugin-vue'

export default defineConfig({
  plugins: [
    vue(),
    {
      name: 'copy-static-root-assets',
      closeBundle() {
        for (const file of ['_redirects', 'llms.txt', 'robots.txt', 'favicon.ico']) {
          if (existsSync(`public/${file}`)) {
            copyFileSync(`public/${file}`, `dist-spa/${file}`)
          }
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
