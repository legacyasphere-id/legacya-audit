export type Locale = 'id' | 'en'

export type AuditCategory = 'fnb' | 'clinic' | 'retail' | 'b2b' | 'other'

export type AuditStatus = 'queued' | 'running' | 'completed' | 'failed'

export type CheckSeverity = 'pass' | 'warn' | 'fail'

export type AuditPillar = 'mobile_perf' | 'seo' | 'geo_ai' | 'conversion'

export interface AuditScores {
  overall: number
  mobile_perf: number
  seo: number
  geo_ai: number
  conversion: number
}

export interface PriorityGap {
  title: string
  impact: string
  sprint_fix: string
}

export interface AuditCheckItem {
  pillar: AuditPillar
  check_key: string
  label: string
  severity: CheckSeverity
  weight: number
  earned_points: number
  evidence_snippet: string | null
  fix_recommendation: string
}

export interface AuditTeaser {
  grade: string
  executive_summary: string
  counts: {
    fail: number
    warn: number
    pass: number
    locked_items: number
  }
  preview_gap: PriorityGap | null
  pagespeed_source: string
  ai_source: string
}

export interface AuditFullReport {
  executive_summary: string
  ai_source: string
  pagespeed: {
    available: boolean
    source: string
    mobile_score: number | null
    desktop_score: number | null
    lcp_ms: number | null
    cls: number | null
  }
  signals: {
    title: string | null
    meta_description: string | null
    h1: string | null
    schema_types: string[]
    has_llms_txt: boolean
    blocked_ai_bots: string[]
    pagespeed_source: string
    response_ms: number
  }
  priority_gaps: PriorityGap[]
  checks: AuditCheckItem[]
  recommended_sprint: {
    track: string
    timeline: string
    summary: string
  }
}

export interface AuditRecord {
  public_id: string
  brand_name: string
  category: AuditCategory
  input_url: string
  normalized_host: string
  resolved_url: string | null
  locale: Locale
  status: AuditStatus
  scores: AuditScores | null
  teaser: AuditTeaser | null
  is_unlocked_for_viewer: boolean
  full_report?: AuditFullReport
  error: {
    code: string | null
    message: string | null
  } | null
  studio_cta: {
    whatsapp_number: string
    email: string
    portfolio_url: string
  }
  completed_at: string | null
  created_at: string | null
}

export interface AdminLeadItem {
  id: number
  contact_name: string
  company_name: string | null
  whatsapp_e164: string | null
  email: string | null
  consent_marketing: boolean
  sprint_interest: string | null
  unlocked_at: string | null
  audit?: {
    public_id: string
    brand_name: string
    category: AuditCategory
    normalized_host: string
    overall_score: number | null
    locale: Locale
  }
}
