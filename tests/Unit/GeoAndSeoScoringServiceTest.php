<?php

use App\Services\Audit\AiGapSynthesizer;
use App\Services\Audit\SeoAndGeoAnalyzer;

test('it scores seo, geo ai schema, robots rules, llms txt, and strips untrusted script tags', function (): void {
    $analyzer = new SeoAndGeoAnalyzer();

    $html = <<<'HTML'
    <!DOCTYPE html>
    <html lang="id">
    <head>
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Klinik Gigi Senyum Bekasi - Perawatan Ortodonti Modern <script>alert(1)</script></title>
        <meta name="description" content="Klinik gigi keluarga dan ortodonti modern di Bekasi dengan booking online 24 jam, dokter spesialis berpengalaman, dan layanan transparan.">
        <link rel="canonical" href="https://kliniksenyum.co.id/">
        <meta property="og:title" content="Klinik Gigi Senyum Bekasi">
        <meta property="og:image" content="https://kliniksenyum.co.id/og.webp">
        <script type="application/ld+json">
        {"@context":"https://schema.org","@type":["MedicalClinic","LocalBusiness"],"name":"Klinik Gigi Senyum"}
        </script>
    </head>
    <body>
        <h1>Perawatan Gigi Modern untuk Keluarga Anda</h1>
        <h2>Layanan Unggulan</h2>
        <img src="/hero.webp" loading="lazy" alt="Klinik">
        <form action="/book"><button type="submit">Jadwalkan</button></form>
        <a href="https://wa.me/6281234567890">Konsultasi WhatsApp</a>
    </body>
    </html>
    HTML;

    $robots = [
        'status' => 200,
        'body' => "User-agent: *\nAllow: /\nSitemap: https://kliniksenyum.co.id/sitemap.xml\n",
    ];
    $llms = [
        'status' => 200,
        'body' => "# Klinik Gigi Senyum\nLayanan perawatan gigi dan ortodonti keluarga di Bekasi Selatan dengan jadwal fleksibel.",
    ];
    $pageSpeed = [
        'available' => false,
        'source' => 'heuristic_fallback',
        'mobile_score' => null,
        'desktop_score' => null,
        'lcp_ms' => null,
        'cls' => null,
    ];

    $result = $analyzer->analyze(
        ['final_url' => 'https://kliniksenyum.co.id/', 'status' => 200, 'body' => $html, 'duration_ms' => 320],
        $robots,
        $llms,
        $pageSpeed,
        'id',
    );

    expect($result['overall_score'])->toBeGreaterThanOrEqual(90)
        ->and($result['seo_score'])->toBe(100)
        ->and($result['geo_ai_score'])->toBe(100)
        ->and($result['conversion_score'])->toBe(100)
        ->and($result['signals']['title'])->not->toContain('<script>')
        ->and($result['checks'])->toHaveCount(14);

    $synthesizer = new AiGapSynthesizer();
    $fallback = $synthesizer->deterministicFallback(
        'Klinik Gigi Senyum',
        'clinic',
        'kliniksenyum.co.id',
        [
            'overall_score' => $result['overall_score'],
            'mobile_perf_score' => $result['mobile_perf_score'],
            'seo_score' => $result['seo_score'],
            'geo_ai_score' => $result['geo_ai_score'],
            'conversion_score' => $result['conversion_score'],
        ],
        $result['checks'],
        'id',
    );

    expect($fallback['source'])->toBe('deterministic_fallback')
        ->and($fallback['priority_gaps'])->toHaveCount(3);
});

test('it penalizes blocked gptbot and missing seo metadata', function (): void {
    $analyzer = new SeoAndGeoAnalyzer();

    $result = $analyzer->analyze(
        ['final_url' => 'http://legacy-site.co.id/', 'status' => 200, 'body' => '<html><body><p>Plain</p></body></html>', 'duration_ms' => 2500],
        ['status' => 200, 'body' => "User-agent: GPTBot\nDisallow: /\n"],
        null,
        ['available' => false, 'source' => 'heuristic_fallback', 'mobile_score' => null, 'desktop_score' => null, 'lcp_ms' => null, 'cls' => null],
        'en',
    );

    expect($result['geo_ai_score'])->toBeLessThan(35)
        ->and($result['seo_score'])->toBe(0)
        ->and($result['signals']['blocked_ai_bots'])->toContain('gptbot');
});
