# Legacya AI & Web Audit

Automated 30-second SEO, mobile performance, AI/GEO citation schema (`robots.txt`, `llms.txt`, JSON-LD), and WhatsApp conversion lead-magnet engine for Legacya Sphere.

## Status

Phase 1 MVP complete and verified locally (`Laravel 11` + `Vue 3 <script setup> TypeScript` + `Tailwind CSS v3` + `Pest` + `Vitest`).

## Key Locations

- `app/Services/Audit/` - SSRF-safe HTTP fetcher, PageSpeed v5 adapter, deterministic SEO/GEO analyzer, and capped (`<=600` tokens) AI gap synthesizer.
- `app/Actions/Audit/` & `app/Http/Controllers/Api/V1/` - Queue/cache orchestration, server-side report gating, PDF export, and Sanctum admin leads API.
- `resources/js/` - Bilingual (`ID`/`EN`) Vue 3 TypeScript SPA (`HomeView`, `AuditReportView`, `AdminLeadsView`) and Vitest component suite.
- `database/migrations/` - MySQL 8 and SQLite compatible schema (`audit_requests`, `audit_checks`, `audit_leads`, `users`, `jobs`).

## Local Setup & Verification Commands

```bash
composer install
cp .env.example .env
php artisan key:generate
# Local zero-daemon SQLite setup (switch to MySQL 8 in production):
# Set DB_CONNECTION=sqlite and QUEUE_CONNECTION=sync in .env
php artisan migrate
npm install
npm run build
```

Run tests:

```bash
php artisan test
npm test
```

## Environment Variables

- `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` - Defaults to MySQL 8 in `.env.example` (`sqlite` supported locally).
- `PAGESPEED_API_KEY` - Optional Google PageSpeed Insights v5 key (uses transparent HTML/response-timing heuristic fallback when unset).
- `OPENROUTER_API_KEY` / `OPENAI_API_KEY` / `GEMINI_API_KEY`, `AUDIT_AI_BASE_URL`, `AUDIT_AI_MODEL`, `AUDIT_AI_MAX_TOKENS` - Optional LLM synthesis configuration (auto-routes `GEMINI_API_KEY` to Gemini's OpenAI-compatible `gemini-3.5-flash-lite` endpoint when OpenRouter/OpenAI keys are unset, or falls back to deterministic bilingual gap synthesis).
- `LEGACYA_WHATSAPP_NUMBER`, `LEGACYA_CONTACT_EMAIL` - Pre-filled Legacya Sprint CTA destination.

## Production Deployment Architecture

`legacya-audit` supports **100%-on-Vercel deployment out of the box** (via the self-contained Node 22 TypeScript serverless engine in `api/v1.ts` + static Vue 3 SPA in `dist-spa`), while keeping the full `Laravel 11` + `Pest` monolith intact for container/VPS deployments:

1. **Option 1 (Default - 100% on Vercel, Zero External PHP Server Required)**:
   - Import `legacyasphere-id/legacya-audit` directly on Vercel (`vercel.json` builds `dist-spa` via `npm run build:spa`, routes `/api/v1/*` to `api/v1.ts`, and rewrites only non-`/api/` paths to `/index.html`).
   - Works immediately in **AES-256-GCM encrypted stateless mode** with `AUDIT_SIGNING_SECRET` alone (live SSRF-safe scans, server-side `full_report` redaction, `+62` WhatsApp lead unlock, and `pdf-lib` A4 PDF downloads).
   - Connect a PostgreSQL `DATABASE_URL` (Neon, Supabase, or Vercel Postgres; schema in `database/postgres/schema.sql` is also auto-migrated on boot) anytime for permanent cross-device report permalinks and `/admin/leads` persistence.
   - **Vercel Environment Variables**:
     - `AUDIT_SIGNING_SECRET` (required for production: 32+ random characters for AES-256-GCM state encryption and HMAC cookies/tokens)
     - `DATABASE_URL` or `POSTGRES_URL` (optional/recommended: PostgreSQL connection string from Neon, Supabase, or Vercel Storage)
     - `AUDIT_ADMIN_EMAIL` & `AUDIT_ADMIN_PASSWORD` (for `/admin/leads` login)
     - `PAGESPEED_API_KEY`, `OPENROUTER_API_KEY` (or `OPENAI_API_KEY` / `GEMINI_API_KEY`), `LEAD_WEBHOOK_URL` (optional integrations)
     - `LEGACYA_WHATSAPP_NUMBER`, `LEGACYA_CONTACT_EMAIL` (pre-filled Legacya Sprint CTA targets)
2. **Option 2 (Laravel 11 Container - Railway, Render, Fly.io, or VPS Docker)**:
   - Deploy via `Dockerfile`, `railway.json`, or `render.yaml` (`CONTAINER_ROLE=web|worker`) backed by MySQL 8 or SQLite.
