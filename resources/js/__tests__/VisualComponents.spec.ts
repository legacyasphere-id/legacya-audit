import { mount } from '@vue/test-utils'
import { describe, expect, it } from 'vitest'
import AuditPillarRadar from '@/components/AuditPillarRadar.vue'
import HeroAuditShowcase from '@/components/HeroAuditShowcase.vue'

describe('Visual Polish Components', () => {
  it('renders HeroAuditShowcase isometric SVG stage and sample metrics cleanly', () => {
    const wrapper = mount(HeroAuditShowcase)
    expect(wrapper.find('[data-testid="hero-audit-showcase"]').exists()).toBe(true)
    expect(wrapper.find('svg').exists()).toBe(true)
    expect(wrapper.text()).toContain('GPTBot: ALLOW')
    expect(wrapper.text()).toContain('/llms.txt')
    expect(wrapper.find('[data-testid="llms-jsonld-badge"] rect').attributes('width')).toBe('126')
  })

  it('plots 4-pillar radar polygon with exact pillar scores', () => {
    const wrapper = mount(AuditPillarRadar, {
      props: {
        scores: {
          overall: 60,
          mobile_perf: 44,
          seo: 64,
          geo_ai: 65,
          conversion: 65,
        },
      },
    })
    expect(wrapper.find('[data-testid="audit-pillar-radar"]').exists()).toBe(true)
    expect(wrapper.find('polygon').exists()).toBe(true)
    expect(wrapper.text()).toContain('44')
    expect(wrapper.text()).toContain('64')
    expect(wrapper.text()).toContain('65')
  })
})
