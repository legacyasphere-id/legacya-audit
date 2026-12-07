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
- `OPENROUTER_API_KEY` / `OPENAI_API_KEY`, `AUDIT_AI_MODEL`, `AUDIT_AI_MAX_TOKENS` - Optional LLM key capped at `<=600` tokens (uses deterministic bilingual gap synthesis when unset).
- `LEGACYA_WHATSAPP_NUMBER`, `LEGACYA_CONTACT_EMAIL` - Pre-filled Legacya Sprint CTA destination.

## Production Deployment Architecture

`legacya-audit` is a stateful Laravel 11 (PHP 8.3) + MySQL 8 + DomPDF + Queue application paired with a Vue 3 TypeScript SPA:

1. **Full-Stack Container (Single Host - Railway, Render, Fly.io, or VPS Docker)**:
   - Deploy directly using `Dockerfile`, `railway.json`, or `render.yaml` (`CONTAINER_ROLE=web` for the HTTP/SPA server and `CONTAINER_ROLE=worker` for `php artisan queue:work`) connected to managed MySQL 8.
2. **Split Hosting (Frontend on Vercel / Cloudflare Pages + API on Railway / Render)**:
   - Import the repo into **Vercel** (`vercel.json` runs `npm run build:spa` -> `dist-spa`) or **Cloudflare Pages** (Build command: `npm run build:spa`, Output directory: `dist-spa`, SPA `_redirects` included) and set `VITE_API_BASE_URL=https://your-laravel-api.example.com`.
   - Set `CORS_ALLOWED_ORIGINS=https://your-frontend.vercel.app,https://your-frontend.pages.dev` on the Laravel API service.
