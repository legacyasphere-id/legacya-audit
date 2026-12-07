<script setup lang="ts">
import { onMounted, reactive, ref } from 'vue'
import { ApiError, adminLogin, fetchAdminLeads, getAdminToken, setAdminToken } from '@/api/client'
import { useLocale } from '@/i18n/useLocale'
import type { AdminLeadItem } from '@/types/audit'

const { t } = useLocale()

const authenticated = ref(Boolean(getAdminToken()))
const loading = ref(false)
const error = ref<string | null>(null)
const leads = ref<AdminLeadItem[]>([])
const nextCursor = ref<string | null>(null)
const storageMode = ref<'postgres' | 'stateless' | null>(null)

const credentials = reactive({
  email: '',
  password: '',
})

async function loadLeads(cursor?: string | null) {
  loading.value = true
  error.value = null
  try {
    const res = await fetchAdminLeads(cursor)
    leads.value = cursor ? [...leads.value, ...res.data] : res.data
    nextCursor.value = res.meta?.next_cursor ?? null
    storageMode.value = res.meta?.storage_mode ?? null
    authenticated.value = true
  } catch (err) {
    if (err instanceof ApiError && (err.status === 401 || err.status === 403)) {
      setAdminToken(null)
      authenticated.value = false
    } else {
      error.value = err instanceof ApiError ? err.message : 'Failed to load leads.'
    }
  } finally {
    loading.value = false
  }
}

async function onLogin() {
  loading.value = true
  error.value = null
  try {
    await adminLogin(credentials.email, credentials.password)
    authenticated.value = true
    await loadLeads()
  } catch (err) {
    error.value = err instanceof ApiError ? err.message : 'Login failed.'
  } finally {
    loading.value = false
  }
}

function onLogout() {
  setAdminToken(null)
  authenticated.value = false
  leads.value = []
}

onMounted(() => {
  if (authenticated.value) {
    void loadLeads()
  }
})
</script>

<template>
  <main class="mx-auto max-w-[1140px] px-4 py-10 sm:px-8">
    <!-- Login Form -->
    <div
      v-if="!authenticated"
      class="mx-auto max-w-[420px] rounded-2xl border border-hairline bg-surface p-6"
    >
      <h1 class="font-display text-2xl text-ink">{{ t.adminLoginTitle }}</h1>
      <form class="mt-4 space-y-3.5" @submit.prevent="onLogin">
        <div>
          <label for="admin-email" class="block text-[13px] font-medium text-ink">{{ t.emailInput }}</label>
          <input
            id="admin-email"
            v-model="credentials.email"
            type="email"
            required
            class="mt-1 min-h-[44px] w-full rounded-xl border border-hairline bg-canvas/60 px-3.5 py-2 text-[16px] sm:text-[14px]"
          />
        </div>
        <div>
          <label for="admin-pass" class="block text-[13px] font-medium text-ink">{{ t.passwordInput }}</label>
          <input
            id="admin-pass"
            v-model="credentials.password"
            type="password"
            required
            class="mt-1 min-h-[44px] w-full rounded-xl border border-hairline bg-canvas/60 px-3.5 py-2 text-[16px] sm:text-[14px]"
          />
        </div>
        <p v-if="error" role="alert" class="text-[13px] font-medium text-red-800">{{ error }}</p>
        <button
          type="submit"
          :disabled="loading"
          class="min-h-[44px] w-full rounded-xl bg-navy px-4 py-2 text-[14px] font-semibold text-white hover:bg-navy-dark cursor-pointer"
        >
          {{ t.loginBtn }}
        </button>
      </form>
    </div>

    <!-- Leads Table -->
    <div v-else class="rounded-2xl border border-hairline bg-surface p-5 sm:p-7">
      <div class="flex flex-wrap items-center justify-between gap-3 border-b border-hairline pb-4">
        <div>
          <h1 class="font-display text-2xl text-ink sm:text-3xl">{{ t.adminTitle }}</h1>
          <p v-if="storageMode" class="mt-1 font-mono text-[11px] text-muted">
            Storage:
            <span :class="storageMode === 'postgres' ? 'text-emerald-800 font-semibold' : 'text-amber-800 font-semibold'">
              {{ storageMode === 'postgres' ? 'PostgreSQL (Persistent)' : 'Stateless Mode (Connect DATABASE_URL for permanent DB persistence)' }}
            </span>
          </p>
        </div>
        <button
          type="button"
          class="min-h-[40px] rounded-lg border border-hairline px-3.5 text-[13px] text-muted hover:text-ink cursor-pointer"
          @click="onLogout"
        >
          {{ t.logoutBtn }}
        </button>
      </div>

      <p v-if="error" role="alert" class="mt-4 text-[13px] text-red-800">{{ error }}</p>
      <p v-else-if="loading && leads.length === 0" class="py-8 text-center font-mono text-[13px] text-muted">
        Loading leads...
      </p>
      <p v-else-if="leads.length === 0" class="py-8 text-center text-[14px] text-muted">
        {{ t.emptyLeads }}
      </p>

      <div v-else class="mt-4 overflow-x-auto">
        <table class="w-full border-collapse text-left text-[13.5px]">
          <thead>
            <tr class="border-b border-hairline font-mono text-[11px] uppercase text-muted">
              <th class="py-2.5 pr-4">Contact</th>
              <th class="py-2.5 pr-4">Brand &amp; Host</th>
              <th class="py-2.5 pr-4">Score</th>
              <th class="py-2.5 pr-4">WhatsApp / Email</th>
              <th class="py-2.5">Unlocked</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-hairline">
            <tr v-for="lead in leads" :key="lead.id">
              <td class="py-3 pr-4 font-medium text-ink">
                {{ lead.contact_name }}
                <span v-if="lead.company_name" class="block text-[12px] font-normal text-muted">
                  {{ lead.company_name }}
                </span>
              </td>
              <td class="py-3 pr-4">
                <span class="font-medium text-ink">{{ lead.audit?.brand_name || '-' }}</span>
                <span class="block font-mono text-[12px] text-muted">{{ lead.audit?.normalized_host }}</span>
              </td>
              <td class="py-3 pr-4 font-mono font-semibold tabular-nums text-navy">
                {{ lead.audit?.overall_score ?? '-' }}/100
              </td>
              <td class="py-3 pr-4 font-mono text-[12px]">
                <a
                  v-if="lead.whatsapp_e164"
                  :href="`https://wa.me/${lead.whatsapp_e164.replace(/[^0-9]/g, '')}`"
                  target="_blank"
                  rel="noopener noreferrer"
                  class="block text-navy underline"
                >
                  {{ lead.whatsapp_e164 }}
                </a>
                <span v-if="lead.email" class="block text-muted">{{ lead.email }}</span>
              </td>
              <td class="py-3 font-mono text-[12px] text-muted">
                {{ lead.unlocked_at ? lead.unlocked_at.slice(0, 16).replace('T', ' ') : '-' }}
              </td>
            </tr>
          </tbody>
        </table>

        <div v-if="nextCursor" class="mt-4 text-center">
          <button
            type="button"
            :disabled="loading"
            class="min-h-[42px] rounded-xl border border-hairline bg-canvas px-4 py-2 text-[13px] font-medium text-ink hover:border-navy cursor-pointer"
            @click="loadLeads(nextCursor)"
          >
            {{ t.loadMoreBtn }}
          </button>
        </div>
      </div>
    </div>
  </main>
</template>
