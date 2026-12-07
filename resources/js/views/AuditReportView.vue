<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { ApiError, downloadAuditPdf, fetchAudit, unlockAudit } from '@/api/client'
import AuditScoreTeaser from '@/components/AuditScoreTeaser.vue'
import LeadUnlockModal from '@/components/LeadUnlockModal.vue'
import { useLocale } from '@/i18n/useLocale'
import type { AuditPillar, AuditRecord } from '@/types/audit'
import { buildLegacyaSprintWhatsAppUrl } from '@/utils/whatsapp'

const route = useRoute()
const router = useRouter()
const { locale, t } = useLocale()

const audit = ref<AuditRecord | null>(null)
const loading = ref(true)
const pageError = ref<string | null>(null)
const unlockModalOpen = ref(false)
const unlocking = ref(false)
const unlockError = ref<string | null>(null)
const selectedPillar = ref<'all' | AuditPillar>('all')

let pollTimer: ReturnType<typeof setTimeout> | null = null

const publicId = computed(() => String(route.params.publicId || ''))

async function loadAudit() {
  try {
    const res = await fetchAudit(publicId.value)
    audit.value = res.data
    pageError.value = null

    if (res.data.status === 'queued' || res.data.status === 'running') {
      pollTimer = setTimeout(loadAudit, 1800)
    }
  } catch (err) {
    pageError.value = err instanceof ApiError ? err.message : 'Unable to load audit report.'
  } finally {
    loading.value = false
  }
}

async function handleUnlockSubmit(payload: {
  contact_name: string
  company_name?: string
  whatsapp?: string
  email?: string
  consent_marketing: boolean
  sprint_interest: string
}) {
  if (!audit.value) return
  unlocking.value = true
  unlockError.value = null
  try {
    const res = await unlockAudit(audit.value.public_id, payload)
    audit.value = res.data
    unlockModalOpen.value = false
  } catch (err) {
    if (err instanceof ApiError) {
      const firstErr = Object.values(err.fieldErrors)[0]?.[0]
      unlockError.value = firstErr || err.message
    } else {
      unlockError.value = 'Could not unlock report.'
    }
  } finally {
    unlocking.value = false
  }
}

const filteredChecks = computed(() => {
  const checks = audit.value?.full_report?.checks ?? []
  if (selectedPillar.value === 'all') return checks
  return checks.filter((c) => c.pillar === selectedPillar.value)
})

async function onDownloadPdf() {
  if (!audit.value) return
  try {
    await downloadAuditPdf(audit.value.public_id, audit.value.normalized_host)
  } catch (err) {
    pageError.value = err instanceof ApiError ? err.message : 'Unable to download PDF report.'
  }
}

const sprintWhatsappUrl = computed(() => {
  if (!audit.value) return '#'
  const reportUrl = typeof window !== 'undefined' ? window.location.href : ''
  return buildLegacyaSprintWhatsAppUrl(audit.value, reportUrl, locale.value)
})

function severityBadge(sev: string): string {
  if (sev === 'pass') return 'bg-emerald-50 text-emerald-800 border-emerald-700/25'
  if (sev === 'warn') return 'bg-amber-50 text-amber-800 border-amber-700/25'
  return 'bg-red-50 text-red-800 border-red-700/25'
}

onMounted(() => {
  void loadAudit()
})

onBeforeUnmount(() => {
  if (pollTimer) clearTimeout(pollTimer)
})
</script>

