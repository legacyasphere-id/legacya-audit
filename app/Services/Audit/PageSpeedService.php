<?php

namespace App\Services\Audit;

use Illuminate\Support\Facades\Http;
use Throwable;

class PageSpeedService
{
    /**
     * @return array{available: bool, source: string, mobile_score: int|null, desktop_score: int|null, lcp_ms: int|null, cls: float|null}
     */
    public function analyze(string $url): array
    {
        $apiKey = trim((string) config('audit.pagespeed.api_key', ''));
        if ($apiKey === '') {
            return [
                'available' => false,
                'source' => 'heuristic_fallback',
                'mobile_score' => null,
                'desktop_score' => null,
                'lcp_ms' => null,
                'cls' => null,
            ];
        }

        $endpoint = (string) config('audit.pagespeed.endpoint');
        $timeout = (int) config('audit.pagespeed.timeout', 12);

        try {
            $mobileResp = Http::timeout($timeout)->get($endpoint, [
                'url' => $url,
                'strategy' => 'mobile',
                'category' => 'performance',
                'key' => $apiKey,
            ]);

            if (! $mobileResp->successful()) {
                return $this->fallbackResult();
            }

            $mobileData = $mobileResp->json();
            $mobileRaw = data_get($mobileData, 'lighthouseResult.categories.performance.score');
            if (! is_numeric($mobileRaw)) {
                return $this->fallbackResult();
            }

            $desktopScore = null;
            $desktopResp = Http::timeout($timeout)->get($endpoint, [
                'url' => $url,
                'strategy' => 'desktop',
                'category' => 'performance',
                'key' => $apiKey,
            ]);
            if ($desktopResp->successful()) {
                $desktopRaw = data_get($desktopResp->json(), 'lighthouseResult.categories.performance.score');
                if (is_numeric($desktopRaw)) {
                    $desktopScore = (int) round(((float) $desktopRaw) * 100);
                }
            }

            $lcpNumeric = data_get($mobileData, 'lighthouseResult.audits.largest-contentful-paint.numericValue');
            $clsNumeric = data_get($mobileData, 'lighthouseResult.audits.cumulative-layout-shift.numericValue');

            return [
                'available' => true,
                'source' => 'pagespeed_v5',
                'mobile_score' => (int) round(((float) $mobileRaw) * 100),
                'desktop_score' => $desktopScore,
                'lcp_ms' => is_numeric($lcpNumeric) ? (int) round((float) $lcpNumeric) : null,
                'cls' => is_numeric($clsNumeric) ? round((float) $clsNumeric, 3) : null,
            ];
        } catch (Throwable) {
            return $this->fallbackResult();
        }
    }

    /**
     * @return array{available: bool, source: string, mobile_score: null, desktop_score: null, lcp_ms: null, cls: null}
     */
    private function fallbackResult(): array
    {
        return [
            'available' => false,
            'source' => 'heuristic_fallback',
            'mobile_score' => null,
            'desktop_score' => null,
            'lcp_ms' => null,
            'cls' => null,
        ];
    }
}
