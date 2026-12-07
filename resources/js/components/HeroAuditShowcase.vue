<script setup lang="ts">
import { useLocale } from '@/i18n/useLocale'

const { locale } = useLocale()

const sampleBars = [
  { key: 'CWV', labelId: 'Mobile & CWV', labelEn: 'Mobile & CWV', score: 88, color: 'bg-emerald-400' },
  { key: 'SEO', labelId: 'SEO Teknis', labelEn: 'Technical SEO', score: 91, color: 'bg-[#6D93CE]' },
  { key: 'GEO', labelId: 'Visibilitas AI', labelEn: 'AI Visibility', score: 78, color: 'bg-amber-300' },
  { key: 'WA', labelId: 'Jalur WhatsApp', labelEn: 'WhatsApp CTA', score: 86, color: 'bg-emerald-400' },
]
</script>

<template>
  <section
    data-testid="hero-audit-showcase"
    class="animate-fade-up mt-10 overflow-hidden rounded-2xl border border-ink/15 bg-[#17181B] text-white shadow-sm"
  >
    <div class="grid grid-cols-1 lg:grid-cols-[1.15fr_0.85fr]">
      <!-- Left: Precision Code-Rendered Architectural Visual & Scan Beam -->
      <div class="relative overflow-hidden border-b border-white/10 p-6 sm:p-8 lg:border-b-0 lg:border-r">
        <div
          class="pointer-events-none absolute -right-16 -top-16 h-64 w-64 rounded-full opacity-35 blur-3xl"
          style="background: radial-gradient(circle, #2F4F7F 0%, transparent 70%);"
        />

        <div class="flex items-center justify-between gap-3">
          <div class="flex items-center gap-2">
            <span class="h-2 w-2 rounded-full bg-emerald-400 animate-pulse" />
            <span class="font-mono text-[11px] uppercase tracking-[0.14em] text-[#8FAEE0]">
              {{ locale === 'id' ? 'ARSITEKTUR PEMINDAIAN · 14 SINYAL' : 'SCAN ARCHITECTURE · 14 SIGNALS' }}
            </span>
          </div>
          <span class="rounded-md border border-white/15 bg-white/5 px-2 py-0.5 font-mono text-[10.5px] text-white/70">
            SSRF-SAFE · 30s
          </span>
        </div>

        <!-- Isometric Wireframe & Optical Radar Illustration (100% Vector Precision) -->
        <div class="relative mt-5 rounded-xl border border-white/10 bg-[#101114] p-4">
          <svg
            viewBox="0 0 560 250"
            class="h-auto w-full"
            role="img"
            :aria-label="locale === 'id' ? 'Ilustrasi pemindaian website dan sitasi AI' : 'Website and AI citation scanning illustration'"
          >
            <defs>
              <linearGradient id="beamGrad" x1="0" y1="0" x2="0" y2="1">
                <stop offset="0%" stop-color="#60A5FA" stop-opacity="0" />
                <stop offset="50%" stop-color="#60A5FA" stop-opacity="0.35" />
                <stop offset="100%" stop-color="#93C5FD" stop-opacity="0.85" />
              </linearGradient>
              <linearGradient id="cardSurface" x1="0" y1="0" x2="1" y2="1">
                <stop offset="0%" stop-color="#22252B" />
                <stop offset="100%" stop-color="#17191D" />
              </linearGradient>
              <pattern id="smallGrid" width="20" height="20" patternUnits="userSpaceOnUse">
                <path d="M 20 0 L 0 0 0 20" fill="none" stroke="rgba(255,255,255,0.04)" stroke-width="1" />
              </pattern>
            </defs>

            <!-- Background architectural grid -->
            <rect width="560" height="250" rx="8" fill="url(#smallGrid)" />

            <!-- Browser Frame Card -->
            <rect x="22" y="22" width="276" height="206" rx="10" fill="url(#cardSurface)" stroke="rgba(255,255,255,0.14)" />
            <rect x="22" y="22" width="276" height="26" rx="10" fill="rgba(255,255,255,0.04)" />
            <circle cx="38" cy="35" r="3.5" fill="#EF4444" fill-opacity="0.7" />
            <circle cx="50" cy="35" r="3.5" fill="#F59E0B" fill-opacity="0.7" />
            <circle cx="62" cy="35" r="3.5" fill="#10B981" fill-opacity="0.7" />
            <rect x="78" y="30" width="142" height="10" rx="5" fill="rgba(255,255,255,0.08)" />

            <!-- Wireframe Skeleton Blocks Inside Browser -->
            <rect x="38" y="62" width="120" height="10" rx="3" fill="#8FAEE0" fill-opacity="0.5" />
            <rect x="38" y="80" width="220" height="16" rx="4" fill="rgba(255,255,255,0.85)" />
            <rect x="38" y="102" width="178" height="10" rx="3" fill="rgba(255,255,255,0.28)" />

            <!-- Two feature wireframe tiles -->
            <rect x="38" y="128" width="114" height="54" rx="6" fill="rgba(47,79,127,0.28)" stroke="rgba(143,174,224,0.35)" />
            <rect x="48" y="140" width="52" height="7" rx="2" fill="#8FAEE0" />
            <rect x="48" y="154" width="84" height="6" rx="2" fill="rgba(255,255,255,0.3)" />
            <rect x="48" y="165" width="66" height="6" rx="2" fill="rgba(255,255,255,0.2)" />

            <rect x="164" y="128" width="118" height="54" rx="6" fill="rgba(16,185,129,0.14)" stroke="rgba(16,185,129,0.35)" />
            <rect x="174" y="140" width="58" height="7" rx="2" fill="#34D399" />
            <rect x="174" y="154" width="88" height="6" rx="2" fill="rgba(255,255,255,0.3)" />
            <rect x="174" y="165" width="70" height="6" rx="2" fill="rgba(255,255,255,0.2)" />

            <!-- Bottom WhatsApp CTA Pill inside wireframe -->
            <rect x="38" y="194" width="136" height="22" rx="6" fill="#2F4F7F" />
            <text x="54" y="209" fill="#FFFFFF" class="font-mono text-[9.5px] font-semibold">WA_CTA: READY</text>

            <!-- Animated Laser Scan Beam across Browser Frame -->
            <g class="animate-scan-beam">
              <rect x="24" y="26" width="272" height="18" fill="url(#beamGrad)" />
              <line x1="24" y1="44" x2="296" y2="44" stroke="#93C5FD" stroke-width="1.5" />
            </g>

            <!-- Data flow connectors from browser to Optical AI Radar -->
            <path
              d="M 298 92 C 330 92, 336 86, 366 86"
              fill="none"
              stroke="#60A5FA"
              stroke-width="1.5"
              stroke-dasharray="4 4"
              class="animate-dash-flow"
            />
            <path
              d="M 298 134 C 330 134, 336 134, 366 134"
              fill="none"
              stroke="#34D399"
              stroke-width="1.5"
              stroke-dasharray="4 4"
              class="animate-dash-flow"
            />
            <path
              d="M 298 178 C 330 178, 336 184, 366 184"
              fill="none"
              stroke="#FBBF24"
              stroke-width="1.5"
              stroke-dasharray="4 4"
              class="animate-dash-flow"
            />

            <!-- Optical AI Radar Dial on Right -->
            <g transform="translate(450, 125)">
              <circle r="76" fill="rgba(47,79,127,0.12)" stroke="rgba(255,255,255,0.12)" />
              <circle r="54" fill="none" stroke="rgba(255,255,255,0.10)" stroke-dasharray="3 3" />
              <circle r="32" fill="none" stroke="rgba(143,174,224,0.28)" />
              <line x1="-76" y1="0" x2="76" y2="0" stroke="rgba(255,255,255,0.08)" />
              <line x1="0" y1="-76" x2="0" y2="76" stroke="rgba(255,255,255,0.08)" />

              <!-- Rotating radar sweep -->
              <g class="animate-radar-spin">
                <path d="M 0 0 L 0 -76 A 76 76 0 0 1 65 -38 Z" fill="rgba(96, 165, 250, 0.22)" />
                <line x1="0" y1="0" x2="0" y2="-76" stroke="#93C5FD" stroke-width="1.5" />
              </g>

              <!-- Signal Blips -->
              <circle cx="-28" cy="-34" r="4" fill="#34D399" class="animate-pulse-node" />
              <circle cx="38" cy="24" r="4" fill="#60A5FA" class="animate-pulse-node" />
              <circle cx="-18" cy="40" r="4" fill="#FBBF24" class="animate-pulse-node" />

              <!-- Center Score Node -->
              <circle r="22" fill="#17181B" stroke="#8FAEE0" stroke-width="1.5" />
              <text x="0" y="5" text-anchor="middle" fill="#FFFFFF" class="font-mono text-[14px] font-bold">86</text>
            </g>

            <!-- Exact Label Pills on Connector Endpoints -->
            <g transform="translate(332, 34)">
              <rect width="102" height="20" rx="5" fill="#1F242D" stroke="rgba(255,255,255,0.15)" />
              <text x="8" y="13" fill="#34D399" class="font-mono text-[9px] font-semibold">GPTBot: ALLOW</text>
            </g>
            <g data-testid="llms-jsonld-badge" transform="translate(324, 206)">
              <rect width="126" height="20" rx="5" fill="#1F242D" stroke="rgba(255,255,255,0.15)" />
              <text x="10" y="13" fill="#8FAEE0" class="font-mono text-[9px] font-semibold">/llms.txt · JSON-LD</text>
            </g>
          </svg>
        </div>
      </div>

      <!-- Right: Sample Output & Real Diagnostic Deliverables -->
      <div class="flex flex-col justify-between p-6 sm:p-8">
        <div>
          <p class="font-mono text-[11px] font-semibold uppercase tracking-[0.14em] text-[#8FAEE0]">
            {{ locale === 'id' ? 'CONTOH OUTPUT LAPORAN' : 'SAMPLE DIAGNOSTIC OUTPUT' }}
          </p>
          <h2 class="mt-2 font-display text-2xl leading-tight text-white sm:text-3xl">
            {{
              locale === 'id'
                ? 'Skor jelas, bukti teknis, dan checklist siap eksekusi.'
                : 'Clear scoring, technical proof, and an actionable fix checklist.'
            }}
          </h2>

          <div class="mt-5 space-y-3">
            <div v-for="bar in sampleBars" :key="bar.key">
              <div class="flex items-center justify-between text-[12px]">
                <span class="font-mono text-white/80">{{ locale === 'id' ? bar.labelId : bar.labelEn }}</span>
                <span class="font-mono font-semibold tabular-nums text-white">{{ bar.score }}/100</span>
              </div>
              <div class="mt-1.5 h-1.5 w-full overflow-hidden rounded-full bg-white/10">
                <div class="h-full rounded-full transition-all duration-700" :class="bar.color" :style="{ width: `${bar.score}%` }" />
              </div>
            </div>
          </div>
        </div>

        <div class="mt-6 grid grid-cols-3 gap-2 border-t border-white/10 pt-4 text-center">
          <div class="rounded-lg border border-white/10 bg-white/5 px-2 py-2.5">
            <p class="font-mono text-sm font-bold text-white">14</p>
            <p class="mt-0.5 font-mono text-[10px] uppercase text-white/60">
              {{ locale === 'id' ? 'Cek Teknis' : 'Checks' }}
            </p>
          </div>
          <div class="rounded-lg border border-white/10 bg-white/5 px-2 py-2.5">
            <p class="font-mono text-sm font-bold text-white">PDF</p>
            <p class="mt-0.5 font-mono text-[10px] uppercase text-white/60">
              {{ locale === 'id' ? 'Ekspor A4' : 'A4 Export' }}
            </p>
          </div>
          <div class="rounded-lg border border-white/10 bg-white/5 px-2 py-2.5">
            <p class="font-mono text-sm font-bold text-emerald-400">WA</p>
            <p class="mt-0.5 font-mono text-[10px] uppercase text-white/60">
              {{ locale === 'id' ? 'Jalur Fix' : 'Fix Sprint' }}
            </p>
          </div>
        </div>
      </div>
    </div>
  </section>
</template>
