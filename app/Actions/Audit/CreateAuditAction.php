<?php

namespace App\Actions\Audit;

use App\Jobs\RunAuditJob;
use App\Models\AuditRequest;
use App\Services\Audit\UrlSafetyValidator;
use Illuminate\Support\Facades\DB;

class CreateAuditAction
{
    public function __construct(
        private readonly UrlSafetyValidator $validator,
    ) {}

    /**
     * @param array{brand_name: string, category: string, website_url: string, locale?: string} $data
     * @return array{audit: AuditRequest, cached: bool}
     */
    public function execute(array $data, string $ipAddress): array
    {
        $resolved = $this->validator->validateAndResolve($data['website_url']);
        $normalizedHost = $this->validator->extractNormalizedHost($resolved['url']);
        $locale = in_array($data['locale'] ?? 'id', ['id', 'en'], true) ? $data['locale'] : 'id';
        $ipHash = hash('sha256', $ipAddress.'|'.config('app.key'));
        $cacheHours = (int) config('audit.cache_hours', 24);

        $cachedSource = AuditRequest::query()
            ->with('checks')
            ->where('normalized_host', $normalizedHost)
            ->where('locale', $locale)
            ->where('status', 'completed')
            ->where('created_at', '>=', now()->subHours($cacheHours))
            ->latest('id')
            ->first();

        if ($cachedSource !== null) {
            $cloned = DB::transaction(function () use ($cachedSource, $data, $resolved, $normalizedHost, $locale, $ipHash): AuditRequest {
                $audit = AuditRequest::query()->create([
                    'brand_name' => trim($data['brand_name']),
                    'category' => $data['category'],
                    'input_url' => $resolved['url'],
                    'normalized_host' => $normalizedHost,
                    'resolved_url' => $cachedSource->resolved_url,
                    'locale' => $locale,
                    'status' => 'completed',
                    'overall_score' => $cachedSource->overall_score,
                    'mobile_perf_score' => $cachedSource->mobile_perf_score,
                    'seo_score' => $cachedSource->seo_score,
                    'geo_ai_score' => $cachedSource->geo_ai_score,
                    'conversion_score' => $cachedSource->conversion_score,
                    'teaser_json' => $cachedSource->teaser_json,
                    'full_report_json' => $cachedSource->full_report_json,
                    'is_unlocked' => false,
                    'requester_ip_hash' => $ipHash,
                    'completed_at' => now(),
                ]);

                foreach ($cachedSource->checks as $check) {
                    $audit->checks()->create([
                        'pillar' => $check->pillar,
                        'check_key' => $check->check_key,
                        'label' => $check->label,
                        'severity' => $check->severity,
                        'weight' => $check->weight,
                        'earned_points' => $check->earned_points,
                        'evidence_snippet' => $check->evidence_snippet,
                        'fix_recommendation' => $check->fix_recommendation,
                    ]);
                }

                return $audit;
            });

            return ['audit' => $cloned->fresh() ?? $cloned, 'cached' => true];
        }

        $audit = AuditRequest::query()->create([
            'brand_name' => trim($data['brand_name']),
            'category' => $data['category'],
            'input_url' => $resolved['url'],
            'normalized_host' => $normalizedHost,
            'locale' => $locale,
            'status' => 'queued',
            'requester_ip_hash' => $ipHash,
        ]);

        RunAuditJob::dispatch($audit->id);

        return ['audit' => $audit->fresh() ?? $audit, 'cached' => false];
    }
}
