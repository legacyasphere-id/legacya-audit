import { mount } from '@vue/test-utils'
import { describe, expect, it } from 'vitest'
import AuditScoreTeaser from '@/components/AuditScoreTeaser.vue'
import type { AuditRecord } from '@/types/audit'

const sampleAudit: AuditRecord = {
  public_id: '01JTESTPUBLICID00000000001',
  brand_name: 'Klinik Senyum',
  category: 'clinic',
  input_url: 'https://kliniksenyum.co.id',
  normalized_host: 'kliniksenyum.co.id',
  resolved_url: 'https://kliniksenyum.co.id/',
  locale: 'id',
  status: 'completed',
  scores: {
    overall: 68,
    mobile_perf: 72,
    seo: 80,
    geo_ai: 45,
    conversion: 75,
  },
  teaser: {
    grade: 'C',
    executive_summary: 'Skor kesiapan 68/100.',
    counts: { fail: 2, warn: 3, pass: 6, locked_items: 10 },
    preview_gap: {
      title: 'Structured Data JSON-LD',
      impact: 'AI belum mengenali entitas klinik.',
      sprint_fix: 'Pasang JSON-LD MedicalClinic.',
    },
    pagespeed_source: 'heuristic_fallback',
    ai_source: 'deterministic_fallback',
  },
  is_unlocked_for_viewer: false,
  error: null,
  studio_cta: {
    whatsapp_number: '6285156862140',
    email: 'legacyasphere@gmail.com',
    portfolio_url: 'https://legacya-portofolio.vercel.app',
  },
  completed_at: '2026-12-07T03:00:00Z',
  created_at: '2026-12-07T03:00:00Z',
}

describe('AuditScoreTeaser', () => {
  it('renders loading, empty, failed, and completed locked states cleanly', async () => {
    const loadingWrap = mount(AuditScoreTeaser, { props: { audit: null, loading: true } })
    expect(loadingWrap.find('[data-testid="teaser-loading"]').exists()).toBe(true)

    const emptyWrap = mount(AuditScoreTeaser, { props: { audit: null, loading: false } })
    expect(emptyWrap.find('[data-testid="teaser-empty"]').exists()).toBe(true)

    const failedWrap = mount(AuditScoreTeaser, {
      props: {
        audit: { ...sampleAudit, status: 'failed', error: { code: 'private_ip', message: 'Blocked IP' } },
      },
    })
    expect(failedWrap.find('[data-testid="teaser-failed"]').text()).toContain('Blocked IP')

    const doneWrap = mount(AuditScoreTeaser, { props: { audit: sampleAudit } })
    expect(doneWrap.find('[data-testid="teaser-completed"]').exists()).toBe(true)
    expect(doneWrap.text()).toContain('68')
    expect(doneWrap.find('[data-testid="teaser-locked-gate"]').exists()).toBe(true)

    await doneWrap.get('[data-testid="open-unlock-modal-btn"]').trigger('click')
    expect(doneWrap.emitted('unlock')).toBeTruthy()
  })
})
