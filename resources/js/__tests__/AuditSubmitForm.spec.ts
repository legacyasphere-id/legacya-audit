import { mount } from '@vue/test-utils'
import { describe, expect, it } from 'vitest'
import AuditSubmitForm from '@/components/AuditSubmitForm.vue'
import { useLocale } from '@/i18n/useLocale'

describe('AuditSubmitForm', () => {
  it('validates empty inputs and emits normalized payload on valid submit', async () => {
    const { setLocale } = useLocale()
    setLocale('en')

    const wrapper = mount(AuditSubmitForm)

    await wrapper.get('[data-testid="submit-audit-btn"]').trigger('submit')
    expect(wrapper.get('[data-testid="submit-error"]').text()).toContain('at least 2 characters')

    await wrapper.get('#audit-brand').setValue('BrightPath Clinic')
    await wrapper.get('#audit-url').setValue('invalidurl')
    await wrapper.get('[data-testid="audit-submit-form"]').trigger('submit.prevent')
    expect(wrapper.get('[data-testid="submit-error"]').text()).toContain('valid domain')

    await wrapper.get('[data-testid="category-fnb"]').trigger('click')
    await wrapper.get('#audit-url').setValue('brightpath.co.id')
    await wrapper.get('[data-testid="audit-submit-form"]').trigger('submit.prevent')

    const emitted = wrapper.emitted('submit')
    expect(emitted).toBeTruthy()
    expect(emitted?.[0]?.[0]).toEqual({
      brand_name: 'BrightPath Clinic',
      category: 'fnb',
      website_url: 'brightpath.co.id',
      locale: 'en',
      company_fax: '',
    })
  })

  it('renders loading and server error states explicitly', () => {
    const wrapper = mount(AuditSubmitForm, {
      props: {
        loading: true,
        serverError: 'Domain resolves to a blocked private IP.',
      },
    })

    expect(wrapper.get('[data-testid="submit-audit-btn"]').attributes('disabled')).toBeDefined()
    expect(wrapper.get('[data-testid="submit-error"]').text()).toContain('blocked private IP')
  })
})
