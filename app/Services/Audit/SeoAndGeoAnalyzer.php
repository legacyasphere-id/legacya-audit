<?php

namespace App\Services\Audit;

use DOMDocument;
use DOMXPath;

class SeoAndGeoAnalyzer
{
    public static function sanitizeUntrustedSnippet(?string $raw, int $maxLength = 300): ?string
    {
        if ($raw === null) {
            return null;
        }

        $cleaned = preg_replace('#<(script|style)\b[^>]*>.*?</\1>#is', ' ', $raw) ?? $raw;
        $cleaned = strip_tags($cleaned);
        $cleaned = preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $cleaned) ?? $cleaned;
        $cleaned = trim(preg_replace('/\s+/u', ' ', $cleaned) ?? $cleaned);

        if ($cleaned === '') {
            return null;
        }

        if (mb_strlen($cleaned) > $maxLength) {
            return mb_substr($cleaned, 0, $maxLength - 3).'...';
        }

        return $cleaned;
    }

    /**
     * @param array{final_url: string, status: int, body: string, duration_ms: int} $homePage
     * @param array{status: int, body: string}|null $robotsTxt
     * @param array{status: int, body: string}|null $llmsTxt
     * @param array{available: bool, source: string, mobile_score: int|null, desktop_score: int|null, lcp_ms: int|null, cls: float|null} $pageSpeed
     * @return array{
     *   overall_score: int,
     *   mobile_perf_score: int,
     *   seo_score: int,
     *   geo_ai_score: int,
     *   conversion_score: int,
     *   checks: array<int, array<string, mixed>>,
     *   signals: array<string, mixed>
     * }
     */
    public function analyze(
        array $homePage,
        ?array $robotsTxt,
        ?array $llmsTxt,
        array $pageSpeed,
        string $locale = 'id',
    ): array {
        $isId = $locale === 'id';
        $html = $homePage['body'];
        $finalUrl = $homePage['final_url'];
        $durationMs = $homePage['duration_ms'];
        $htmlBytes = strlen($html);

        $dom = new DOMDocument();
        libxml_use_internal_errors(true);
        @$dom->loadHTML('<?xml encoding="utf-8" ?>'.$html, LIBXML_NOERROR | LIBXML_NOWARNING | LIBXML_NONET);
        libxml_clear_errors();
        $xpath = new DOMXPath($dom);

        $title = self::sanitizeUntrustedSnippet($this->firstNodeText($xpath, '//title'), 180);
        $metaDesc = self::sanitizeUntrustedSnippet($this->firstNodeAttr($xpath, '//meta[translate(@name,"ABCDEFGHIJKLMNOPQRSTUVWXYZ","abcdefghijklmnopqrstuvwxyz")="description"]', 'content'), 260);
        $viewport = self::sanitizeUntrustedSnippet($this->firstNodeAttr($xpath, '//meta[translate(@name,"ABCDEFGHIJKLMNOPQRSTUVWXYZ","abcdefghijklmnopqrstuvwxyz")="viewport"]', 'content'), 180);
        $canonical = self::sanitizeUntrustedSnippet($this->firstNodeAttr($xpath, '//link[translate(@rel,"ABCDEFGHIJKLMNOPQRSTUVWXYZ","abcdefghijklmnopqrstuvwxyz")="canonical"]', 'href'), 240);
        $ogTitle = self::sanitizeUntrustedSnippet($this->firstNodeAttr($xpath, '//meta[@property="og:title"]', 'content'), 160);
        $ogImage = self::sanitizeUntrustedSnippet($this->firstNodeAttr($xpath, '//meta[@property="og:image"]', 'content'), 240);
        $htmlLang = self::sanitizeUntrustedSnippet($this->firstNodeAttr($xpath, '//html', 'lang'), 24);

        $h1Nodes = $xpath->query('//h1');
        $h1Count = $h1Nodes ? $h1Nodes->length : 0;
        $firstH1 = $h1Count > 0 ? self::sanitizeUntrustedSnippet($h1Nodes->item(0)?->textContent, 160) : null;
        $h2Count = $xpath->query('//h2')?->length ?? 0;

        $blockingHeadScripts = $xpath->query('//head//script[@src and not(@defer) and not(@async) and not(@type="module")]')?->length ?? 0;
        $imgNodes = $xpath->query('//img');
        $totalImgs = $imgNodes ? $imgNodes->length : 0;
        $modernOrLazyImgs = 0;
        if ($imgNodes) {
            foreach ($imgNodes as $img) {
                $loading = strtolower((string) $img->attributes?->getNamedItem('loading')?->nodeValue);
                $src = strtolower((string) $img->attributes?->getNamedItem('src')?->nodeValue);
                if ($loading === 'lazy' || str_contains($src, '.webp') || str_contains($src, '.avif') || str_contains($src, '.svg')) {
                    $modernOrLazyImgs++;
                }
            }
        }

        // JSON-LD parsing
        $jsonLdScripts = $xpath->query('//script[translate(@type,"ABCDEFGHIJKLMNOPQRSTUVWXYZ","abcdefghijklmnopqrstuvwxyz")="application/ld+json"]');
        $schemaTypes = [];
        if ($jsonLdScripts) {
            foreach ($jsonLdScripts as $node) {
                $rawJson = trim((string) $node->textContent);
                if ($rawJson === '' || strlen($rawJson) > 100000) {
                    continue;
                }
                $decoded = json_decode($rawJson, true);
                if (is_array($decoded)) {
                    $this->collectSchemaTypes($decoded, $schemaTypes);
                }
            }
        }
        $schemaTypes = array_values(array_unique($schemaTypes));

        // Robots.txt AI crawler check
        $robotsBody = ($robotsTxt && $robotsTxt['status'] >= 200 && $robotsTxt['status'] < 300) ? $robotsTxt['body'] : '';
        $blockedAiBots = $this->detectBlockedAiBots($robotsBody);
        $hasSitemapInRobots = stripos($robotsBody, 'sitemap:') !== false;

        // llms.txt check
        $hasLlmsTxt = $llmsTxt !== null
            && $llmsTxt['status'] >= 200
            && $llmsTxt['status'] < 300
            && strlen(trim($llmsTxt['body'])) >= 40
            && ! str_contains(strtolower(substr( ltrim($llmsTxt['body']), 0, 120)), '<!doctype html');

        // Conversion CTA signals
        $hasWhatsApp = (bool) preg_match('#(wa\.me/|api\.whatsapp\.com|whatsapp)#i', $html);
        $hasFormOrContact = ($xpath->query('//form')?->length ?? 0) > 0
            || (bool) preg_match('#(mailto:|tel:|hubungi|konsultasi|contact|book|schedule|inquir)#i', $html);
        $isHttps = str_starts_with(strtolower($finalUrl), 'https://');
        $hasResponsiveViewport = $viewport !== null && stripos($viewport, 'width=device-width') !== false;
        $blocksZoom = $viewport !== null && (stripos($viewport, 'user-scalable=no') !== false || stripos($viewport, 'maximum-scale=1') !== false);

        $checks = [];

        // --- PILLAR 1: MOBILE & CWV ---
        if ($pageSpeed['available'] && $pageSpeed['mobile_score'] !== null) {
            $psScore = $pageSpeed['mobile_score'];
            $psSeverity = $psScore >= 80 ? 'pass' : ($psScore >= 55 ? 'warn' : 'fail');
            $psEarned = (int) round(55 * ($psScore / 100));
            $checks[] = [
                'pillar' => 'mobile_perf',
                'check_key' => 'perf_pagespeed_mobile',
                'label' => $isId ? 'Skor Lighthouse Mobile (PageSpeed v5)' : 'Mobile Lighthouse Score (PageSpeed v5)',
                'severity' => $psSeverity,
                'weight' => 55,
                'earned_points' => $psEarned,
                'evidence_snippet' => "Mobile score: {$psScore}/100".($pageSpeed['lcp_ms'] ? ", LCP: {$pageSpeed['lcp_ms']}ms" : ''),
                'fix_recommendation' => $isId
                    ? 'Kompres hero asset ke WebP/AVIF, tunda skrip pihak ketiga, dan targetkan LCP di bawah 2.5 detik di jaringan seluler.'
                    : 'Compress hero media to WebP/AVIF, defer third-party scripts, and keep mobile LCP under 2.5s.',
            ];
        } else {
            $fastResponse = $durationMs <= 900 && $htmlBytes <= 250000;
            $moderateResponse = $durationMs <= 2000 && $htmlBytes <= 600000;
            $checks[] = [
                'pillar' => 'mobile_perf',
                'check_key' => 'perf_ttfb_payload',
                'label' => $isId ? 'Kecepatan Respons HTML & Ukuran Dokumen' : 'HTML Response Speed & Document Weight',
                'severity' => $fastResponse ? 'pass' : ($moderateResponse ? 'warn' : 'fail'),
                'weight' => 55,
                'earned_points' => $fastResponse ? 55 : ($moderateResponse ? 36 : 15),
                'evidence_snippet' => sprintf('Response: %dms, HTML: %.1f KB (heuristic mode)', $durationMs, $htmlBytes / 1024),
                'fix_recommendation' => $isId
                    ? 'Aktifkan full-page/edge caching (Cloudflare/Vercel) dan jaga dokumen HTML awal di bawah 150 KB.'
                    : 'Enable edge caching and keep initial HTML payload below 150 KB for fast mobile first paint.',
            ];
        }

        $scriptSeverity = $blockingHeadScripts === 0 ? 'pass' : ($blockingHeadScripts <= 2 ? 'warn' : 'fail');
        $checks[] = [
            'pillar' => 'mobile_perf',
            'check_key' => 'perf_render_blocking',
            'label' => $isId ? 'Skrip Sinkron Penghambat Render' : 'Render-Blocking Synchronous Scripts',
            'severity' => $scriptSeverity,
            'weight' => 25,
            'earned_points' => $blockingHeadScripts === 0 ? 25 : ($blockingHeadScripts <= 2 ? 15 : 5),
            'evidence_snippet' => "Blocking <head> scripts: {$blockingHeadScripts}",
            'fix_recommendation' => $isId
                ? 'Tambahkan atribut defer atau type="module" pada semua tag <script> di dalam <head>.'
                : 'Add defer or type="module" to synchronous <script> tags inside <head>.',
        ];

        $imgRatio = $totalImgs === 0 ? 1.0 : ($modernOrLazyImgs / $totalImgs);
        $imgSeverity = $imgRatio >= 0.7 ? 'pass' : ($imgRatio >= 0.35 ? 'warn' : 'fail');
        $checks[] = [
            'pillar' => 'mobile_perf',
            'check_key' => 'perf_media_hygiene',
            'label' => $isId ? 'Optimasi Gambar Modern (WebP/Lazy)' : 'Modern Image Delivery (WebP/Lazy)',
            'severity' => $imgSeverity,
            'weight' => 20,
            'earned_points' => $imgRatio >= 0.7 ? 20 : ($imgRatio >= 0.35 ? 12 : 4),
            'evidence_snippet' => "Optimized/lazy images: {$modernOrLazyImgs}/{$totalImgs}",
            'fix_recommendation' => $isId
                ? 'Konversi PNG/JPG besar ke WebP/AVIF dan tambahkan loading="lazy" untuk gambar di bawah layar utama.'
                : 'Convert heavy PNG/JPG assets to WebP/AVIF and add loading="lazy" to below-the-fold images.',
        ];

        // --- PILLAR 2: TECHNICAL SEO ---
        $titleLen = $title !== null ? mb_strlen($title) : 0;
        $titleGood = $titleLen >= 20 && $titleLen <= 68;
        $titleWarn = $titleLen > 0 && ! $titleGood;
        $checks[] = [
            'pillar' => 'seo',
            'check_key' => 'seo_title_tag',
            'label' => $isId ? 'Tag <title> Utama & Panjang Ideal' : 'Primary <title> Tag & Length',
            'severity' => $titleGood ? 'pass' : ($titleWarn ? 'warn' : 'fail'),
            'weight' => 30,
            'earned_points' => $titleGood ? 30 : ($titleWarn ? 18 : 0),
            'evidence_snippet' => $title ? "({$titleLen} chars) {$title}" : 'Missing <title>',
            'fix_recommendation' => $isId
                ? 'Tulis judul halaman 30-60 karakter yang memuat nama brand, kategori layanan, dan kota target.'
                : 'Write a 30-60 character <title> pairing your brand name, core service, and target market.',
        ];

        $descLen = $metaDesc !== null ? mb_strlen($metaDesc) : 0;
        $descGood = $descLen >= 65 && $descLen <= 170;
        $descWarn = $descLen > 0 && ! $descGood;
        $checks[] = [
            'pillar' => 'seo',
            'check_key' => 'seo_meta_description',
            'label' => $isId ? 'Meta Description Pencarian' : 'Search Meta Description',
            'severity' => $descGood ? 'pass' : ($descWarn ? 'warn' : 'fail'),
            'weight' => 25,
            'earned_points' => $descGood ? 25 : ($descWarn ? 14 : 0),
            'evidence_snippet' => $metaDesc ? "({$descLen} chars) {$metaDesc}" : 'Missing meta description',
            'fix_recommendation' => $isId
                ? 'Tambahkan <meta name="description"> 110-155 karakter dengan proposisi nilai yang jelas.'
                : 'Add a 110-155 character <meta name="description"> summarizing your core offer and proof.',
        ];

        $h1Good = $h1Count === 1 && $firstH1 !== null && $h2Count >= 1;
        $h1Warn = $h1Count >= 1 && $firstH1 !== null && ! $h1Good;
        $checks[] = [
            'pillar' => 'seo',
            'check_key' => 'seo_heading_structure',
            'label' => $isId ? 'Hierarki Heading H1 & H2' : 'H1 & H2 Heading Hierarchy',
            'severity' => $h1Good ? 'pass' : ($h1Warn ? 'warn' : 'fail'),
            'weight' => 25,
            'earned_points' => $h1Good ? 25 : ($h1Warn ? 14 : 0),
            'evidence_snippet' => "H1 count: {$h1Count}, H2 count: {$h2Count}".($firstH1 ? " | H1: {$firstH1}" : ''),
            'fix_recommendation' => $isId
                ? 'Gunakan tepat satu tag <h1> untuk proposisi utama dan subjudul <h2> terstruktur per layanan.'
                : 'Use exactly one semantic <h1> headline supported by structured <h2> section headings.',
        ];

        $metaSignals = ($canonical ? 1 : 0) + ($ogTitle ? 1 : 0) + ($ogImage ? 1 : 0) + ($hasSitemapInRobots ? 1 : 0);
        $checks[] = [
            'pillar' => 'seo',
            'check_key' => 'seo_canonical_social',
            'label' => $isId ? 'Canonical, OpenGraph & Sitemap' : 'Canonical URL, OpenGraph & Sitemap',
            'severity' => $metaSignals >= 3 ? 'pass' : ($metaSignals >= 1 ? 'warn' : 'fail'),
            'weight' => 20,
            'earned_points' => $metaSignals >= 3 ? 20 : ($metaSignals === 2 ? 13 : ($metaSignals === 1 ? 7 : 0)),
            'evidence_snippet' => sprintf('Canonical: %s, OG Title: %s, OG Image: %s, Sitemap ref: %s', $canonical ? 'yes' : 'no', $ogTitle ? 'yes' : 'no', $ogImage ? 'yes' : 'no', $hasSitemapInRobots ? 'yes' : 'no'),
            'fix_recommendation' => $isId
                ? 'Pasang tag canonical, og:title, og:image untuk preview WhatsApp/IG, serta cantumkan Sitemap di robots.txt.'
                : 'Add canonical URL, og:title, and og:image tags for clean WhatsApp previews plus a Sitemap entry in robots.txt.',
        ];

        // --- PILLAR 3: AI & GEO VISIBILITY ---
        $crawlerSeverity = $blockedAiBots === [] ? ($robotsBody !== '' ? 'pass' : 'warn') : 'fail';
        $checks[] = [
            'pillar' => 'geo_ai',
            'check_key' => 'geo_ai_crawlers',
            'label' => $isId ? 'Akses Crawler AI (GPTBot, ClaudeBot, Perplexity)' : 'AI Search Crawler Access (GPTBot, ClaudeBot, Perplexity)',
            'severity' => $crawlerSeverity,
            'weight' => 30,
            'earned_points' => $blockedAiBots === [] ? ($robotsBody !== '' ? 30 : 22) : 0,
            'evidence_snippet' => $blockedAiBots === []
                ? ($robotsBody !== '' ? 'robots.txt allows AI search bots' : 'robots.txt missing (bots allowed by default, no explicit policy)')
                : 'Blocked bots: '.implode(', ', $blockedAiBots),
            'fix_recommendation' => $isId
                ? 'Sediakan robots.txt eksplisit yang mengizinkan OAI-SearchBot, GPTBot, ClaudeBot, dan PerplexityBot mengindeks halaman publik.'
                : 'Publish an explicit robots.txt allowing OAI-SearchBot, GPTBot, ClaudeBot, and PerplexityBot on public pages.',
        ];

        $hasRichSchema = count($schemaTypes) >= 1;
        $hasDeepSchema = count(array_intersect($schemaTypes, ['Organization', 'LocalBusiness', 'MedicalClinic', 'Restaurant', 'Product', 'Service', 'FAQPage'])) >= 1;
        $checks[] = [
            'pillar' => 'geo_ai',
            'check_key' => 'geo_jsonld_schema',
            'label' => $isId ? 'Structured Data JSON-LD untuk Sitasi AI' : 'JSON-LD Entity Schema for AI Citations',
            'severity' => $hasDeepSchema ? 'pass' : ($hasRichSchema ? 'warn' : 'fail'),
            'weight' => 35,
            'earned_points' => $hasDeepSchema ? 35 : ($hasRichSchema ? 20 : 0),
            'evidence_snippet' => $schemaTypes !== [] ? 'Detected @type: '.implode(', ', array_slice($schemaTypes, 0, 6)) : 'No application/ld+json schema found',
            'fix_recommendation' => $isId
                ? 'Tambahkan JSON-LD Organization/LocalBusiness + FAQPage agar ChatGPT, Gemini, dan Perplexity mengenali layanan, lokasi, dan kontak brand Anda.'
                : 'Add Organization/LocalBusiness and FAQPage JSON-LD so ChatGPT, Gemini, and Perplexity extract verified brand facts.',
        ];

        $checks[] = [
            'pillar' => 'geo_ai',
            'check_key' => 'geo_llms_txt',
            'label' => $isId ? 'Ringkasan Mesin /llms.txt' : 'Machine-Readable /llms.txt Brief',
            'severity' => $hasLlmsTxt ? 'pass' : 'warn',
            'weight' => 15,
            'earned_points' => $hasLlmsTxt ? 15 : 4,
            'evidence_snippet' => $hasLlmsTxt ? '/llms.txt published and readable' : 'No /llms.txt endpoint found',
            'fix_recommendation' => $isId
                ? 'Tambahkan file /llms.txt berisi ringkasan layanan inti, harga/cakupan, lokasi, dan kontak resmi agar agen AI tidak salah mengutip.'
                : 'Publish /llms.txt summarizing core services, target customers, location, and official contact channels for AI agents.',
        ];

        $hasEntityLang = $htmlLang !== null && $firstH1 !== null && $metaDesc !== null;
        $checks[] = [
            'pillar' => 'geo_ai',
            'check_key' => 'geo_entity_clarity',
            'label' => $isId ? 'Kejelasan Bahasa & Entitas Halaman' : 'Language Declaration & Entity Clarity',
            'severity' => $hasEntityLang ? 'pass' : ($htmlLang !== null || $firstH1 !== null ? 'warn' : 'fail'),
            'weight' => 20,
            'earned_points' => $hasEntityLang ? 20 : ($htmlLang !== null || $firstH1 !== null ? 11 : 3),
            'evidence_snippet' => sprintf('html[lang]: %s, H1 present: %s, Meta summary: %s', $htmlLang ?? 'missing', $firstH1 ? 'yes' : 'no', $metaDesc ? 'yes' : 'no'),
            'fix_recommendation' => $isId
                ? 'Tetapkan atribut <html lang="id"> atau "en" dan pastikan teks pembuka menyebut kategori bisnis serta area layanan secara eksplisit.'
                : 'Declare <html lang="..."> and state your business category, deliverables, and geography explicitly above the fold.',
        ];

        // --- PILLAR 4: CONVERSION READINESS ---
        $checks[] = [
            'pillar' => 'conversion',
            'check_key' => 'conv_https_security',
            'label' => $isId ? 'Keamanan HTTPS Aktif' : 'Active HTTPS Encryption',
            'severity' => $isHttps ? 'pass' : 'fail',
            'weight' => 25,
            'earned_points' => $isHttps ? 25 : 0,
            'evidence_snippet' => $isHttps ? "Resolved over HTTPS ({$finalUrl})" : "Insecure HTTP URL ({$finalUrl})",
            'fix_recommendation' => $isId
                ? 'Paksa redirect 301 seluruh trafik HTTP ke HTTPS dengan sertifikat TLS aktif.'
                : 'Force 301 redirect from HTTP to HTTPS with a valid TLS certificate.',
        ];

        $vpGood = $hasResponsiveViewport && ! $blocksZoom;
        $vpWarn = $hasResponsiveViewport && $blocksZoom;
        $checks[] = [
            'pillar' => 'conversion',
            'check_key' => 'conv_mobile_viewport',
            'label' => $isId ? 'Viewport Responsif & Aksesibilitas Sentuh' : 'Responsive Mobile Viewport & Zoom Accessibility',
            'severity' => $vpGood ? 'pass' : ($vpWarn ? 'warn' : 'fail'),
            'weight' => 35,
            'earned_points' => $vpGood ? 35 : ($vpWarn ? 20 : 0),
            'evidence_snippet' => $viewport ?? 'Missing <meta name="viewport">',
            'fix_recommendation' => $isId
                ? 'Gunakan <meta name="viewport" content="width=device-width, initial-scale=1"> tanpa mematikan fitur zoom pengguna.'
                : 'Set <meta name="viewport" content="width=device-width, initial-scale=1"> without disabling pinch-to-zoom.',
        ];

        $ctaGood = $hasWhatsApp && $hasFormOrContact;
        $ctaWarn = $hasWhatsApp || $hasFormOrContact;
        $checks[] = [
            'pillar' => 'conversion',
            'check_key' => 'conv_lead_capture',
            'label' => $isId ? 'Jalur Konversi Cepat (WhatsApp / Form Inquiry)' : 'Direct Lead Capture Path (WhatsApp / Inquiry Form)',
            'severity' => $ctaGood ? 'pass' : ($ctaWarn ? 'warn' : 'fail'),
            'weight' => 40,
            'earned_points' => $ctaGood ? 40 : ($ctaWarn ? 26 : 5),
            'evidence_snippet' => sprintf('WhatsApp CTA: %s, Inquiry Form/Contact link: %s', $hasWhatsApp ? 'detected' : 'missing', $hasFormOrContact ? 'detected' : 'missing'),
            'fix_recommendation' => $isId
                ? 'Pasang tombol WhatsApp pre-filled + form kualifikasi singkat di layar pertama agar pengunjung mobile langsung menghubungi tim Anda.'
                : 'Add a pre-filled WhatsApp CTA paired with a short qualification form so mobile visitors convert in under 30 seconds.',
        ];

        $pillarScores = [
            'mobile_perf' => 0,
            'seo' => 0,
            'geo_ai' => 0,
            'conversion' => 0,
        ];

        foreach ($checks as $c) {
            $pillarScores[$c['pillar']] += $c['earned_points'];
        }

        foreach ($pillarScores as $k => $v) {
            $pillarScores[$k] = max(0, min(100, (int) $v));
        }

        $overall = (int) round(
            ($pillarScores['mobile_perf'] * 0.25)
            + ($pillarScores['seo'] * 0.25)
            + ($pillarScores['geo_ai'] * 0.25)
            + ($pillarScores['conversion'] * 0.25)
        );

        return [
            'overall_score' => $overall,
            'mobile_perf_score' => $pillarScores['mobile_perf'],
            'seo_score' => $pillarScores['seo'],
            'geo_ai_score' => $pillarScores['geo_ai'],
            'conversion_score' => $pillarScores['conversion'],
            'checks' => $checks,
            'signals' => [
                'title' => $title,
                'meta_description' => $metaDesc,
                'h1' => $firstH1,
                'schema_types' => $schemaTypes,
                'has_llms_txt' => $hasLlmsTxt,
                'blocked_ai_bots' => $blockedAiBots,
                'pagespeed_source' => $pageSpeed['source'],
                'response_ms' => $durationMs,
            ],
        ];
    }

    private function firstNodeText(DOMXPath $xpath, string $query): ?string
    {
        $nodes = $xpath->query($query);
        if (! $nodes || $nodes->length === 0) {
            return null;
        }

        return $nodes->item(0)?->textContent;
    }

    private function firstNodeAttr(DOMXPath $xpath, string $query, string $attr): ?string
    {
        $nodes = $xpath->query($query);
        if (! $nodes || $nodes->length === 0) {
            return null;
        }

        return $nodes->item(0)?->attributes?->getNamedItem($attr)?->nodeValue;
    }

    /**
     * @param array<mixed> $node
     * @param array<int, string> $out
     */
    private function collectSchemaTypes(array $node, array &$out): void
    {
        if (isset($node['@type'])) {
            $types = is_array($node['@type']) ? $node['@type'] : [$node['@type']];
            foreach ($types as $t) {
                if (is_string($t)) {
                    $clean = self::sanitizeUntrustedSnippet($t, 60);
                    if ($clean !== null) {
                        $out[] = $clean;
                    }
                }
            }
        }

        foreach ($node as $value) {
            if (is_array($value)) {
                $this->collectSchemaTypes($value, $out);
            }
        }
    }

    /**
     * @return array<int, string>
     */
    private function detectBlockedAiBots(string $robotsTxt): array
    {
        if (trim($robotsTxt) === '') {
            return [];
        }

        $targets = ['gptbot', 'oai-searchbot', 'claudebot', 'anthropic-ai', 'perplexitybot', 'google-extended'];
        $lines = preg_split('/\r\n|\r|\n/', $robotsTxt) ?: [];
        $currentAgents = [];
        $blocked = [];

        foreach ($lines as $rawLine) {
            $line = trim(explode('#', $rawLine, 2)[0]);
            if ($line === '' || ! str_contains($line, ':')) {
                continue;
            }
            [$directive, $val] = array_map('trim', explode(':', $line, 2));
            $directiveLower = strtolower($directive);
            $valLower = strtolower($val);

            if ($directiveLower === 'user-agent') {
                $currentAgents[] = $valLower;
            } elseif ($directiveLower === 'disallow') {
                if ($valLower === '/') {
                    foreach ($currentAgents as $agent) {
                        if ($agent === '*') {
                            $blocked[] = 'All Bots (*)';
                        } elseif (in_array($agent, $targets, true)) {
                            $blocked[] = $agent;
                        }
                    }
                }
            } elseif ($directiveLower !== 'allow' && $directiveLower !== 'crawl-delay') {
                $currentAgents = [];
            }
        }

        return array_values(array_unique($blocked));
    }
}
