<?php

namespace App\Modules\Compliance\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Compliance\Models\AuditLog;
use App\Modules\Compliance\Services\GdprComplianceService;
use App\Modules\Leads\Models\Lead;
use App\Modules\Pipeline\Models\Contact;
use App\Modules\Tenancy\Context\TenantContext;
use App\Support\Queries\PaginationHelper;
use App\Support\Queries\SqlSearchHelper;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class GdprController extends Controller
{
    public function exportContact(Contact $contact, GdprComplianceService $gdprService): JsonResponse
    {
        Gate::authorize('view', $contact);

        return response()->json([
            'data' => $gdprService->exportContact($contact),
        ]);
    }

    public function exportLead(Lead $lead, GdprComplianceService $gdprService): JsonResponse
    {
        Gate::authorize('view', $lead);

        return response()->json([
            'data' => $gdprService->exportLead($lead),
        ]);
    }

    public function anonymizeContact(Contact $contact, GdprComplianceService $gdprService): JsonResponse
    {
        Gate::authorize('delete', $contact);

        $anonymized = $gdprService->anonymizeContact($contact);

        return response()->json([
            'message' => 'Contact anonymized in compliance with GDPR.',
            'data' => $anonymized,
        ]);
    }

    public function auditLogs(): View
    {
        return view('compliance.audit-logs');
    }

    public function auditLogsJson(Request $request): JsonResponse
    {
        $query = AuditLog::with('user:id,name,email')
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        $action = trim((string) $request->query('action', ''));
        if ($action !== '') {
            SqlSearchHelper::applyCaseInsensitiveLike($query, ['action'], $action);
        }

        $userId = $request->query('user_id');
        if (is_string($userId) && ctype_digit($userId)) {
            $query->where('user_id', (int) $userId);
        }

        $auditableType = trim((string) $request->query('auditable_type', ''));
        if ($auditableType !== '') {
            SqlSearchHelper::applyCaseInsensitiveLike($query, ['auditable_type'], $auditableType);
        }

        PaginationHelper::applyDateRange($query, $request, 'created_at');

        $perPage = PaginationHelper::perPage($request, 25, 100);
        $paginator = $query->paginate($perPage);

        return response()->json([
            'data' => $paginator->items(),
            'meta' => PaginationHelper::meta($paginator),
        ]);
    }

    public function storeAuditLog(Request $request, TenantContext $tenantContext): JsonResponse
    {
        abort_unless($request->user()?->isSuperadmin(), 403);

        $validated = $request->validate([
            'action' => ['required', 'string', 'max:100'],
            'auditable_type' => ['nullable', 'string', 'max:100'],
            'auditable_id' => ['nullable', 'integer'],
        ]);

        $log = AuditLog::create([
            'organization_id' => (int) $tenantContext->getTenantId(),
            'user_id' => $request->user()?->id,
            'action' => $validated['action'],
            'auditable_type' => $validated['auditable_type'] ?? null,
            'auditable_id' => $validated['auditable_id'] ?? null,
            'ip_address' => $request->ip(),
        ]);

        return response()->json([
            'message' => 'Audit log created.',
            'data' => $log->load('user:id,name,email'),
        ], 201);
    }
}
