<script setup lang="ts">
import { computed } from 'vue'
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

const pillarOrder: AuditPillar[] = ['mobile_perf', 'seo', 'geo_ai', 'conversion']

const isPolling = computed(
  () => props.loading || (props.audit && (props.audit.status === 'queued' || props.audit.status === 'running')),
)

function scoreTone(score: number): string {
  if (score >= 80) return 'text-emerald-800 bg-emerald-50 border-emerald-700/25'
  if (score >= 55) return 'text-amber-800 bg-amber-50 border-amber-700/25'
  return 'text-red-800 bg-red-50 border-red-700/25'
}
</script>

<template>
  <section data-testid="audit-score-teaser" class="min-w-0 rounded-2xl border border-hairline bg-surface p-5 sm:p-7">
    <!-- Loading / Queued State -->
    <div v-if="isPolling" data-testid="teaser-loading" class="py-10 text-center">
      <div class="mx-auto h-7 w-7 animate-spin rounded-full border-2 border-hairline border-t-navy" />
      <p class="mt-3 font-mono text-[12.5px] text-muted">{{ t.pollingLabel }}</p>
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

        <div
          class="flex items-baseline gap-2 rounded-xl border px-4 py-2 tabular-nums"
          :class="scoreTone(props.audit.scores.overall)"
        >
          <span class="font-mono text-2xl font-bold">{{ props.audit.scores.overall }}</span>
          <span class="font-mono text-xs">/100 · Grade {{ props.audit.teaser.grade }}</span>
        </div>
      </div>

      <p class="mt-4 text-[14.5px] leading-relaxed text-muted">
        {{ props.audit.teaser.executive_summary }}
      </p>

      <!-- Architectural 1px Hairline 4-Pillar Grid -->
      <div class="mt-5 grid grid-cols-1 gap-px overflow-hidden rounded-xl border border-hairline bg-hairline sm:grid-cols-2 lg:grid-cols-4">
        <div
          v-for="pillar in pillarOrder"
          :key="pillar"
          class="flex flex-col justify-between bg-surface p-4"
        >
          <span class="font-mono text-[11px] uppercase tracking-[0.1em] text-muted">
            {{ t.pillars[pillar] }}
          </span>
          <div class="mt-2 flex items-baseline justify-between">
            <span class="font-mono text-xl font-bold tabular-nums text-ink">
              {{ props.audit.scores[pillar] }}
            </span>
            <span class="font-mono text-[11px] text-muted">/100</span>
          </div>
          <div class="mt-2 h-1.5 w-full overflow-hidden rounded-full bg-canvas">
            <div
              class="h-full bg-navy transition-all duration-300"
              :style="{ width: `${props.audit.scores[pillar]}%` }"
            />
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
