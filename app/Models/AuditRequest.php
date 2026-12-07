<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class AuditRequest extends Model
{
    use HasFactory;

    protected $fillable = [
        'public_id',
        'brand_name',
        'category',
        'input_url',
        'normalized_host',
        'resolved_url',
        'locale',
        'status',
        'overall_score',
        'mobile_perf_score',
        'seo_score',
        'geo_ai_score',
        'conversion_score',
        'teaser_json',
        'full_report_json',
        'is_unlocked',
        'error_code',
        'error_message',
        'requester_ip_hash',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'overall_score' => 'integer',
            'mobile_perf_score' => 'integer',
            'seo_score' => 'integer',
            'geo_ai_score' => 'integer',
            'conversion_score' => 'integer',
            'teaser_json' => 'array',
            'full_report_json' => 'array',
            'is_unlocked' => 'boolean',
            'completed_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (AuditRequest $audit): void {
            if (empty($audit->public_id)) {
                $audit->public_id = (string) Str::ulid();
            }
        });
    }

    /** @return HasMany<AuditCheck, $this> */
    public function checks(): HasMany
    {
        return $this->hasMany(AuditCheck::class);
    }

    /** @return HasMany<AuditLead, $this> */
    public function leads(): HasMany
    {
        return $this->hasMany(AuditLead::class);
    }
}
