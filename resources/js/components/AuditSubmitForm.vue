<script setup lang="ts">
import { reactive, ref } from 'vue'
import { useLocale } from '@/i18n/useLocale'
import type { AuditCategory, Locale } from '@/types/audit'

const props = defineProps<{
  loading?: boolean
  serverError?: string | null
}>()

const emit = defineEmits<{
  submit: [payload: { brand_name: string; category: AuditCategory; website_url: string; locale: Locale; company_fax: string }]
}>()

const { locale, t } = useLocale()

const form = reactive({
  brand_name: '',
  category: 'clinic' as AuditCategory,
  website_url: '',
  company_fax: '',
})

const validationError = ref<string | null>(null)

const categoryKeys: AuditCategory[] = ['clinic', 'fnb', 'retail', 'b2b', 'other']

function handleSubmit() {
  validationError.value = null

  if (form.brand_name.trim().length < 2) {
    validationError.value =
      locale.value === 'id'
        ? 'Masukkan nama brand minimal 2 karakter.'
        : 'Enter a brand name of at least 2 characters.'
    return
  }

  const rawUrl = form.website_url.trim()
  if (!rawUrl || !rawUrl.includes('.')) {
    validationError.value =
      locale.value === 'id'
        ? 'Masukkan domain atau URL website yang valid (contoh: brandanda.co.id).'
        : 'Enter a valid domain or website URL (e.g. yourbrand.com).'
    return
  }

  emit('submit', {
    brand_name: form.brand_name.trim(),
    category: form.category,
    website_url: rawUrl,
    locale: locale.value,
    company_fax: form.company_fax,
  })
}
</script>

<template>
  <form
    data-testid="audit-submit-form"
    class="min-w-0 rounded-2xl border border-hairline bg-surface p-5 shadow-sm sm:p-7"
    @submit.prevent="handleSubmit"
  >
    <p class="font-mono text-[11px] font-semibold uppercase tracking-[0.14em] text-navy">
      {{ t.formTitle }}
    </p>

    <div class="mt-4 space-y-4">
      <div>
        <label for="audit-brand" class="block text-[13px] font-medium text-ink">
          {{ t.brandLabel }}
        </label>
        <input
          id="audit-brand"
          v-model="form.brand_name"
          type="text"
          autocomplete="organization"
          :placeholder="t.brandPlaceholder"
          :disabled="props.loading"
          class="mt-1.5 min-h-[44px] w-full rounded-xl border border-hairline bg-canvas/60 px-3.5 py-2 text-[16px] text-ink placeholder:text-muted/60 focus:border-navy focus:outline-none sm:text-[14px]"
        />
      </div>

      <div>
        <span class="block text-[13px] font-medium text-ink">{{ t.categoryLabel }}</span>
        <div class="mt-2 grid grid-cols-2 gap-2 sm:grid-cols-3">
          <button
            v-for="cat in categoryKeys"
            :key="cat"
            type="button"
            :data-testid="`category-${cat}`"
            :disabled="props.loading"
            class="min-h-[44px] rounded-xl border px-3 py-2 text-left text-[12.5px] font-medium transition-colors cursor-pointer"
            :class="
              form.category === cat
                ? 'border-navy bg-navy text-white'
                : 'border-hairline bg-canvas/50 text-ink hover:border-navy/50'
            "
            @click="form.category = cat"
          >
            {{ t.categories[cat] }}
          </button>
        </div>
      </div>

      <div>
        <label for="audit-url" class="block text-[13px] font-medium text-ink">
          {{ t.urlLabel }}
        </label>
        <input
          id="audit-url"
          v-model="form.website_url"
          type="text"
          inputmode="url"
          autocomplete="url"
          :placeholder="t.urlPlaceholder"
          :disabled="props.loading"
          class="mt-1.5 min-h-[44px] w-full rounded-xl border border-hairline bg-canvas/60 px-3.5 py-2 text-[16px] text-ink placeholder:text-muted/60 focus:border-navy focus:outline-none sm:text-[14px]"
        />
      </div>

      <!-- Honeypot -->
      <div aria-hidden="true" class="sr-only">
        <label for="company-fax">Company Fax</label>
        <input id="company-fax" v-model="form.company_fax" type="text" tabindex="-1" autocomplete="off" />
      </div>

      <div
        v-if="validationError || props.serverError"
        role="alert"
        data-testid="submit-error"
        class="rounded-xl border border-red-700/30 bg-red-50 px-3.5 py-2.5 text-[13px] font-medium text-red-900"
      >
        {{ validationError || props.serverError }}
      </div>

      <button
        type="submit"
        data-testid="submit-audit-btn"
        :disabled="props.loading"
        class="inline-flex min-h-[48px] w-full items-center justify-center rounded-xl bg-navy px-5 py-3 text-[14.5px] font-semibold text-white transition-colors hover:bg-navy-dark disabled:cursor-not-allowed disabled:opacity-60 cursor-pointer"
      >
        {{ props.loading ? t.submittingBtn : t.submitBtn }}
      </button>
    </div>
  </form>
</template>
