<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\LeadResource;
use App\Models\AuditLead;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class AdminLeadController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('access-admin');

        $perPage = min(50, max(5, (int) $request->integer('per_page', 25)));

        $leads = AuditLead::query()
            ->with(['auditRequest:id,public_id,brand_name,category,normalized_host,overall_score,locale,created_at'])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->cursorPaginate($perPage);

        return LeadResource::collection($leads);
    }
}
