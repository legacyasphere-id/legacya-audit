<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuditLead extends Model
{
    protected $fillable = [
        'audit_request_id',
        'contact_name',
        'company_name',
        'whatsapp_e164',
        'email',
        'consent_marketing',
        'sprint_interest',
        'unlocked_token_hash',
        'unlocked_at',
    ];

    protected function casts(): array
    {
        return [
            'consent_marketing' => 'boolean',
            'unlocked_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<AuditRequest, $this> */
    public function auditRequest(): BelongsTo
    {
        return $this->belongsTo(AuditRequest::class);
    }
}
