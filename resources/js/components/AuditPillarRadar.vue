<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { useLocale } from '@/i18n/useLocale'
import type { AuditScores } from '@/types/audit'

const props = defineProps<{
  scores: AuditScores
}>()

const { locale } = useLocale()
const mounted = ref(false)

onMounted(() => {
  requestAnimationFrame(() => {
    mounted.value = true
  })
})

const cx = 130
const cy = 115
const maxRadius = 76

const rings = [0.25, 0.5, 0.75, 1]

const axes = computed(() => [
  {
    key: 'mobile_perf' as const,
    label: locale.value === 'id' ? 'Mobile' : 'Mobile',
    angle: -Math.PI / 2,
    tx: cx,
    ty: cy - maxRadius - 14,
    anchor: 'middle',
  },
  {
    key: 'seo' as const,
    label: 'SEO',
    angle: 0,
    tx: cx + maxRadius + 12,
    ty: cy + 4,
    anchor: 'start',
  },
  {
    key: 'geo_ai' as const,
    label: 'AI / GEO',
    angle: Math.PI / 2,
    tx: cx,
    ty: cy + maxRadius + 20,
    anchor: 'middle',
  },
  {
    key: 'conversion' as const,
    label: locale.value === 'id' ? 'Konversi' : 'Convert',
    angle: Math.PI,
    tx: cx - maxRadius - 12,
    ty: cy + 4,
    anchor: 'end',
  },
])

function ringPoints(ratio: number): string {
  return axes.value
    .map((a) => {
      const x = cx + Math.cos(a.angle) * maxRadius * ratio
      const y = cy + Math.sin(a.angle) * maxRadius * ratio
      return `${x.toFixed(1)},${y.toFixed(1)}`
    })
    .join(' ')
}

const dataVertices = computed(() =>
  axes.value.map((a) => {
    const raw = Math.max(8, Math.min(100, props.scores[a.key] ?? 0))
    const factor = mounted.value ? raw / 100 : 0.12
    const x = cx + Math.cos(a.angle) * maxRadius * factor
    const y = cy + Math.sin(a.angle) * maxRadius * factor
    return {
      key: a.key,
      value: props.scores[a.key],
      x: Number(x.toFixed(1)),
      y: Number(y.toFixed(1)),
    }
  }),
)

const polygonPoints = computed(() =>
  dataVertices.value.map((v) => `${v.x},${v.y}`).join(' '),
)
</script>

<template>
  <div
    data-testid="audit-pillar-radar"
    class="flex flex-col items-center justify-center rounded-xl border border-hairline bg-canvas/55 p-4"
  >
    <p class="w-full font-mono text-[10.5px] font-semibold uppercase tracking-[0.14em] text-navy">
      {{ locale === 'id' ? 'Peta Keseimbangan 4 Pilar' : '4-Pillar Balance Radar' }}
    </p>
    <svg
      viewBox="0 0 260 232"
      class="mt-1 h-[200px] w-full max-w-[260px]"
      role="img"
      :aria-label="locale === 'id' ? 'Grafik radar skor empat pilar' : 'Four-pillar score radar chart'"
    >
      <defs>
        <radialGradient id="radarFill" cx="50%" cy="50%" r="50%">
          <stop offset="0%" stop-color="#2F4F7F" stop-opacity="0.34" />
          <stop offset="100%" stop-color="#2F4F7F" stop-opacity="0.12" />
        </radialGradient>
      </defs>

      <!-- Concentric grid diamonds -->
      <polygon
        v-for="r in rings"
        :key="r"
        :points="ringPoints(r)"
        fill="none"
        stroke="#D9CFBF"
        stroke-width="1"
        :stroke-dasharray="r < 1 ? '3 3' : undefined"
      />

      <!-- Axis spokes -->
      <line
        v-for="a in axes"
        :key="a.key"
        :x1="cx"
        :y1="cy"
        :x2="(cx + Math.cos(a.angle) * maxRadius).toFixed(1)"
        :y2="(cy + Math.sin(a.angle) * maxRadius).toFixed(1)"
        stroke="#D9CFBF"
        stroke-width="1"
      />

      <!-- Dynamic score polygon -->
      <polygon
        :points="polygonPoints"
        fill="url(#radarFill)"
        stroke="#2F4F7F"
        stroke-width="2"
        stroke-linejoin="round"
        class="transition-all duration-700 ease-out"
      />

      <!-- Vertex nodes -->
      <g v-for="v in dataVertices" :key="v.key">
        <circle
          :cx="v.x"
          :cy="v.y"
          r="5"
          fill="#FAF7F2"
          stroke="#2F4F7F"
          stroke-width="2"
          class="transition-all duration-700 ease-out"
        />
      </g>

      <!-- Axis Labels -->
      <text
        v-for="a in axes"
        :key="`lbl-${a.key}`"
        :x="a.tx"
        :y="a.ty"
        :text-anchor="a.anchor"
        class="fill-[#181818] font-mono text-[10px] font-semibold uppercase"
      >
        {{ a.label }} ({{ props.scores[a.key] }})
      </text>
    </svg>
  </div>
</template>
