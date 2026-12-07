<?php

namespace App\Http\Resources\Api\V1;

use App\Models\AuditRequest;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin AuditRequest
 */
class AuditResource extends JsonResource
{
    public function __construct(
        AuditRequest $resource,
        private readonly bool $unlockedForViewer = false,
    ) {
        parent::__construct($resource);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'public_id' => $this->public_id,
            'brand_name' => $this->brand_name,
            'category' => $this->category,
            'input_url' => $this->input_url,
            'normalized_host' => $this->normalized_host,
            'resolved_url' => $this->resolved_url,
            'locale' => $this->locale,
            'status' => $this->status,
            'scores' => $this->status === 'completed' ? [
                'overall' => $this->overall_score,
                'mobile_perf' => $this->mobile_perf_score,
                'seo' => $this->seo_score,
                'geo_ai' => $this->geo_ai_score,
                'conversion' => $this->conversion_score,
            ] : null,
            'teaser' => $this->teaser_json,
            'is_unlocked_for_viewer' => $this->unlockedForViewer,
            'full_report' => $this->when($this->unlockedForViewer && $this->status === 'completed', fn () => $this->full_report_json),
            'error' => $this->status === 'failed' ? [
                'code' => $this->error_code,
                'message' => $this->error_message,
            ] : null,
            'studio_cta' => [
                'whatsapp_number' => config('audit.studio.whatsapp'),
                'email' => config('audit.studio.email'),
                'portfolio_url' => config('audit.studio.portfolio_url'),
            ],
            'completed_at' => $this->completed_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
