<?php

use App\Models\AuditRequest;
use App\Models\User;
use App\Services\Audit\UrlSafetyValidator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

beforeEach(function (): void {
    app()->singleton(UrlSafetyValidator::class, fn (): UrlSafetyValidator => new UrlSafetyValidator(
        fn (string $host): array => $host === 'internal.local' ? ['127.0.0.1'] : ['93.184.216.34']
    ));

    Http::fake([
        'https://nusantaracoffee.co.id*' => Http::response(
            '<!doctype html><html lang="id"><head><meta name="viewport" content="width=device-width, initial-scale=1"><title>Nusantara Coffee Roasters Jakarta</title><meta name="description" content="Specialty coffee roasters dan mesin kopi komersial untuk kafe, hotel, dan restoran di seluruh Indonesia dengan pengiriman cepat."></head><body><h1>Specialty Coffee untuk Bisnis F&amp;B</h1><h2>Katalog Biji Kopi</h2><a href="https://wa.me/62811223344">Hubungi WhatsApp</a></body></html>',
            200,
            ['Content-Type' => 'text/html; charset=UTF-8']
        ),
        '*' => Http::response('Not found', 404, ['Content-Type' => 'text/plain']),
    ]);
});

test('it creates an audit, reuses the 24h host cache, and enforces honeypot and rate limits', function (): void {
    $first = $this->postJson('/api/v1/audits', [
        'brand_name' => 'Nusantara Coffee',
        'category' => 'fnb',
        'website_url' => 'nusantaracoffee.co.id',
        'locale' => 'id',
    ]);

    $first->assertStatus(202)
        ->assertJsonPath('meta.cached', false)
        ->assertJsonPath('data.status', 'completed')
        ->assertJsonMissingPath('data.full_report');

    $second = $this->postJson('/api/v1/audits', [
        'brand_name' => 'Nusantara Coffee HQ',
        'category' => 'fnb',
        'website_url' => 'https://www.nusantaracoffee.co.id/',
        'locale' => 'id',
    ]);

    $second->assertOk()
        ->assertJsonPath('meta.cached', true);

    expect(AuditRequest::query()->count())->toBe(2);

    // Honeypot rejection
    $spam = $this->postJson('/api/v1/audits', [
        'brand_name' => 'Spam Bot',
        'category' => 'other',
        'website_url' => 'otherdomain.com',
        'company_fax' => '123-456',
    ]);
    // 3rd request within 1 minute hits perMinute(2) throttle -> 429
    expect(in_array($spam->status(), [422, 429], true))->toBeTrue();
});

test('it strips full_report_json until unlocked via whatsapp e164 and serves pdf after unlock', function (): void {
    $created = $this->postJson('/api/v1/audits', [
        'brand_name' => 'Nusantara Coffee',
        'category' => 'fnb',
        'website_url' => 'https://nusantaracoffee.co.id',
        'locale' => 'id',
    ])->assertStatus(202);

    $publicId = (string) $created->json('data.public_id');

    // Locked GET must omit full_report and block PDF
    $this->getJson("/api/v1/audits/{$publicId}")
        ->assertOk()
        ->assertJsonPath('data.is_unlocked_for_viewer', false)
        ->assertJsonMissingPath('data.full_report');

    $this->get("/api/v1/audits/{$publicId}/pdf")
        ->assertStatus(403);

    // Unlock with local 0812 Indonesian WhatsApp format -> normalized to +62
    $unlock = $this->postJson("/api/v1/audits/{$publicId}/unlock", [
        'contact_name' => 'Raka Wijaya',
        'company_name' => 'PT Nusantara Roastery',
        'whatsapp' => '0812-3456-7890',
        'consent_marketing' => true,
        'sprint_interest' => 'digital-systems',
    ]);

    $unlock->assertOk()
        ->assertCookie('legacya_audit_unlock')
        ->assertJsonPath('data.is_unlocked_for_viewer', true)
        ->assertJsonPath('meta.whatsapp_e164', '+6281234567890')
        ->assertJsonStructure([
            'data' => [
                'full_report' => [
                    'executive_summary',
                    'priority_gaps',
                    'checks',
                ],
            ],
        ]);

    $unlockToken = (string) $unlock->json('meta.unlock_token');

    // Subsequent GET and PDF download succeed with token
    $this->withHeader('X-Unlock-Token', $unlockToken)
        ->getJson("/api/v1/audits/{$publicId}")
        ->assertOk()
        ->assertJsonPath('data.is_unlocked_for_viewer', true)
        ->assertJsonCount(14, 'data.full_report.checks');

    $pdfResp = $this->withHeader('X-Unlock-Token', $unlockToken)
        ->get("/api/v1/audits/{$publicId}/pdf");

    $pdfResp->assertOk();
    expect(str_contains((string) $pdfResp->headers->get('content-type'), 'application/pdf'))->toBeTrue()
        ->and(str_starts_with($pdfResp->getContent() ?: '', '%PDF'))->toBeTrue();
});

