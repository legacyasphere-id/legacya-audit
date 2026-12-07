import type { AuditRecord, Locale } from '@/types/audit'

export function normalizeIndonesianWhatsApp(raw: string): string | null {
  const cleaned = raw.trim().replace(/[^0-9+]/g, '')
  if (!cleaned) return null

  let normalized = cleaned
  if (normalized.startsWith('08')) {
    normalized = '+62' + normalized.slice(1)
  } else if (normalized.startsWith('62')) {
    normalized = '+' + normalized
  } else if (normalized.startsWith('8')) {
    normalized = '+62' + normalized
  } else if (!normalized.startsWith('+')) {
    normalized = '+' + normalized
  }

  if (!/^\+[1-9][0-9]{7,15}$/.test(normalized)) {
    return null
  }

  return normalized
}

export function buildLegacyaSprintWhatsAppUrl(
  audit: AuditRecord,
  reportUrl: string,
  locale: Locale,
): string {
  const studioWa = (audit.studio_cta?.whatsapp_number || '6285156862140').replace(/[^0-9]/g, '')
  const score = audit.scores?.overall ?? 0

  const lines =
    locale === 'id'
      ? [
          `Halo Yoga (Legacya Sphere), saya baru menjalankan AI & Web Audit untuk *${audit.brand_name}* (${audit.normalized_host}).`,
          `Skor saat ini: *${score}/100*.`,
          `Link laporan: ${reportUrl}`,
          'Saya ingin diskusi Sprint perbaikan website, SEO, dan visibilitas AI.',
        ]
      : [
          `Hi Yoga (Legacya Sphere), I just ran the AI & Web Audit for *${audit.brand_name}* (${audit.normalized_host}).`,
          `Current score: *${score}/100*.`,
          `Report link: ${reportUrl}`,
          'I would like to discuss a Legacya Sprint to upgrade our mobile speed, SEO, and AI visibility.',
        ]

  return `https://wa.me/${studioWa}?text=${encodeURIComponent(lines.join('\n'))}`
}
