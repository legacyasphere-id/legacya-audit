import type { AdminLeadItem, AuditCategory, AuditRecord, Locale } from '@/types/audit'

const UNLOCK_PREFIX = 'legacya_unlock_token:'
const SEAL_PREFIX = 'legacya_state_seal:'
const ADMIN_TOKEN_KEY = 'legacya_admin_token'

export function resolveApiBaseUrl(): string {
  const raw = (import.meta.env.VITE_API_BASE_URL || '').trim()
  return raw.replace(/\/+$/, '')
}

export function apiUrl(path: string): string {
  const base = resolveApiBaseUrl()
  const cleanPath = path.startsWith('/') ? path : `/${path}`
  return base ? `${base}${cleanPath}` : cleanPath
}

function fetchCredentialsMode(): RequestCredentials {
  return resolveApiBaseUrl() ? 'include' : 'same-origin'
}

export function saveUnlockToken(publicId: string, token: string): void {
  try {
    window.sessionStorage.setItem(UNLOCK_PREFIX + publicId, token)
  } catch {
    // Ignore storage errors
  }
}

export function getUnlockToken(publicId: string): string | null {
  try {
    return window.sessionStorage.getItem(UNLOCK_PREFIX + publicId)
  } catch {
    return null
  }
}

export function saveStateSeal(publicId: string, seal: string): void {
  try {
    window.sessionStorage.setItem(SEAL_PREFIX + publicId, seal)
  } catch {
    // Ignore storage errors
  }
}

export function getStateSeal(publicId: string): string | null {
  try {
    return window.sessionStorage.getItem(SEAL_PREFIX + publicId)
  } catch {
    return null
  }
}

export function getAdminToken(): string | null {
  try {
    return window.sessionStorage.getItem(ADMIN_TOKEN_KEY)
  } catch {
    return null
  }
}

export function setAdminToken(token: string | null): void {
  try {
    if (token) {
      window.sessionStorage.setItem(ADMIN_TOKEN_KEY, token)
    } else {
      window.sessionStorage.removeItem(ADMIN_TOKEN_KEY)
    }
  } catch {
    // Ignore storage errors
  }
}

export class ApiError extends Error {
  constructor(
    message: string,
    public readonly status: number,
    public readonly fieldErrors: Record<string, string[]> = {},
  ) {
    super(message)
  }
}

async function parseJsonOrThrow(response: Response) {
  const body = await response.json().catch(() => ({}))
  if (!response.ok) {
    const msg = body?.message || `Request failed (${response.status})`
    throw new ApiError(msg, response.status, body?.errors || {})
  }
  return body
}

export async function createAudit(payload: {
  brand_name: string
  category: AuditCategory
  website_url: string
  locale: Locale
  company_fax?: string
}): Promise<{ data: AuditRecord; meta?: { cached?: boolean; state_seal?: string } }> {
  const resp = await fetch(apiUrl('/api/v1/audits'), {
    method: 'POST',
    credentials: fetchCredentialsMode(),
    headers: {
      'Content-Type': 'application/json',
      Accept: 'application/json',
    },
    body: JSON.stringify(payload),
  })
  const json = await parseJsonOrThrow(resp)
  if (json?.data?.public_id && json?.meta?.state_seal) {
    saveStateSeal(json.data.public_id, json.meta.state_seal)
  }
  return json
}

export async function fetchAudit(publicId: string): Promise<{ data: AuditRecord }> {
  const headers: Record<string, string> = { Accept: 'application/json' }
  const token = getUnlockToken(publicId)
  if (token) {
    headers['X-Unlock-Token'] = token
  }
  const seal = getStateSeal(publicId)
  if (seal) {
    headers['X-Audit-Seal'] = seal
  }
  const resp = await fetch(apiUrl(`/api/v1/audits/${encodeURIComponent(publicId)}`), {
    method: 'GET',
    credentials: fetchCredentialsMode(),
    headers,
  })
  return parseJsonOrThrow(resp)
}

export async function unlockAudit(
  publicId: string,
  payload: {
    contact_name: string
    company_name?: string
    whatsapp?: string
    email?: string
    consent_marketing?: boolean
    sprint_interest?: string
    company_fax?: string
  },
): Promise<{ data: AuditRecord; meta?: { unlock_token?: string; state_seal?: string } }> {
  const headers: Record<string, string> = {
    'Content-Type': 'application/json',
    Accept: 'application/json',
  }
  const seal = getStateSeal(publicId)
  if (seal) {
    headers['X-Audit-Seal'] = seal
  }
  const resp = await fetch(apiUrl(`/api/v1/audits/${encodeURIComponent(publicId)}/unlock`), {
    method: 'POST',
    credentials: fetchCredentialsMode(),
    headers,
    body: JSON.stringify(payload),
  })
  const json = await parseJsonOrThrow(resp)
  if (json?.meta?.unlock_token) {
    saveUnlockToken(publicId, json.meta.unlock_token)
  }
  if (json?.meta?.state_seal) {
    saveStateSeal(publicId, json.meta.state_seal)
  }
  return json
}

export async function downloadAuditPdf(publicId: string, normalizedHost: string): Promise<void> {
  const headers: Record<string, string> = { Accept: 'application/pdf' }
  const token = getUnlockToken(publicId)
  if (token) {
    headers['X-Unlock-Token'] = token
  }
  const seal = getStateSeal(publicId)
  if (seal) {
    headers['X-Audit-Seal'] = seal
  }
  const resp = await fetch(apiUrl(`/api/v1/audits/${encodeURIComponent(publicId)}/pdf`), {
    method: 'GET',
    credentials: fetchCredentialsMode(),
    headers,
  })
  if (!resp.ok) {
    const body = await resp.json().catch(() => ({}))
    throw new ApiError(body?.message || 'Unable to download PDF report.', resp.status)
  }
  const blob = await resp.blob()
  const objectUrl = URL.createObjectURL(blob)
  const safeHost = normalizedHost.replace(/[^a-z0-9.-]/gi, '-') || 'report'
  const link = document.createElement('a')
  link.href = objectUrl
  link.download = `legacya-audit-${safeHost}.pdf`
  document.body.appendChild(link)
  link.click()
  document.body.removeChild(link)
  URL.revokeObjectURL(objectUrl)
}

export async function adminLogin(email: string, password: string): Promise<{ token: string }> {
  const resp = await fetch(apiUrl('/api/v1/admin/login'), {
    method: 'POST',
    headers: {
      'Content-Type': 'application/json',
      Accept: 'application/json',
    },
    body: JSON.stringify({ email, password }),
  })
  const json = await parseJsonOrThrow(resp)
  const token = json.data.token as string
  setAdminToken(token)
  return { token }
}

export async function fetchAdminLeads(cursor?: string | null): Promise<{
  data: AdminLeadItem[]
  meta?: { next_cursor?: string | null; storage_mode?: 'postgres' | 'stateless' }
}> {
  const token = getAdminToken()
  const path = cursor ? `/api/v1/admin/leads?cursor=${encodeURIComponent(cursor)}` : '/api/v1/admin/leads'
  const resp = await fetch(apiUrl(path), {
    headers: {
      Accept: 'application/json',
      ...(token ? { Authorization: `Bearer ${token}` } : {}),
    },
  })
  return parseJsonOrThrow(resp)
}
