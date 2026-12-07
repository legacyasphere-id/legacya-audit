<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Audit\CreateAuditAction;
use App\Actions\Audit\UnlockAuditAction;
use App\Exceptions\UnsafeAuditUrlException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreAuditRequest;
use App\Http\Requests\Api\V1\UnlockAuditRequest;
use App\Http\Resources\Api\V1\AuditResource;
use App\Models\AuditRequest;
use App\Support\UnlockCookieSigner;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AuditController extends Controller
{
    public function store(StoreAuditRequest $request, CreateAuditAction $action): JsonResponse
    {
        try {
            $result = $action->execute($request->validated(), (string) $request->ip());
        } catch (UnsafeAuditUrlException $e) {
            return response()->json([
                'message' => $e->getMessage(),
                'error_code' => $e->errorCode,
                'errors' => [
                    'website_url' => [$e->getMessage()],
                ],
            ], 422);
        }

        $audit = $result['audit'];
        $statusCode = $result['cached'] ? 200 : 202;

        return (new AuditResource($audit, false))
            ->additional(['meta' => ['cached' => $result['cached']]])
            ->response()
            ->setStatusCode($statusCode);
    }

    public function show(Request $request, string $publicId, UnlockAuditAction $unlockAction): AuditResource
    {
        $audit = AuditRequest::query()->where('public_id', $publicId)->firstOrFail();
        $token = UnlockCookieSigner::extractTokenForAudit($request, $audit->public_id);
        $unlocked = $unlockAction->hasValidUnlockAccess($audit, $token);

        return new AuditResource($audit, $unlocked);
    }

    public function unlock(UnlockAuditRequest $request, string $publicId, UnlockAuditAction $unlockAction): JsonResponse
    {
        $audit = AuditRequest::query()->where('public_id', $publicId)->firstOrFail();

        if ($audit->status !== 'completed') {
            return response()->json([
                'message' => 'Audit is not completed yet.',
            ], 409);
        }

        $result = $unlockAction->execute($audit, $request->validated());
        $freshAudit = $audit->fresh() ?? $audit;
        $cookie = UnlockCookieSigner::makeCookie($freshAudit->public_id, $result['raw_token']);

        return (new AuditResource($freshAudit, true))
            ->additional([
                'meta' => [
                    'unlock_token' => $result['raw_token'],
                    'whatsapp_e164' => $result['lead']->whatsapp_e164,
                ],
            ])
            ->response()
            ->withCookie($cookie);
    }

    public function pdf(Request $request, string $publicId, UnlockAuditAction $unlockAction): Response
    {
        $audit = AuditRequest::query()->where('public_id', $publicId)->firstOrFail();

        if ($audit->status !== 'completed') {
            return response()->json(['message' => 'Audit report is not ready yet.'], 409);
        }

        $token = UnlockCookieSigner::extractTokenForAudit($request, $audit->public_id);
        if (! $unlockAction->hasValidUnlockAccess($audit, $token)) {
            return response()->json(['message' => 'Unlock the full report first to download the PDF.'], 403);
        }

        $pdf = Pdf::loadView('pdf.audit-report', [
            'audit' => $audit,
            'report' => $audit->full_report_json ?? [],
            'studio' => config('audit.studio'),
        ])->setPaper('a4', 'portrait');

        $safeHost = preg_replace('/[^a-z0-9.-]/i', '-', $audit->normalized_host) ?: 'report';

        return $pdf->download("legacya-audit-{$safeHost}.pdf");
    }
}
