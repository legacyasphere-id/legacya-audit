<script setup lang="ts">
import { computed, reactive, ref } from 'vue'
import { useLocale } from '@/i18n/useLocale'
import type { AuditRecord } from '@/types/audit'
import { buildLegacyaSprintWhatsAppUrl, normalizeIndonesianWhatsApp } from '@/utils/whatsapp'

const props = defineProps<{
  open: boolean
  audit: AuditRecord
  loading?: boolean
  serverError?: string | null
}>()

const emit = defineEmits<{
  close: []
  submit: [payload: {
    contact_name: string
    company_name?: string
    whatsapp?: string
    email?: string
    consent_marketing: boolean
    sprint_interest: string
  }]
}>()

const { locale, t } = useLocale()

const form = reactive({
  contact_name: '',
  company_name: props.audit.brand_name || '',
  whatsapp: '',
  email: '',
  consent_marketing: true,
  sprint_interest: 'digital-systems',
})

const localError = ref<string | null>(null)

const normalizedWaPreview = computed(() => normalizeIndonesianWhatsApp(form.whatsapp))

const sprintWhatsappHref = computed(() => {
  const origin = typeof window !== 'undefined' ? window.location.origin : 'https://legacya-portofolio.vercel.app'
  return buildLegacyaSprintWhatsAppUrl(props.audit, `${origin}/audit/${props.audit.public_id}`, locale.value)
})

function onSubmit() {
  localError.value = null

  if (form.contact_name.trim().length < 2) {
    localError.value =
      locale.value === 'id' ? 'Nama lengkap wajib diisi.' : 'Please enter your full name.'
    return
  }

  const hasEmail = form.email.trim().length > 3 && form.email.includes('@')
  const rawWa = form.whatsapp.trim()

  if (!rawWa && !hasEmail) {
    localError.value = t.value.contactHint
    return
  }

  let finalWa: string | undefined
  if (rawWa) {
    const normalized = normalizeIndonesianWhatsApp(rawWa)
    if (!normalized) {
      localError.value =
        locale.value === 'id'
          ? 'Format nomor WhatsApp tidak valid (gunakan 0812... atau +62812...).'
          : 'Invalid WhatsApp number format (use 0812... or +62812...).'
      return
    }
    finalWa = normalized
  }

  emit('submit', {
    contact_name: form.contact_name.trim(),
    company_name: form.company_name.trim() || undefined,
    whatsapp: finalWa,
    email: hasEmail ? form.email.trim() : undefined,
    consent_marketing: form.consent_marketing,
    sprint_interest: form.sprint_interest,
  })
}
</script>

<template>
  <div
    v-if="props.open"
    data-testid="lead-unlock-modal"
    class="fixed inset-0 z-50 flex items-center justify-center bg-black/55 p-4 backdrop-blur-xs"
    role="dialog"
    aria-modal="true"
  >
    <div class="w-full max-w-[500px] rounded-2xl border border-hairline bg-surface p-5 shadow-xl sm:p-7">
      <div class="flex items-start justify-between gap-3 border-b border-hairline pb-3.5">
        <div>
          <h2 class="font-display text-2xl text-ink">{{ t.modalTitle }}</h2>
          <p class="mt-1 text-[13px] text-muted">{{ t.modalSub }}</p>
        </div>
        <button
          type="button"
          class="min-h-[40px] min-w-[40px] rounded-lg border border-hairline font-mono text-sm text-muted hover:text-ink cursor-pointer"
          @click="emit('close')"
        >
          X
        </button>
      </div>

      <form class="mt-4 space-y-3.5" @submit.prevent="onSubmit">
        <div>
          <label for="lead-name" class="block text-[12.5px] font-medium text-ink">{{ t.nameLabel }}</label>
          <input
            id="lead-name"
            v-model="form.contact_name"
            type="text"
            :disabled="props.loading"
            placeholder="Budi Santoso"
            class="mt-1 min-h-[44px] w-full rounded-xl border border-hairline bg-canvas/60 px-3.5 py-2 text-[16px] text-ink focus:border-navy focus:outline-none sm:text-[14px]"
          />
        </div>

        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
          <div>
            <label for="lead-wa" class="block text-[12.5px] font-medium text-ink">{{ t.waLabel }}</label>
            <input
              id="lead-wa"
              v-model="form.whatsapp"
              type="tel"
              :disabled="props.loading"
              placeholder="0812 3456 7890"
              class="mt-1 min-h-[44px] w-full rounded-xl border border-hairline bg-canvas/60 px-3.5 py-2 text-[16px] text-ink focus:border-navy focus:outline-none sm:text-[14px]"
            />
            <p v-if="normalizedWaPreview" data-testid="wa-e164-preview" class="mt-1 font-mono text-[11px] text-navy">
              E.164: {{ normalizedWaPreview }}
            </p>
          </div>

          <div>
            <label for="lead-email" class="block text-[12.5px] font-medium text-ink">{{ t.emailLabel }}</label>
            <input
              id="lead-email"
              v-model="form.email"
              type="email"
              :disabled="props.loading"
              placeholder="budi@perusahaan.co.id"
              class="mt-1 min-h-[44px] w-full rounded-xl border border-hairline bg-canvas/60 px-3.5 py-2 text-[16px] text-ink focus:border-navy focus:outline-none sm:text-[14px]"
            />
          </div>
        </div>

        <p class="font-mono text-[11px] text-muted">{{ t.contactHint }}</p>

        <div
          v-if="localError || props.serverError"
          role="alert"
          data-testid="unlock-error"
          class="rounded-xl border border-red-700/30 bg-red-50 px-3.5 py-2 text-[12.5px] font-medium text-red-900"
        >
          {{ localError || props.serverError }}
        </div>

        <div class="flex flex-col gap-2.5 pt-2 sm:flex-row">
          <button
            type="submit"
            data-testid="confirm-unlock-btn"
            :disabled="props.loading"
            class="inline-flex min-h-[46px] flex-1 items-center justify-center rounded-xl bg-navy px-4 py-2.5 text-[14px] font-semibold text-white hover:bg-navy-dark disabled:opacity-60 cursor-pointer"
          >
            {{ props.loading ? t.unlockingSubmit : t.unlockSubmit }}
          </button>
          <a
            :href="sprintWhatsappHref"
            target="_blank"
            rel="noopener noreferrer"
            data-testid="modal-sprint-wa-link"
            class="inline-flex min-h-[46px] items-center justify-center rounded-xl border border-hairline bg-canvas px-4 py-2.5 text-[13px] font-medium text-ink hover:border-navy"
          >
            {{ t.sprintCta }}
          </a>
        </div>
      </form>
    </div>
  </div>
</template>
