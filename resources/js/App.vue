<script setup lang="ts">
import { RouterView } from 'vue-router'
import SiteHeader from '@/components/SiteHeader.vue'
</script>

<template>
  <div class="min-h-screen flex flex-col bg-canvas text-ink">
    <SiteHeader />
    <div class="flex-1">
      <RouterView />
    </div>
    <footer class="border-t border-hairline bg-surface/80 py-6 text-center font-mono text-[11.5px] text-muted">
      Legacya Sphere · Bekasi, Indonesia (GMT+7) · AI-Native Studio for Systems &amp; Brand
    </footer>
  </div>
</template>
