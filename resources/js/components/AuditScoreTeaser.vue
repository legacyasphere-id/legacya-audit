<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import AuditPillarRadar from '@/components/AuditPillarRadar.vue'
import { useLocale } from '@/i18n/useLocale'
import type { AuditPillar, AuditRecord } from '@/types/audit'

const props = defineProps<{
  audit: AuditRecord | null
  loading?: boolean
}>()

const emit = defineEmits<{
  unlock: []
  retry: []
}>()

const { locale, t } = useLocale()
const barsAnimated = ref(false)

onMounted(() => {
  requestAnimationFrame(() => {
    barsAnimated.value = true
  })
})

const pillarOrder: AuditPillar[] = ['mobile_perf', 'seo', 'geo_ai', 'conversion']

const isPolling = computed(
  () => props.loading || (props.audit && (props.audit.status === 'queued' || props.audit.status === 'running')),
)

const ringRadius = 30
const ringCircumference = 2 * Math.PI * ringRadius

const ringDashOffset = computed(() => {
  const score = Math.max(0, Math.min(100, props.audit?.scores?.overall ?? 0))
  const progress = barsAnimated.value ? score / 100 : 0
  return ringCircumference * (1 - progress)
})

function ringStrokeColor(score: number): string {
  if (score >= 80) return '#059669'
  if (score >= 55) return '#D97706'
  return '#DC2626'
}

function scoreTone(score: number): string {
  if (score >= 80) return 'text-emerald-800 bg-emerald-50 border-emerald-700/25'
  if (score >= 55) return 'text-amber-800 bg-amber-50 border-amber-700/25'
  return 'text-red-800 bg-red-50 border-red-700/25'
}
</script>

