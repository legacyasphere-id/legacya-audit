<script setup lang="ts">
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import { ApiError, createAudit } from '@/api/client'
import AuditSubmitForm from '@/components/AuditSubmitForm.vue'
import HeroAuditShowcase from '@/components/HeroAuditShowcase.vue'
import { useLocale } from '@/i18n/useLocale'
import type { AuditCategory, Locale } from '@/types/audit'

const router = useRouter()
const { t, locale } = useLocale()

const submitting = ref(false)
const serverError = ref<string | null>(null)

async function onFormSubmit(payload: {
  brand_name: string
  category: AuditCategory
  website_url: string
  locale: Locale
  company_fax: string
}) {
  submitting.value = true
  serverError.value = null
  try {
    const res = await createAudit(payload)
    await router.push(`/audit/${res.data.public_id}`)
  } catch (err) {
    if (err instanceof ApiError) {
      const firstFieldErr = Object.values(err.fieldErrors)[0]?.[0]
      serverError.value = firstFieldErr || err.message
    } else {
      serverError.value = 'Network error while starting audit.'
    }
  } finally {
    submitting.value = false
  }
}
</script>

<template>
  <main class="mx-auto max-w-[1140px] px-4 py-10 sm:px-8 sm:py-16">
    <div class="grid grid-cols-1 items-start gap-8 lg:grid-cols-[1.08fr_0.92fr] lg:gap-12">
      <!-- Left Editorial Pitch -->
      <div class="animate-fade-up min-w-0">
        <div class="inline-flex items-center gap-2 rounded-full border border-hairline bg-surface px-3 py-1">
          <span class="h-2 w-2 rounded-full bg-navy animate-pulse" />
          <p class="font-mono text-[11px] font-semibold uppercase tracking-[0.14em] text-navy">
            {{ t.eyebrow }}
          </p>
        </div>
        <h1 class="mt-4 font-display text-[clamp(2.35rem,5vw,4.1rem)] leading-[1.02] tracking-tight text-ink">
          <span class="block">{{ t.heroTitleLine1 }}</span>
          <span class="block italic text-navy">{{ t.heroTitleAccent }}</span>
        </h1>
        <p class="mt-4 max-w-[52ch] text-[16px] leading-relaxed text-muted">
          {{ t.heroSub }}
        </p>

        <!-- Architectural 1px Hairline Method Strip -->
        <div class="mt-8 grid grid-cols-1 gap-px overflow-hidden rounded-2xl border border-hairline bg-hairline sm:grid-cols-3">
          <div class="bg-surface p-4 transition-colors hover:bg-canvas/40">
            <span class="font-mono text-[11px] font-semibold text-navy">01. CWV &amp; MOBILE</span>
            <p class="mt-1 text-[13px] text-muted">
              {{ locale === 'id' ? 'Waktu respons HTML, skrip pemblokir, dan kesiapan layar HP.' : 'HTML response speed, blocking scripts, and mobile viewport hygiene.' }}
            </p>
          </div>
          <div class="bg-surface p-4 transition-colors hover:bg-canvas/40">
            <span class="font-mono text-[11px] font-semibold text-navy">02. AI / GEO SCHEMA</span>
            <p class="mt-1 text-[13px] text-muted">
              {{ locale === 'id' ? 'Akses GPTBot/Perplexity, JSON-LD entitas, dan ringkasan /llms.txt.' : 'GPTBot/Perplexity crawler rules, JSON-LD schema, and /llms.txt.' }}
            </p>
          </div>
          <div class="bg-surface p-4 transition-colors hover:bg-canvas/40">
            <span class="font-mono text-[11px] font-semibold text-navy">03. WHATSAPP FUNNEL</span>
            <p class="mt-1 text-[13px] text-muted">
              {{ locale === 'id' ? 'Jalur inquiry cepat agar trafik kampanye berubah menjadi prospek.' : 'Frictionless WhatsApp and inquiry paths that turn visits into leads.' }}
            </p>
          </div>
        </div>
      </div>

      <!-- Right Form -->
      <div class="animate-fade-up" style="animation-delay: 80ms;">
        <AuditSubmitForm
          :loading="submitting"
          :server-error="serverError"
          @submit="onFormSubmit"
        />
      </div>
    </div>

    <!-- Animated Isometric Architecture & Sample Diagnostic Output -->
    <HeroAuditShowcase />
  </main>
</template>
