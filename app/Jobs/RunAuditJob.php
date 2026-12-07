<?php

namespace App\Jobs;

use App\Models\AuditRequest;
use App\Services\Audit\RunWebsiteAuditService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class RunAuditJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 35;

    public function __construct(
        public readonly int $auditRequestId,
    ) {}

    public function handle(RunWebsiteAuditService $service): void
    {
        $audit = AuditRequest::query()->find($this->auditRequestId);
        if (! $audit || $audit->status === 'completed') {
            return;
        }

        $service->execute($audit);
    }
}
