<script setup lang="ts">
import { RouterLink } from 'vue-router'
import { useLocale } from '@/i18n/useLocale'

const { locale, toggleLocale, t } = useLocale()
</script>

<template>
  <header class="sticky top-0 z-40 border-b border-hairline bg-canvas/90 backdrop-blur-md">
    <div class="mx-auto flex max-w-[1140px] items-center justify-between gap-3 px-4 py-3 sm:px-8">
      <RouterLink
        to="/"
        class="flex min-h-[44px] items-center gap-2.5 text-ink hover:text-navy"
      >
        <span class="flex h-8 w-8 items-center justify-center rounded-full border border-hairline bg-surface font-display text-lg font-semibold text-navy">
          L
        </span>
        <span class="font-sans text-[15px] font-semibold tracking-tight">
          Legacya Sphere
          <span class="hidden font-mono text-[11px] font-normal text-muted sm:inline">/ Audit</span>
        </span>
      </RouterLink>

      <div class="flex items-center gap-2 sm:gap-3">
        <RouterLink
          to="/"
          class="inline-flex min-h-[44px] items-center px-2.5 text-[13.5px] font-medium text-muted hover:text-ink"
        >
          {{ t.navNewAudit }}
        </RouterLink>
        <RouterLink
          to="/admin/leads"
          class="hidden min-h-[44px] items-center px-2.5 text-[13.5px] font-medium text-muted hover:text-ink sm:inline-flex"
        >
          {{ t.navAdmin }}
        </RouterLink>
        <button
          type="button"
          data-testid="lang-toggle"
          class="inline-flex min-h-[44px] min-w-[74px] items-center justify-center gap-1.5 rounded-lg border border-hairline bg-surface px-2.5 font-mono text-[12px] cursor-pointer hover:border-navy"
          @click="toggleLocale"
        >
          <span :class="locale === 'id' ? 'font-bold text-navy' : 'text-muted'">ID</span>
          <span class="text-hairline">|</span>
          <span :class="locale === 'en' ? 'font-bold text-navy' : 'text-muted'">EN</span>
        </button>
      </div>
    </div>
  </header>
</template>
