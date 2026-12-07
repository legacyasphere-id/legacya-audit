-- Legacya AI & Web Audit - PostgreSQL Schema (Neon / Supabase / Vercel Postgres)

CREATE TABLE IF NOT EXISTS audit_requests (
    id BIGSERIAL PRIMARY KEY,
    public_id CHAR(26) NOT NULL UNIQUE,
    brand_name VARCHAR(120) NOT NULL,
    category VARCHAR(24) NOT NULL CHECK (category IN ('fnb', 'clinic', 'retail', 'b2b', 'other')),
    input_url VARCHAR(512) NOT NULL,
    normalized_host VARCHAR(255) NOT NULL,
    resolved_url VARCHAR(512),
    locale VARCHAR(8) NOT NULL DEFAULT 'id' CHECK (locale IN ('id', 'en')),
    status VARCHAR(24) NOT NULL DEFAULT 'completed' CHECK (status IN ('queued', 'running', 'completed', 'failed')),
    overall_score SMALLINT,
    mobile_perf_score SMALLINT,
    seo_score SMALLINT,
    geo_ai_score SMALLINT,
    conversion_score SMALLINT,
    teaser_json JSONB,
    full_report_json JSONB,
    is_unlocked BOOLEAN NOT NULL DEFAULT FALSE,
    error_code VARCHAR(64),
    error_message VARCHAR(255),
    requester_ip_hash CHAR(64) NOT NULL,
    completed_at TIMESTAMPTZ,
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    updated_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

CREATE INDEX IF NOT EXISTS idx_pg_audit_host_status_created
    ON audit_requests (normalized_host, locale, status, created_at DESC);

CREATE TABLE IF NOT EXISTS audit_checks (
    id BIGSERIAL PRIMARY KEY,
    audit_request_id BIGINT NOT NULL REFERENCES audit_requests(id) ON DELETE CASCADE,
    pillar VARCHAR(24) NOT NULL,
    check_key VARCHAR(64) NOT NULL,
    label VARCHAR(160) NOT NULL,
    severity VARCHAR(12) NOT NULL,
    weight SMALLINT NOT NULL,
    earned_points SMALLINT NOT NULL,
    evidence_snippet VARCHAR(500),
    fix_recommendation TEXT NOT NULL,
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    UNIQUE (audit_request_id, check_key)
);

CREATE TABLE IF NOT EXISTS audit_leads (
    id BIGSERIAL PRIMARY KEY,
    audit_request_id BIGINT NOT NULL REFERENCES audit_requests(id) ON DELETE CASCADE,
    contact_name VARCHAR(120) NOT NULL,
    company_name VARCHAR(120),
    whatsapp_e164 VARCHAR(24),
    email VARCHAR(190),
    consent_marketing BOOLEAN NOT NULL DEFAULT TRUE,
    sprint_interest VARCHAR(64),
    unlocked_token_hash CHAR(64) NOT NULL UNIQUE,
    unlocked_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

CREATE INDEX IF NOT EXISTS idx_pg_audit_leads_cursor
    ON audit_leads (created_at DESC, id DESC);
