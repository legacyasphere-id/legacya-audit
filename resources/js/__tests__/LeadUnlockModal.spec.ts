import { mount } from '@vue/test-utils'
import { describe, expect, it } from 'vitest'
import LeadUnlockModal from '@/components/LeadUnlockModal.vue'
import type { AuditRecord } from '@/types/audit'
import { normalizeIndonesianWhatsApp } from '@/utils/whatsapp'

const sampleAudit: AuditRecord = {
  public_id: '01JTESTPUBLICID00000000002',
  brand_name: 'Nusantara Roastery',
  category: 'fnb',
  input_url: 'https://nusantararoastery.id',
  normalized_host: 'nusantararoastery.id',
  resolved_url: 'https://nusantararoastery.id/',
  locale: 'id',
  status: 'completed',
  scores: { overall: 62, mobile_perf: 60, seo: 70, geo_ai: 50, conversion: 68 },
  teaser: null,
  is_unlocked_for_viewer: false,
  error: null,
  studio_cta: {
    whatsapp_number: '6285156862140',
    email: 'legacyasphere@gmail.com',
    portfolio_url: 'https://legacya-portofolio.vercel.app',
  },
  completed_at: null,
  created_at: null,
}

describe('LeadUnlockModal & WhatsApp helpers', () => {
  it('normalizes Indonesian 08 and 62 numbers to E.164 and builds pre-filled Legacya Sprint link', async () => {
    expect(normalizeIndonesianWhatsApp('0812-3456-7890')).toBe('+6281234567890')
    expect(normalizeIndonesianWhatsApp('62811998877')).toBe('+62811998877')
    expect(normalizeIndonesianWhatsApp('abc')).toBeNull()

    const wrapper = mount(LeadUnlockModal, {
      props: {
        open: true,
        audit: sampleAudit,
      },
    })

    const sprintHref = wrapper.get('[data-testid="modal-sprint-wa-link"]').attributes('href')
    expect(sprintHref).toContain('https://wa.me/6285156862140?text=')
    expect(decodeURIComponent(sprintHref || '')).toContain('Nusantara Roastery')

    await wrapper.get('#lead-name').setValue('Budi Santoso')
    await wrapper.get('#lead-wa').setValue('0813 9988 7766')
    expect(wrapper.get('[data-testid="wa-e164-preview"]').text()).toContain('+6281399887766')

    await wrapper.get('form').trigger('submit.prevent')
    const emitted = wrapper.emitted('submit')
    expect(emitted?.[0]?.[0]).toMatchObject({
      contact_name: 'Budi Santoso',
      whatsapp: '+6281399887766',
    })
  })
})
