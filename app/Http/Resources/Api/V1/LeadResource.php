<?php

namespace App\Http\Resources\Api\V1;

use App\Models\AuditLead;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin AuditLead
 */
class LeadResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'contact_name' => $this->contact_name,
            'company_name' => $this->company_name,
            'whatsapp_e164' => $this->whatsapp_e164,
            'email' => $this->email,
            'consent_marketing' => $this->consent_marketing,
            'sprint_interest' => $this->sprint_interest,
            'unlocked_at' => $this->unlocked_at?->toIso8601String(),
            'audit' => $this->whenLoaded('auditRequest', fn (): array => [
                'public_id' => $this->auditRequest->public_id,
                'brand_name' => $this->auditRequest->brand_name,
                'category' => $this->auditRequest->category,
                'normalized_host' => $this->auditRequest->normalized_host,
                'overall_score' => $this->auditRequest->overall_score,
                'locale' => $this->auditRequest->locale,
            ]),
        ];
    }
}
