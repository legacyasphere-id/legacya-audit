import fs from 'node:fs'
import type { IncomingMessage, ServerResponse } from 'node:http'
import path from 'node:path'
import { describe, expect, it } from 'vitest'
import {
  analyzeSeoAndGeo,
  createAuditApiHandler,
  isPublicIpAddress,
  resolveAiProviderConfig,
  resolveDatabaseUrl,
  synthesizeAiGaps,
  sealAuditState,
  ssrfSafeFetchText,
  type StoredAuditRecord,
  signLicenseToken,
  signLicenseWebhookPayload,
  unsealAuditState,
  validateAndResolveUrl,
  verifyLicenseToken,
  verifyLicenseWebhookSignature,
} from '../../../api/v1'

function createMockReqRes(options: {
  method: string
  url: string
  body?: unknown
  headers?: Record<string, string>
}) {
  const headers: Record<string, string> = {}
  for (const [k, v] of Object.entries(options.headers || {})) {
    headers[k.toLowerCase()] = v
  }

  const req = {
    method: options.method,
    url: options.url,
    headers,
    body: options.body,
    socket: { remoteAddress: '203.0.113.50' },
  } as unknown as IncomingMessage & { body?: unknown }

  const respHeaders = new Map<string, string | string[]>()
  const chunks: Buffer[] = []
  let statusCode = 200

  const res = {
    get statusCode() {
      return statusCode
    },
    set statusCode(val: number) {
      statusCode = val
    },
    setHeader(name: string, val: string | string[]) {
      respHeaders.set(name.toLowerCase(), val)
    },
    getHeader(name: string) {
      return respHeaders.get(name.toLowerCase())
    },
    end(chunk?: string | Buffer | Uint8Array) {
      if (chunk) {
        chunks.push(Buffer.isBuffer(chunk) ? chunk : Buffer.from(chunk))
      }
    },
  } as unknown as ServerResponse

  return {
    req,
    res,
    getStatus: () => statusCode,
    getHeaders: () => respHeaders,
    getBuffer: () => Buffer.concat(chunks),
    getJson: () => JSON.parse(Buffer.concat(chunks).toString('utf8')),
  }
}