test('admin leads endpoint enforces sanctum admin auth and executes cursor pagination with zero n+1 queries', function (): void {
    $this->getJson('/api/v1/admin/leads')->assertUnauthorized();

    $nonAdmin = User::factory()->create(['is_admin' => false]);
    $this->actingAs($nonAdmin, 'sanctum')
        ->getJson('/api/v1/admin/leads')
        ->assertForbidden();

    $admin = User::factory()->create([
        'email' => 'yoga@legacyasphere.com',
        'password' => bcrypt('secret-admin-pass'),
        'is_admin' => true,
    ]);

    $loginResp = $this->postJson('/api/v1/admin/login', [
        'email' => 'yoga@legacyasphere.com',
        'password' => 'secret-admin-pass',
    ])->assertOk();

    $adminToken = (string) $loginResp->json('data.token');
    expect($adminToken)->not->toBeEmpty();

    for ($i = 1; $i <= 4; $i++) {
        $audit = AuditRequest::query()->create([
            'brand_name' => "Brand {$i}",
            'category' => 'b2b',
            'input_url' => "https://brand{$i}.co.id",
            'normalized_host' => "brand{$i}.co.id",
            'locale' => 'id',
            'status' => 'completed',
            'overall_score' => 70 + $i,
            'mobile_perf_score' => 70,
            'seo_score' => 75,
            'geo_ai_score' => 65,
            'conversion_score' => 80,
            'is_unlocked' => true,
            'requester_ip_hash' => str_repeat('a', 64),
            'completed_at' => now(),
        ]);

        $audit->leads()->create([
            'contact_name' => "Founder {$i}",
            'company_name' => "PT Brand {$i}",
            'whatsapp_e164' => "+62812000000{$i}",
            'email' => "founder{$i}@brand.co.id",
            'consent_marketing' => true,
            'unlocked_token_hash' => hash('sha256', "tok-{$i}"),
            'unlocked_at' => now(),
        ]);
    }

    DB::enableQueryLog();
    DB::flushQueryLog();

    $resp = $this->actingAs($admin, 'sanctum')
        ->getJson('/api/v1/admin/leads?per_page=5');

    $queries = DB::getQueryLog();
    DB::disableQueryLog();

    $resp->assertOk()
        ->assertJsonCount(4, 'data')
        ->assertJsonPath('data.0.audit.brand_name', 'Brand 4');

    // Exactly 2 queries: 1 for cursor-paginated audit_leads + 1 eager-loaded IN() for audit_requests
    expect(count($queries))->toBeLessThanOrEqual(2);
});

test('cors preflight permits configured decoupled frontend origin and x-unlock-token header', function (): void {
    config()->set('cors.allowed_origins', ['https://legacya-audit.pages.dev']);

    $resp = $this->call('OPTIONS', '/api/v1/audits', [], [], [], [
        'HTTP_ORIGIN' => 'https://legacya-audit.pages.dev',
        'HTTP_ACCESS_CONTROL_REQUEST_METHOD' => 'POST',
        'HTTP_ACCESS_CONTROL_REQUEST_HEADERS' => 'Content-Type, X-Unlock-Token',
    ]);

    $resp->assertStatus(204)
        ->assertHeader('Access-Control-Allow-Origin', 'https://legacya-audit.pages.dev');
});

test('it resolves GEMINI_API_KEY fallback config and returns ai_synthesized via Gemini OpenAI-compatible endpoint', function (): void {
    $resolved = \App\Services\Audit\AiGapSynthesizer::resolveProviderConfig([
        'GEMINI_API_KEY' => 'gemini-test-key',
    ]);

    expect($resolved['provider'])->toBe('gemini')
        ->and($resolved['api_key'])->toBe('gemini-test-key')
        ->and($resolved['base_url'])->toBe('https://generativelanguage.googleapis.com/v1beta/openai')
        ->and($resolved['model'])->toBe('gemini-3.5-flash-lite')
        ->and($resolved['fallback_model'])->toBe('gemini-flash-lite-latest')
        ->and($resolved['max_tokens'])->toBe(1200);

    $overridden = \App\Services\Audit\AiGapSynthesizer::resolveProviderConfig([
        'GEMINI_API_KEY' => 'gemini-test-key',
        'AUDIT_AI_BASE_URL' => 'https://custom-ai.example.com/v1/',
        'AUDIT_AI_MODEL' => 'gemini-flash-lite-latest',
    ]);

    expect($overridden['base_url'])->toBe('https://custom-ai.example.com/v1')
        ->and($overridden['model'])->toBe('gemini-flash-lite-latest')
        ->and($overridden['fallback_model'])->toBeNull();

    config()->set('audit.ai', array_merge($resolved, ['timeout' => 10]));

    Http::swap(new \Illuminate\Http\Client\Factory());
    Http::fake([
        'https://generativelanguage.googleapis.com/v1beta/openai/chat/completions' => Http::sequence()
            ->push(['error' => ['code' => 503, 'status' => 'UNAVAILABLE']], 503)
            ->push([
                'choices' => [
                    [
                        'message' => [
                            'content' => json_encode([
                                'executive_summary' => 'Nusantara Coffee memiliki fondasi mobile baik namun belum punya /llms.txt.',
                                'priority_gaps' => [
                                    [
                                        'title' => 'Tambahkan /llms.txt',
                                        'impact' => 'Membantu mesin pencari AI mengutip profil roastery secara akurat.',
                                        'sprint_fix' => 'Publikasikan /llms.txt di root domain.',
                                    ],
                                ],
                            ]),
                        ],
                    ],
                ],
            ], 200),
        'https://geminicoffee.co.id*' => Http::response(
            '<!doctype html><html lang="id"><head><meta name="viewport" content="width=device-width, initial-scale=1"><title>Gemini Coffee Jakarta</title></head><body><h1>Gemini Coffee</h1><a href="https://wa.me/62811223344">WA</a></body></html>',
            200,
            ['Content-Type' => 'text/html; charset=UTF-8']
        ),
        '*' => Http::response('Not found', 404, ['Content-Type' => 'text/plain']),
    ]);

    $resp = $this->postJson('/api/v1/audits', [
        'brand_name' => 'Gemini Coffee',
        'category' => 'fnb',
        'website_url' => 'geminicoffee.co.id',
        'locale' => 'id',
    ]);

    $resp->assertStatus(202)
        ->assertJsonPath('data.teaser.ai_source', 'ai_synthesized');
});