<template>
  <main class="mx-auto max-w-[1140px] space-y-8 px-4 py-8 sm:px-8 sm:py-12">
    <div
      v-if="pageError"
      role="alert"
      class="rounded-2xl border border-red-700/30 bg-red-50 p-5 text-[14px] text-red-900"
    >
      {{ pageError }}
    </div>

    <AuditScoreTeaser
      v-else
      :audit="audit"
      :loading="loading"
      @unlock="unlockModalOpen = true"
      @retry="router.push('/')"
    />

    <!-- Unlocked Full Diagnostic Section -->
    <section
      v-if="audit?.is_unlocked_for_viewer && audit.full_report"
      data-testid="unlocked-full-report"
      class="space-y-8"
    >
      <!-- Action Bar -->
      <div class="flex flex-col justify-between gap-3 rounded-2xl border border-hairline bg-[#17181B] p-5 text-white sm:flex-row sm:items-center sm:p-6">
        <div class="min-w-0">
          <p class="font-mono text-[11px] uppercase tracking-[0.14em] text-[#8FAEE0]">
            {{ audit.full_report.recommended_sprint.track }} · {{ audit.full_report.recommended_sprint.timeline }}
          </p>
          <p class="mt-1 text-[14px] text-white/85">
            {{ audit.full_report.recommended_sprint.summary }}
          </p>
        </div>
        <div class="flex flex-wrap gap-2.5 shrink-0">
          <button
            type="button"
            class="inline-flex min-h-[44px] items-center justify-center rounded-xl border border-white/20 bg-white/10 px-4 py-2 text-[13.5px] font-medium text-white hover:bg-white/15 cursor-pointer"
            @click="onDownloadPdf"
          >
            {{ t.downloadPdf }}
          </button>
          <a
            :href="sprintWhatsappUrl"
            target="_blank"
            rel="noopener noreferrer"
            data-testid="report-sprint-wa-cta"
            class="inline-flex min-h-[44px] items-center justify-center rounded-xl bg-navy px-5 py-2 text-[13.5px] font-semibold text-white hover:bg-navy-dark"
          >
            {{ t.sprintCta }}
          </a>
        </div>
      </div>

      <!-- Top 3 Priority Gaps -->
      <div>
        <h2 class="font-display text-2xl text-ink sm:text-3xl">{{ t.priorityGapsTitle }}</h2>
        <div class="mt-4 grid grid-cols-1 gap-px overflow-hidden rounded-2xl border border-hairline bg-hairline md:grid-cols-3">
          <article
            v-for="(gap, idx) in audit.full_report.priority_gaps"
            :key="idx"
            class="flex flex-col justify-between bg-surface p-5"
          >
            <div>
              <span class="font-mono text-[11px] font-semibold text-navy">0{{ idx + 1 }}. PRIORITY</span>
              <h3 class="mt-2 text-[16px] font-semibold text-ink">{{ gap.title }}</h3>
              <p class="mt-2 text-[13.5px] leading-relaxed text-muted">{{ gap.impact }}</p>
            </div>
            <div class="mt-4 border-t border-hairline pt-3">
              <span class="block font-mono text-[10.5px] uppercase tracking-[0.12em] text-navy">Sprint Fix</span>
              <p class="mt-1 text-[13px] text-ink">{{ gap.sprint_fix }}</p>
            </div>
          </article>
        </div>
      </div>

      <!-- Full 14-Item Checklist -->
      <div class="rounded-2xl border border-hairline bg-surface p-5 sm:p-7">
        <div class="flex flex-col justify-between gap-3 border-b border-hairline pb-4 sm:flex-row sm:items-center">
          <h2 class="font-display text-2xl text-ink">{{ t.fullChecklistTitle }}</h2>
          <div class="flex flex-wrap gap-1.5">
            <button
              v-for="pil in (['all', 'mobile_perf', 'seo', 'geo_ai', 'conversion'] as const)"
              :key="pil"
              type="button"
              class="min-h-[38px] rounded-lg border px-3 py-1.5 font-mono text-[11.5px] cursor-pointer"
              :class="
                selectedPillar === pil
                  ? 'border-navy bg-navy text-white'
                  : 'border-hairline bg-canvas/60 text-muted hover:text-ink'
              "
              @click="selectedPillar = pil"
            >
              {{ pil === 'all' ? t.filterAll : t.pillars[pil] }}
            </button>
          </div>
        </div>

        <div v-if="filteredChecks.length === 0" class="py-8 text-center text-[14px] text-muted">
          {{ t.emptyChecks }}
        </div>

        <div v-else class="divide-y divide-hairline">
          <div
            v-for="item in filteredChecks"
            :key="item.check_key"
            class="grid grid-cols-1 gap-3 py-4 md:grid-cols-[140px_1fr_1.1fr]"
          >
            <div>
              <span
                class="inline-flex rounded-md border px-2.5 py-1 font-mono text-[11px] font-semibold uppercase tabular-nums"
                :class="severityBadge(item.severity)"
              >
                {{ item.severity }} · {{ item.earned_points }}/{{ item.weight }}
              </span>
            </div>
            <div class="min-w-0">
              <p class="text-[14.5px] font-semibold text-ink">{{ item.label }}</p>
              <p v-if="item.evidence_snippet" class="mt-1 break-words font-mono text-[11.5px] text-muted">
                {{ item.evidence_snippet }}
              </p>
            </div>
            <div class="min-w-0 text-[13.5px] leading-relaxed text-muted">
              {{ item.fix_recommendation }}
            </div>
          </div>
        </div>
      </div>
    </section>

    <LeadUnlockModal
      v-if="audit"
      :open="unlockModalOpen"
      :audit="audit"
      :loading="unlocking"
      :server-error="unlockError"
      @close="unlockModalOpen = false"
      @submit="handleUnlockSubmit"
    />
  </main>
</template>