describe('Vercel Serverless API v1 (100% Vercel Node Runtime)', () => {
  it('blocks private/loopback/metadata IPs, unsafe schemes/ports, and private redirects in SSRF validator', async () => {
    const publicDns = async () => ['93.184.216.34']
    const ok = await validateAndResolveUrl('kliniksenyum.co.id', publicDns)
    expect(ok.url).toBe('https://kliniksenyum.co.id/')

    for (const blockedIp of [
      '127.0.0.1',
      '10.0.0.5',
      '172.16.4.1',
      '192.168.1.1',
      '100.64.0.10',
      '169.254.169.254',
      '::1',
      'fd00::1',
      'fe80::1',
      '::ffff:169.254.169.254',
    ]) {
      expect(isPublicIpAddress(blockedIp)).toBe(false)
      await expect(validateAndResolveUrl('https://target.co.id', async () => [blockedIp])).rejects.toMatchObject({
        errorCode: 'private_ip',
      })
    }

    await expect(validateAndResolveUrl('file:///etc/passwd', publicDns)).rejects.toMatchObject({
      errorCode: 'invalid_scheme',
    })
    await expect(validateAndResolveUrl('https://target.co.id:8080/', publicDns)).rejects.toMatchObject({
      errorCode: 'invalid_port',
    })

    // Redirect hop to AWS/Vercel metadata IP must be blocked
    const redirectFetch = (async (input: RequestInfo | URL) => {
      const u = String(input)
      if (u.startsWith('https://public.co.id')) {
        return new Response('', { status: 302, headers: { location: 'http://meta.internal.net/latest' } })
      }
      return new Response('secret', { status: 200, headers: { 'content-type': 'text/plain' } })
    }) as typeof fetch

    await expect(
      ssrfSafeFetchText('https://public.co.id/', {
        fetchImpl: redirectFetch,
        dnsResolver: async (host) => (host === 'meta.internal.net' ? ['169.254.169.254'] : ['93.184.216.34']),
      }),
    ).rejects.toMatchObject({ errorCode: 'private_ip' })
  })

  it('evaluates 14 SEO/GEO/conversion checks deterministically and strips untrusted script tags', () => {
    const html = `<!doctype html><html lang="id"><head>
      <meta name="viewport" content="width=device-width, initial-scale=1">
      <title>Klinik Gigi Senyum Bekasi - Perawatan Modern <script>alert(1)</script></title>
      <meta name="description" content="Klinik gigi keluarga dan ortodonti modern di Bekasi dengan booking WhatsApp 24 jam dan dokter spesialis berpengalaman.">
      <link rel="canonical" href="https://kliniksenyum.co.id/">
      <meta property="og:title" content="Klinik Gigi Senyum">
      <meta property="og:image" content="https://kliniksenyum.co.id/og.webp">
      <script type="application/ld+json">{"@type":["MedicalClinic","LocalBusiness"]}</script>
    </head><body>
      <h1>Perawatan Gigi Modern Bekasi</h1>
      <h2>Layanan Unggulan</h2>
      <img src="/hero.webp" loading="lazy">
      <form><button>Book</button></form>
      <a href="https://wa.me/628123456789">WhatsApp</a>
    </body></html>`

    const res = analyzeSeoAndGeo(
      { finalUrl: 'https://kliniksenyum.co.id/', status: 200, body: html, durationMs: 280 },
      { status: 200, body: 'User-agent: *\nAllow: /\nSitemap: https://kliniksenyum.co.id/sitemap.xml' },
      { status: 200, body: '# Klinik Gigi Senyum\nKlinik gigi dan ortodonti modern di Bekasi Selatan.' },
      { available: false, source: 'heuristic_fallback', mobile_score: null, desktop_score: null, lcp_ms: null, cls: null },
      'id',
    )

    expect(res.checks).toHaveLength(14)
    expect(res.scores.seo).toBe(100)
    expect(res.scores.geo_ai).toBe(100)
    expect(res.scores.conversion).toBe(100)
    expect(res.signals.title).not.toContain('<script>')
  })

  it('encrypts full_report with AES-256-GCM in stateless seals, gates unlock, generates pdf-lib bytes, and serves stateless admin leads', async () => {
    const secret = 'test-signing-secret-32-chars-minimum!!'

    const mockFetch = (async (input: RequestInfo | URL) => {
      const url = String(input)
      if (url.endsWith('/robots.txt')) {
        return new Response('User-agent: *\nAllow: /\n', { status: 200, headers: { 'content-type': 'text/plain' } })
      }
      if (url.endsWith('/llms.txt')) {
        return new Response('Not found', { status: 404, headers: { 'content-type': 'text/plain' } })
      }
      return new Response(
        '<!doctype html><html lang="id"><head><meta name="viewport" content="width=device-width, initial-scale=1"><title>Kopi Nusantara Roastery Jakarta</title><meta name="description" content="Roastery kopi spesialti dan suplai biji kopi komersial untuk kafe, hotel, dan restoran di seluruh Indonesia."></head><body><h1>Kopi Spesialti B2B</h1><h2>Katalog</h2><a href="https://wa.me/62811223344">WhatsApp</a></body></html>',
        { status: 200, headers: { 'content-type': 'text/html; charset=utf-8' } },
      )
    }) as typeof fetch

    const handler = createAuditApiHandler({
      env: {
        AUDIT_SIGNING_SECRET: secret,
        AUDIT_ADMIN_EMAIL: 'yoga@legacyasphere.com',
        AUDIT_ADMIN_PASSWORD: 'admin-strong-password',
      },
      fetchImpl: mockFetch,
      dnsResolver: async () => ['93.184.216.34'],
    })

    // 1. Create audit (stateless mode - no DATABASE_URL)
    const createCall = createMockReqRes({
      method: 'POST',
      url: '/api/v1/audits',
      body: {
        brand_name: 'Kopi Nusantara',
        category: 'fnb',
        website_url: 'kopinusantara.co.id',
        locale: 'id',
      },
    })
    await handler(createCall.req, createCall.res)
    expect(createCall.getStatus()).toBe(202)
    const createdJson = createCall.getJson()
    expect(createdJson.data.full_report).toBeUndefined()
    expect(createdJson.meta.storage_mode).toBe('stateless')

    const publicId: string = createdJson.data.public_id
    const stateSeal: string = createdJson.meta.state_seal
    expect(stateSeal).toMatch(/^v1\./)
    // Ciphertext must NOT leak plaintext check keys or executive summary
    expect(stateSeal).not.toContain('seo_title_tag')
    expect(unsealAuditState(stateSeal, 'wrong-secret')).toBeNull()
    const decrypted = unsealAuditState(stateSeal, secret) as StoredAuditRecord
    expect(decrypted.full_report?.checks).toHaveLength(14)
    expect(unsealAuditState(sealAuditState(decrypted, secret), secret)?.public_id).toBe(publicId)

    // 2. Locked GET strips full_report, and locked PDF returns 403
    const lockedShow = createMockReqRes({
      method: 'GET',
      url: `/api/v1?__path=audits/${publicId}`,
      headers: { 'x-audit-seal': stateSeal },
    })
    await handler(lockedShow.req, lockedShow.res)
    expect(lockedShow.getStatus()).toBe(200)
    expect(lockedShow.getJson().data.is_unlocked_for_viewer).toBe(false)
    expect(lockedShow.getJson().data.full_report).toBeUndefined()

    const lockedPdf = createMockReqRes({
      method: 'GET',
      url: `/api/v1/audits/${publicId}/pdf`,
      headers: { 'x-audit-seal': stateSeal },
    })
    await handler(lockedPdf.req, lockedPdf.res)
    expect(lockedPdf.getStatus()).toBe(403)

    // 3. Unlock with Indonesian 0812 number -> normalized to +62812...
    const unlockCall = createMockReqRes({
      method: 'POST',
      url: `/api/v1/audits/${publicId}/unlock`,
      headers: { 'x-audit-seal': stateSeal },
      body: {
        contact_name: 'Budi Santoso',
        company_name: 'PT Kopi Nusantara',
        whatsapp: '0812-3456-7890',
      },
    })
    await handler(unlockCall.req, unlockCall.res)
    expect(unlockCall.getStatus()).toBe(200)
    const unlockedJson = unlockCall.getJson()
    expect(unlockedJson.meta.whatsapp_e164).toBe('+6281234567890')
    expect(unlockedJson.data.is_unlocked_for_viewer).toBe(true)
    expect(unlockedJson.data.full_report.checks).toHaveLength(14)
    const unlockToken: string = unlockedJson.meta.unlock_token

    // 4. Download PDF via pdf-lib with X-Unlock-Token + X-Audit-Seal
    const pdfCall = createMockReqRes({
      method: 'GET',
      url: `/api/v1/audits/${publicId}/pdf`,
      headers: {
        'x-unlock-token': unlockToken,
        'x-audit-seal': unlockedJson.meta.state_seal,
      },
    })
    await handler(pdfCall.req, pdfCall.res)
    expect(pdfCall.getStatus()).toBe(200)
    expect(String(pdfCall.getHeaders().get('content-type'))).toContain('application/pdf')
    expect(pdfCall.getBuffer().subarray(0, 5).toString('ascii')).toBe('%PDF-')

    // 5. Stateless Admin Login & Leads endpoint
    const loginCall = createMockReqRes({
      method: 'POST',
      url: '/api/v1/admin/login',
      body: { email: 'yoga@legacyasphere.com', password: 'admin-strong-password' },
    })
    await handler(loginCall.req, loginCall.res)
    expect(loginCall.getStatus()).toBe(200)
    const adminToken: string = loginCall.getJson().data.token

    const leadsCall = createMockReqRes({
      method: 'GET',
      url: '/api/v1/admin/leads',
      headers: { authorization: `Bearer ${adminToken}` },
    })
    await handler(leadsCall.req, leadsCall.res)
    expect(leadsCall.getStatus()).toBe(200)
    expect(leadsCall.getJson().meta.storage_mode).toBe('stateless')
    expect(leadsCall.getJson().data[0].whatsapp_e164).toBe('+6281234567890')
  })

  it('configures vercel.json so /api/* routes are never rewritten to /index.html and only api/v1.ts is a serverless entrypoint', () => {
    const raw = fs.readFileSync(path.resolve(process.cwd(), 'vercel.json'), 'utf8')
    const cfg = JSON.parse(raw) as {
      buildCommand: string
      outputDirectory: string
      functions: Record<string, { maxDuration: number }>
      rewrites: Array<{ source: string; destination: string }>
    }

    expect(cfg.buildCommand).toBe('npm run build:spa')
    expect(cfg.outputDirectory).toBe('dist-spa')
    expect(cfg.functions['api/v1.ts']?.maxDuration).toBe(30)

    const apiFiles = fs.readdirSync(path.resolve(process.cwd(), 'api'))
    expect(apiFiles).toEqual(['v1.ts'])

    const spaRewrite = cfg.rewrites.find((r) => r.destination === '/index.html')
    expect(spaRewrite).toBeDefined()
    const spaRegex = new RegExp(`^${spaRewrite!.source}$`)

    expect(spaRegex.test('/api/v1/audits')).toBe(false)
    expect(spaRegex.test('/api/v1/admin/leads')).toBe(false)
    expect(spaRegex.test('/audit/01JTESTPUBLICID00000000001')).toBe(true)
    expect(spaRegex.test('/admin/leads')).toBe(true)

    expect(resolveDatabaseUrl({ POSTGRES_URL: 'postgresql://neon.tech/neondb?sslmode=require' })).toBe(
      'postgresql://neon.tech/neondb?sslmode=require',
    )
    expect(
      resolveDatabaseUrl({
        DATABASE_URL: 'postgresql://primary.db/audit',
        POSTGRES_URL: 'postgresql://fallback.db/audit',
      }),
    ).toBe('postgresql://primary.db/audit')
    expect(resolveDatabaseUrl({})).toBe('')
  })

  it('falls back to GEMINI_API_KEY on Gemini OpenAI-compatible endpoint with gemini-3.5-flash-lite, honors overrides, and retries 503 with gemini-flash-lite-latest', async () => {
    expect(resolveAiProviderConfig({ GEMINI_API_KEY: 'gem-test-key' })).toEqual({
      provider: 'gemini',
      apiKey: 'gem-test-key',
      baseUrl: 'https://generativelanguage.googleapis.com/v1beta/openai',
      model: 'gemini-3.5-flash-lite',
      fallbackModel: 'gemini-flash-lite-latest',
      maxTokens: 1200,
    })

    // Precedence: OPENROUTER_API_KEY and OPENAI_API_KEY take priority over GEMINI_API_KEY
    expect(
      resolveAiProviderConfig({
        OPENROUTER_API_KEY: 'or-key',
        GEMINI_API_KEY: 'gem-test-key',
      }),
    ).toMatchObject({
      provider: 'openrouter',
      apiKey: 'or-key',
      baseUrl: 'https://openrouter.ai/api/v1',
      model: 'openai/gpt-4o-mini',
    })

    // Explicit AUDIT_AI_BASE_URL and AUDIT_AI_MODEL overrides are honored
    expect(
      resolveAiProviderConfig({
        GEMINI_API_KEY: 'gem-test-key',
        AUDIT_AI_BASE_URL: 'https://custom-proxy.example.com/v1/',
        AUDIT_AI_MODEL: 'gemini-flash-lite-latest',
        AUDIT_AI_MAX_TOKENS: '900',
      }),
    ).toEqual({
      provider: 'gemini',
      apiKey: 'gem-test-key',
      baseUrl: 'https://custom-proxy.example.com/v1',
      model: 'gemini-flash-lite-latest',
      fallbackModel: null,
      maxTokens: 900,
    })

    const attemptedModels: string[] = []
    const requestedUrls: string[] = []
    const mockGeminiFetch = (async (input: RequestInfo | URL, init?: RequestInit) => {
      const url = String(input)
      requestedUrls.push(url)
      if (url.includes('generativelanguage.googleapis.com/v1beta/openai/chat/completions')) {
        const body = JSON.parse(String(init?.body || '{}')) as { model: string }
        attemptedModels.push(body.model)
        if (body.model === 'gemini-3.5-flash-lite') {
          return new Response(JSON.stringify({ error: { code: 503, status: 'UNAVAILABLE' } }), {
            status: 503,
            headers: { 'content-type': 'application/json' },
          })
        }
        return new Response(
          JSON.stringify({
            choices: [
              {
                finish_reason: 'stop',
                message: {
                  content: JSON.stringify({
                    executive_summary: 'Situs memiliki kecepatan mobile baik namun belum menyediakan /llms.txt dan JSON-LD.',
                    priority_gaps: [
                      {
                        title: 'Publikasikan /llms.txt',
                        impact: 'Mesin pencari AI kesulitan memahami profil dan layanan bisnis secara akurat.',
                        sprint_fix: 'Tambahkan file /llms.txt terstruktur di root domain.',
                      },
                    ],
                  }),
                },
              },
            ],
          }),
          { status: 200, headers: { 'content-type': 'application/json' } },
        )
      }
      if (url.endsWith('/robots.txt') || url.endsWith('/llms.txt')) {
        return new Response('Not found', { status: 404, headers: { 'content-type': 'text/plain' } })
      }
      return new Response(
        '<!doctype html><html lang="id"><head><meta name="viewport" content="width=device-width, initial-scale=1"><title>Studio Arsitek Nusantara</title></head><body><h1>Studio Arsitek</h1><a href="https://wa.me/62811223344">WA</a></body></html>',
        { status: 200, headers: { 'content-type': 'text/html; charset=utf-8' } },
      )
    }) as typeof fetch

    const directResult = await synthesizeAiGaps(
      'Studio Arsitek Nusantara',
      'b2b',
      'arsiteknusantara.co.id',
      { overall: 64, mobile_perf: 80, seo: 60, geo_ai: 45, conversion: 70 },
      [],
      'id',
      { GEMINI_API_KEY: 'gem-test-key' },
      mockGeminiFetch,
    )
    expect(directResult.source).toBe('ai_synthesized')
    expect(attemptedModels).toEqual(['gemini-3.5-flash-lite', 'gemini-flash-lite-latest'])

    const handler = createAuditApiHandler({
      env: {
        AUDIT_SIGNING_SECRET: 'test-signing-secret-32-chars-minimum!!',
        GEMINI_API_KEY: 'gem-test-key',
      },
      fetchImpl: mockGeminiFetch,
      dnsResolver: async () => ['93.184.216.34'],
    })

    const auditCall = createMockReqRes({
      method: 'POST',
      url: '/api/v1/audits',
      body: {
        brand_name: 'Studio Arsitek Nusantara',
        category: 'b2b',
        website_url: 'arsiteknusantara.co.id',
        locale: 'id',
      },
    })
    await handler(auditCall.req, auditCall.res)
    expect(auditCall.getStatus()).toBe(202)
    expect(auditCall.getJson().data.teaser.ai_source).toBe('ai_synthesized')
    expect(requestedUrls).toContain('https://generativelanguage.googleapis.com/v1beta/openai/chat/completions')
  })

  it('publishes static public/llms.txt matching Shared/llms.txt, scores 15/15 on geo_llms_txt, and excludes /llms.txt from SPA rewrite', () => {
    const llmsPath = path.resolve(process.cwd(), 'public/llms.txt')
    const sharedLlmsPath = 'C:\\Users\\user\\OpenBot\\Shared\\llms.txt'
    expect(fs.existsSync(llmsPath)).toBe(true)
    const llmsBody = fs.readFileSync(llmsPath, 'utf8')
    if (fs.existsSync(sharedLlmsPath)) {
      expect(llmsBody.replace(/\r\n/g, '\n')).toBe(fs.readFileSync(sharedLlmsPath, 'utf8').replace(/\r\n/g, '\n'))
    }
    expect(llmsBody).toContain('Legacya Sphere - 8-Agent Lean Context (/llms.txt)')
    expect(llmsBody).toContain('Value Ladder & Licenses')

    const auditRes = analyzeSeoAndGeo(
      {
        finalUrl: 'https://legacya-audit.vercel.app/',
        status: 200,
        body: '<!doctype html><html lang="id"><head><meta name="viewport" content="width=device-width, initial-scale=1"><title>Legacya Audit</title><meta name="description" content="Audit SEO, GEO AI, dan konversi WhatsApp dalam 30 detik."></head><body><h1>Legacya AI & Web Audit</h1></body></html>',
        durationMs: 120,
      },
      { status: 200, body: 'User-agent: *\nAllow: /\n' },
      { status: 200, body: llmsBody },
      { available: false, source: 'heuristic_fallback', mobile_score: null, desktop_score: null, lcp_ms: null, cls: null },
      'id',
    )
    const llmsCheck = auditRes.checks.find((c) => c.check_key === 'geo_llms_txt')
    expect(llmsCheck?.severity).toBe('pass')
    expect(llmsCheck?.earned_points).toBe(15)

    const cfg = JSON.parse(fs.readFileSync(path.resolve(process.cwd(), 'vercel.json'), 'utf8')) as {
      rewrites: Array<{ source: string; destination: string }>
    }
    const spaRewrite = cfg.rewrites.find((r) => r.destination === '/index.html')
    const spaRegex = new RegExp(`^${spaRewrite!.source}$`)
    expect(spaRegex.test('/llms.txt')).toBe(false)
    expect(spaRegex.test('/robots.txt')).toBe(false)
  })

  it('verifies HMAC signatures, enforces T1-T3 license rights, issues/verifies lic1 tokens, handles idempotency, and supports revocation', async () => {
    const signingSecret = 'test-signing-secret-32-chars-minimum!!'
    const webhookSecret = 'test-license-webhook-hmac-secret-32c!!'

    // 1. Unconfigured LICENSE_WEBHOOK_SECRET returns 503 with missing_env
    const unconfiguredHandler = createAuditApiHandler({
      env: { AUDIT_SIGNING_SECRET: signingSecret },
    })
    const unconfCall = createMockReqRes({
      method: 'POST',
      url: '/api/v1/webhooks/license',
      body: JSON.stringify({ order_id: 'ORD-001', tier: 'T1', buyer_email: 'buyer@example.com' }),
    })
    await unconfiguredHandler(unconfCall.req, unconfCall.res)
    expect(unconfCall.getStatus()).toBe(503)
    expect(unconfCall.getJson().missing_env).toEqual(['LICENSE_WEBHOOK_SECRET'])

    const deliveredEvents: Array<Record<string, unknown>> = []
    const handler = createAuditApiHandler({
      env: {
        AUDIT_SIGNING_SECRET: signingSecret,
        LICENSE_WEBHOOK_SECRET: webhookSecret,
        LICENSE_DELIVERY_WEBHOOK_URL: 'https://hooks.legacya.internal/license-delivery',
      },
      fetchImpl: (async (_url: RequestInfo | URL, init?: RequestInit) => {
        deliveredEvents.push(JSON.parse(String(init?.body || '{}')) as Record<string, unknown>)
        return new Response('{"ok":true}', { status: 200 })
      }) as typeof fetch,
    })

    // 2. Rejects tampered/missing signature with 401
    const rawT2Body = JSON.stringify({
      order_id: 'ORD-T2-20261209-01',
      tier: 'T2',
      license_rights: 'capped_plr',
      product_code: 'legacya-core-bundle-v1',
      buyer_name: 'Rina Wijaya',
      buyer_email: 'rina@wijaya.co.id',
      whatsapp: '0813-9988-7766',
      payment_provider: 'mayar',
      amount_idr: 499000,
    })
    const badSigCall = createMockReqRes({
      method: 'POST',
      url: '/api/v1/webhooks/license',
      body: rawT2Body,
      headers: { 'x-legacya-signature': 'sha256=deadbeef' },
    })
    await handler(badSigCall.req, badSigCall.res)
    expect(badSigCall.getStatus()).toBe(401)

    // 3. Rejects Stock / invalid tier or mismatched tier rights with 422
    const invalidTierBody = JSON.stringify({
      order_id: 'ORD-STOCK-01',
      tier: 'STOCK',
      buyer_email: 'rina@wijaya.co.id',
    })
    const invalidTierSig = signLicenseWebhookPayload(invalidTierBody, webhookSecret)
    const invalidTierCall = createMockReqRes({
      method: 'POST',
      url: '/api/v1/webhooks/license',
      body: invalidTierBody,
      headers: { 'x-legacya-signature': invalidTierSig },
    })
    await handler(invalidTierCall.req, invalidTierCall.res)
    expect(invalidTierCall.getStatus()).toBe(422)

    const mismatchBody = JSON.stringify({
      order_id: 'ORD-T1-MISMATCH',
      tier: 'T1',
      license_rights: 'whitelabel',
      buyer_email: 'rina@wijaya.co.id',
    })
    const mismatchCall = createMockReqRes({
      method: 'POST',
      url: '/api/v1/webhooks/license',
      body: mismatchBody,
      headers: { 'x-legacya-signature': signLicenseWebhookPayload(mismatchBody, webhookSecret) },
    })
    await handler(mismatchCall.req, mismatchCall.res)
    expect(mismatchCall.getStatus()).toBe(422)

    // 4. Valid timestamped HMAC signature issues signed T2 lic1.* token and normalizes WA E.164
    const nowSec = Math.floor(Date.now() / 1000)
    const validT2Sig = signLicenseWebhookPayload(rawT2Body, webhookSecret, nowSec)
    expect(verifyLicenseWebhookSignature(rawT2Body, validT2Sig, webhookSecret)).toBe(true)

    const issueT2Call = createMockReqRes({
      method: 'POST',
      url: '/api/v1/webhooks/license',
      body: rawT2Body,
      headers: { 'x-legacya-signature': validT2Sig },
    })
    await handler(issueT2Call.req, issueT2Call.res)
    expect(issueT2Call.getStatus()).toBe(201)
    const issuedT2 = issueT2Call.getJson()
    expect(issuedT2.data.tier).toBe('T2')
    expect(issuedT2.data.license_rights).toBe('capped_plr')
    expect(issuedT2.data.whatsapp_e164).toBe('+6281399887766')
    expect(issuedT2.data.expires_at).toBeNull()
    expect(issuedT2.data.license_token).toMatch(/^lic1\./)
    expect(issuedT2.meta.idempotent_replay).toBe(false)
    expect(deliveredEvents).toHaveLength(1)
    expect(deliveredEvents[0].event).toBe('license.issued')

    // 5. Replay with same order_id is idempotent (200, same license_id, no duplicate delivery webhook)
    const replayCall = createMockReqRes({
      method: 'POST',
      url: '/api/v1/webhooks/license',
      body: rawT2Body,
      headers: { 'x-legacya-signature': validT2Sig },
    })
    await handler(replayCall.req, replayCall.res)
    expect(replayCall.getStatus()).toBe(200)
    expect(replayCall.getJson().meta.idempotent_replay).toBe(true)
    expect(replayCall.getJson().data.license_id).toBe(issuedT2.data.license_id)
    expect(deliveredEvents).toHaveLength(1)

    // 6. T3 B2B Retainer defaults to 30-day expiry and whitelabel/b2b_retainer rights
    const rawT3Body = JSON.stringify({
      order_id: 'ORD-T3-B2B-01',
      tier: 't3',
      license_rights: 'whitelabel',
      buyer_email: 'cto@enterprise.co.id',
    })
    const issueT3Call = createMockReqRes({
      method: 'POST',
      url: '/api/v1/webhooks/license',
      body: rawT3Body,
      headers: { 'x-legacya-signature': signLicenseWebhookPayload(rawT3Body, webhookSecret) },
    })
    await handler(issueT3Call.req, issueT3Call.res)
    expect(issueT3Call.getStatus()).toBe(201)
    expect(issueT3Call.getJson().data.tier).toBe('T3')
    expect(issueT3Call.getJson().data.expires_at).toBeTruthy()
    expect(signLicenseToken(verifyLicenseToken(issueT3Call.getJson().data.license_token, signingSecret)!, signingSecret)).toMatch(/^lic1\./)

    // 7. GET /api/v1/licenses/verify validates active token and rejects after revocation
    const licToken: string = issuedT2.data.license_token
    expect(verifyLicenseToken(licToken, signingSecret)?.order_id).toBe('ORD-T2-20261209-01')
    expect(verifyLicenseToken(licToken, 'wrong-secret')).toBeNull()

    const verifyOk = createMockReqRes({
      method: 'GET',
      url: `/api/v1/licenses/verify?token=${encodeURIComponent(licToken)}`,
    })
    await handler(verifyOk.req, verifyOk.res)
    expect(verifyOk.getStatus()).toBe(200)
    expect(verifyOk.getJson().valid).toBe(true)
    expect(verifyOk.getJson().data.tier).toBe('T2')

    // Revoke order_id via signed webhook event
    const revokeBody = JSON.stringify({
      event: 'license.revoked',
      order_id: 'ORD-T2-20261209-01',
    })
    const revokeCall = createMockReqRes({
      method: 'POST',
      url: '/api/v1/webhooks/license',
      body: revokeBody,
      headers: { 'x-legacya-signature': signLicenseWebhookPayload(revokeBody, webhookSecret) },
    })
    await handler(revokeCall.req, revokeCall.res)
    expect(revokeCall.getStatus()).toBe(200)
    expect(revokeCall.getJson().data.status).toBe('revoked')

    const verifyRevoked = createMockReqRes({
      method: 'GET',
      url: '/api/v1/licenses/verify',
      headers: { 'x-license-token': licToken },
    })
    await handler(verifyRevoked.req, verifyRevoked.res)
    expect(verifyRevoked.getStatus()).toBe(403)
    expect(verifyRevoked.getJson().status).toBe('revoked')
  })
})