<template>
  <section data-testid="audit-score-teaser" class="animate-fade-up min-w-0 rounded-2xl border border-hairline bg-surface p-5 sm:p-7">
    <!-- Loading / Queued State with Animated Radar -->
    <div v-if="isPolling" data-testid="teaser-loading" class="py-10 text-center">
      <div class="relative mx-auto flex h-16 w-16 items-center justify-center">
        <div class="absolute inset-0 rounded-full border border-navy/25 animate-ping" />
        <svg viewBox="0 0 64 64" class="h-16 w-16" aria-hidden="true">
          <circle cx="32" cy="32" r="28" fill="none" stroke="#D9CFBF" stroke-width="1.5" />
          <circle cx="32" cy="32" r="16" fill="none" stroke="#D9CFBF" stroke-width="1" stroke-dasharray="3 3" />
          <g class="animate-radar-spin">
            <path d="M 32 32 L 32 4 A 28 28 0 0 1 56 18 Z" fill="rgba(47,79,127,0.22)" />
            <line x1="32" y1="32" x2="32" y2="4" stroke="#2F4F7F" stroke-width="2" />
          </g>
          <circle cx="32" cy="32" r="4" fill="#2F4F7F" />
        </svg>
      </div>
      <p class="mt-4 font-mono text-[12.5px] font-medium text-ink">{{ t.pollingLabel }}</p>
      <div class="mx-auto mt-4 flex max-w-md flex-wrap items-center justify-center gap-2 font-mono text-[10.5px] text-muted">
        <span class="rounded-md border border-hairline bg-canvas px-2.5 py-1">01 HTML &amp; TLS</span>
        <span class="rounded-md border border-hairline bg-canvas px-2.5 py-1">02 CWV Speed</span>
        <span class="rounded-md border border-hairline bg-canvas px-2.5 py-1">03 AI Bots &amp; Schema</span>
        <span class="rounded-md border border-hairline bg-canvas px-2.5 py-1">04 WhatsApp CTA</span>
      </div>
    </div>

    <!-- Empty State -->
    <div v-else-if="!props.audit" data-testid="teaser-empty" class="py-8 text-center text-[14px] text-muted">
      {{ locale === 'id' ? 'Belum ada data audit untuk ditampilkan.' : 'No audit data loaded yet.' }}
    </div>

    <!-- Failed State -->
    <div v-else-if="props.audit.status === 'failed'" data-testid="teaser-failed" class="py-6">
      <p class="font-mono text-[11px] font-semibold uppercase tracking-[0.14em] text-red-800">
        {{ t.failedTitle }}
      </p>
      <p class="mt-2 text-[14px] text-ink">
        {{ props.audit.error?.message || 'Target website could not be reached safely.' }}
      </p>
      <button
        type="button"
        class="mt-4 inline-flex min-h-[44px] items-center rounded-xl border border-hairline bg-canvas px-4 py-2 text-[13.5px] font-medium text-ink hover:border-navy cursor-pointer"
        @click="emit('retry')"
      >
        {{ t.retryBtn }}
      </button>
    </div>

    <!-- Completed Teaser Card -->
    <div v-else-if="props.audit.scores && props.audit.teaser" data-testid="teaser-completed">
      <div class="flex flex-wrap items-start justify-between gap-4 border-b border-hairline pb-4">
        <div class="min-w-0">
          <p class="font-mono text-[11px] font-semibold uppercase tracking-[0.14em] text-navy">
            {{ t.teaserTitle }} · {{ props.audit.normalized_host }}
          </p>
          <h2 class="mt-1 font-display text-3xl text-ink sm:text-4xl">
            {{ props.audit.brand_name }}
          </h2>
        </div>

        <!-- Animated Circular Score Ring + Grade Badge -->
        <div
          class="flex items-center gap-3 rounded-xl border px-3.5 py-2 tabular-nums"
          :class="scoreTone(props.audit.scores.overall)"
        >
          <div class="relative h-14 w-14 shrink-0">
            <svg viewBox="0 0 72 72" class="h-14 w-14 -rotate-90" aria-hidden="true">
              <circle cx="36" cy="36" :r="ringRadius" fill="none" stroke="currentColor" stroke-opacity="0.18" stroke-width="5.5" />
              <circle
                cx="36"
                cy="36"
                :r="ringRadius"
                fill="none"
                :stroke="ringStrokeColor(props.audit.scores.overall)"
                stroke-width="5.5"
                stroke-linecap="round"
                :stroke-dasharray="ringCircumference"
                :stroke-dashoffset="ringDashOffset"
                class="transition-all duration-700 ease-out"
              />
            </svg>
            <span class="absolute inset-0 flex items-center justify-center font-mono text-[15px] font-bold">
              {{ props.audit.scores.overall }}
            </span>
          </div>
          <div>
            <p class="font-mono text-xs font-semibold uppercase tracking-[0.08em]">
              /100 · Grade {{ props.audit.teaser.grade }}
            </p>
            <p class="mt-0.5 text-[11.5px] opacity-80">
              {{ locale === 'id' ? 'Skor Kesiapan Web & AI' : 'Web & AI Readiness' }}
            </p>
          </div>
        </div>
      </div>

      <p class="mt-4 text-[14.5px] leading-relaxed text-muted">
        {{ props.audit.teaser.executive_summary }}
      </p>

      <!-- Radar Visualization + 4-Pillar Score Grid -->
      <div class="mt-5 grid grid-cols-1 gap-4 lg:grid-cols-[0.42fr_0.58fr]">
        <AuditPillarRadar :scores="props.audit.scores" />

        <div class="grid grid-cols-1 gap-px overflow-hidden rounded-xl border border-hairline bg-hairline sm:grid-cols-2">
          <div
            v-for="pillar in pillarOrder"
            :key="pillar"
            class="flex flex-col justify-between bg-surface p-4"
          >
            <span class="font-mono text-[11px] uppercase tracking-[0.1em] text-muted">
              {{ t.pillars[pillar] }}
            </span>
            <div class="mt-2 flex items-baseline justify-between">
              <span class="font-mono text-2xl font-bold tabular-nums text-ink">
                {{ props.audit.scores[pillar] }}
              </span>
              <span class="font-mono text-[11px] text-muted">/100</span>
            </div>
            <div class="mt-2.5 h-1.5 w-full overflow-hidden rounded-full bg-canvas">
              <div
                class="h-full bg-navy transition-all duration-700 ease-out"
                :style="{ width: barsAnimated ? `${props.audit.scores[pillar]}%` : '0%' }"
              />
            </div>
          </div>
        </div>
      </div>

      <!-- 1 Unlocked Priority Gap -->
      <div
        v-if="props.audit.teaser.preview_gap"
        class="mt-5 rounded-xl border border-hairline bg-canvas/70 p-4"
      >
        <span class="font-mono text-[10.5px] font-semibold uppercase tracking-[0.14em] text-navy">
          {{ t.previewGapLabel }}
        </span>
        <h3 class="mt-1 text-[15px] font-semibold text-ink">
          {{ props.audit.teaser.preview_gap.title }}
        </h3>
        <p class="mt-1 text-[13.5px] text-muted">
          {{ props.audit.teaser.preview_gap.impact }}
        </p>
      </div>

      <!-- Locked Gate CTA -->
      <div
        v-if="!props.audit.is_unlocked_for_viewer"
        data-testid="teaser-locked-gate"
        class="mt-5 flex flex-col items-stretch justify-between gap-3 rounded-xl border border-hairline bg-[#17181B] p-5 text-white sm:flex-row sm:items-center"
      >
        <div class="min-w-0">
          <p class="font-mono text-[11px] uppercase tracking-[0.14em] text-[#8FAEE0]">
            +{{ props.audit.teaser.counts.locked_items }} {{ t.lockedNotice }}
          </p>
          <p class="mt-1 text-[13.5px] text-white/80">
            {{
              locale === 'id'
                ? `${props.audit.teaser.counts.fail} gagal · ${props.audit.teaser.counts.warn} peringatan · ${props.audit.teaser.counts.pass} lolos`
                : `${props.audit.teaser.counts.fail} failed · ${props.audit.teaser.counts.warn} warnings · ${props.audit.teaser.counts.pass} passed`
            }}
          </p>
        </div>
        <button
          type="button"
          data-testid="open-unlock-modal-btn"
          class="inline-flex min-h-[46px] shrink-0 items-center justify-center rounded-xl bg-navy px-5 py-2.5 text-[14px] font-semibold text-white hover:bg-navy-dark cursor-pointer"
          @click="emit('unlock')"
        >
          {{ t.unlockBtn }}
        </button>
      </div>
    </div>
  </section>
</template>
