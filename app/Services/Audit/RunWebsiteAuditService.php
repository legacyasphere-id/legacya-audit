<?php

namespace App\Services\Audit;

use App\Exceptions\UnsafeAuditUrlException;
use App\Models\AuditRequest;
use Illuminate\Support\Facades\DB;
use Throwable;

class RunWebsiteAuditService
{
    public function __construct(
        private readonly SsrfSafeHttpFetcher $fetcher,
        private readonly PageSpeedService $pageSpeed,
        private readonly SeoAndGeoAnalyzer $analyzer,
        private readonly AiGapSynthesizer $synthesizer,
    ) {}

    public function execute(AuditRequest $audit): AuditRequest
    {
        $audit->update([
            'status' => 'running',
            'error_code' => null,
            'error_message' => null,
        ]);

        try {
            $homePage = $this->fetcher->fetchText($audit->input_url, false);
            $finalUrl = $homePage['final_url'];

            $origin = $this->extractOrigin($finalUrl);

            $robotsResult = null;
            try {
                $robotsFetch = $this->fetcher->fetchText("{$origin}/robots.txt", true);
                $robotsResult = ['status' => $robotsFetch['status'], 'body' => $robotsFetch['body']];
            } catch (Throwable) {
                $robotsResult = null;
            }

            $llmsResult = null;
            try {
                $llmsFetch = $this->fetcher->fetchText("{$origin}/llms.txt", true);
                $llmsResult = ['status' => $llmsFetch['status'], 'body' => $llmsFetch['body']];
            } catch (Throwable) {
                $llmsResult = null;
            }

            $pageSpeedData = $this->pageSpeed->analyze($finalUrl);
            $analysis = $this->analyzer->analyze($homePage, $robotsResult, $llmsResult, $pageSpeedData, $audit->locale);

            $scores = [
                'overall_score' => $analysis['overall_score'],
                'mobile_perf_score' => $analysis['mobile_perf_score'],
                'seo_score' => $analysis['seo_score'],
                'geo_ai_score' => $analysis['geo_ai_score'],
                'conversion_score' => $analysis['conversion_score'],
            ];

            $synthesis = $this->synthesizer->synthesize(
                $audit->brand_name,
                $audit->category,
                $audit->normalized_host,
                $scores,
                $analysis['checks'],
                $audit->locale,
            );

            $failingCount = count(array_filter($analysis['checks'], static fn (array $c): bool => $c['severity'] === 'fail'));
            $warningCount = count(array_filter($analysis['checks'], static fn (array $c): bool => $c['severity'] === 'warn'));
            $passingCount = count(array_filter($analysis['checks'], static fn (array $c): bool => $c['severity'] === 'pass'));

            $topGap = $synthesis['priority_gaps'][0] ?? null;

            $teaser = [
                'grade' => $this->scoreToGrade($analysis['overall_score']),
                'executive_summary' => $synthesis['executive_summary'],
                'counts' => [
                    'fail' => $failingCount,
                    'warn' => $warningCount,
                    'pass' => $passingCount,
                    'locked_items' => max(0, count($analysis['checks']) - 1),
                ],
                'preview_gap' => $topGap,
                'pagespeed_source' => $pageSpeedData['source'],
                'ai_source' => $synthesis['source'],
            ];

            $fullReport = [
                'executive_summary' => $synthesis['executive_summary'],
                'ai_source' => $synthesis['source'],
                'pagespeed' => $pageSpeedData,
                'signals' => $analysis['signals'],
                'priority_gaps' => $synthesis['priority_gaps'],
                'checks' => $analysis['checks'],
                'recommended_sprint' => $this->recommendSprintTrack($scores, $audit->locale),
            ];

            DB::transaction(function () use ($audit, $finalUrl, $analysis, $teaser, $fullReport): void {
                $audit->checks()->delete();
                foreach ($analysis['checks'] as $check) {
                    $audit->checks()->create($check);
                }

                $audit->update([
                    'resolved_url' => $finalUrl,
                    'status' => 'completed',
                    'overall_score' => $analysis['overall_score'],
                    'mobile_perf_score' => $analysis['mobile_perf_score'],
                    'seo_score' => $analysis['seo_score'],
                    'geo_ai_score' => $analysis['geo_ai_score'],
                    'conversion_score' => $analysis['conversion_score'],
                    'teaser_json' => $teaser,
                    'full_report_json' => $fullReport,
                    'completed_at' => now(),
                ]);
            });

            return $audit->fresh(['checks']) ?? $audit;
        } catch (UnsafeAuditUrlException $e) {
            $audit->update([
                'status' => 'failed',
                'error_code' => $e->errorCode,
                'error_message' => $e->getMessage(),
            ]);

            return $audit;
        } catch (Throwable $e) {
            $audit->update([
                'status' => 'failed',
                'error_code' => 'audit_runtime_error',
                'error_message' => 'Unable to complete audit for the target URL.',
            ]);

            return $audit;
        }
    }

    private function extractOrigin(string $url): string
    {
        $parts = parse_url($url);
        $scheme = $parts['scheme'] ?? 'https';
        $host = $parts['host'] ?? '';
        $port = isset($parts['port']) ? ':'.$parts['port'] : '';

        return "{$scheme}://{$host}{$port}";
    }

    private function scoreToGrade(int $score): string
    {
        if ($score >= 85) {
            return 'A';
        }
        if ($score >= 70) {
            return 'B';
        }
        if ($score >= 55) {
            return 'C';
        }

        return 'D';
    }

    /**
     * @param array<string, int> $scores
     * @return array{track: string, timeline: string, summary: string}
     */
    private function recommendSprintTrack(array $scores, string $locale): array
    {
        $isId = $locale === 'id';
        if ($scores['geo_ai_score'] < 65 || $scores['seo_score'] < 65) {
            return [
                'track' => $isId ? 'Digital Systems & AI Visibility Sprint' : 'Digital Systems & AI Visibility Sprint',
                'timeline' => $isId ? '2-3 Minggu' : '2-3 Weeks',
                'summary' => $isId
                    ? 'Rebuild arsitektur halaman cepat + JSON-LD Schema + /llms.txt + alur konversi WhatsApp terukur bersama Legacya Sphere.'
                    : 'Ship a fast search-indexed web system with JSON-LD entity schema, /llms.txt, and tracked WhatsApp lead capture with Legacya Sphere.',
            ];
        }

        return [
            'track' => 'Combined Studio Partnership (System + Campaign Visuals)',
            'timeline' => $isId ? '2-4 Minggu' : '2-4 Weeks',
            'summary' => $isId
                ? 'Tingkatkan kecepatan mobile dan pasangkan halaman landing dengan aset visual kampanye siap-iklan.'
                : 'Tighten mobile speed and pair your landing flow with conversion-focused campaign visuals.',
        ];
    }
}
