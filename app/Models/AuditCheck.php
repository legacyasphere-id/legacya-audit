<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuditCheck extends Model
{
    protected $fillable = [
        'audit_request_id',
        'pillar',
        'check_key',
        'label',
        'severity',
        'weight',
        'earned_points',
        'evidence_snippet',
        'fix_recommendation',
    ];

    protected function casts(): array
    {
        return [
            'weight' => 'integer',
            'earned_points' => 'integer',
        ];
    }

    /** @return BelongsTo<AuditRequest, $this> */
    public function auditRequest(): BelongsTo
    {
        return $this->belongsTo(AuditRequest::class);
    }
}
