<?php

namespace App\Modules\Notifications\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Tenancy\Context\TenantContext;
use App\Support\Queries\PaginationHelper;
use Illuminate\Contracts\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request, TenantContext $tenantContext): JsonResponse
    {
        $user = $request->user();
        $orgId = $this->resolveActiveOrgId($request, $tenantContext);

        $query = $user->notifications()->latest();
        $unreadQuery = $user->unreadNotifications();

        if ($orgId !== null && ! $user->isSuperadmin()) {
            $this->applyTenantFilter($query, $orgId);
            $this->applyTenantFilter($unreadQuery, $orgId);
        } elseif ($orgId !== null && $request->boolean('scope_org')) {
            $this->applyTenantFilter($query, $orgId);
            $this->applyTenantFilter($unreadQuery, $orgId);
        }

        $category = $request->query('category');
        if (is_string($category) && in_array($category, ['follow_up', 'invoice', 'scheduler'], true)) {
            $query->where('data->category', $category);
        }

        if ($request->boolean('unread_only')) {
            $query->whereNull('read_at');
        }

        $perPage = PaginationHelper::perPage($request, 25, 100);
        $paginator = $query->paginate($perPage);

        return response()->json([
            'data' => $paginator->items(),
            'meta' => PaginationHelper::meta($paginator),
            'unread_count' => $unreadQuery->count(),
        ]);
    }

    public function markAsRead(Request $request, string $id, TenantContext $tenantContext): JsonResponse
    {
        $user = $request->user();
        $orgId = $this->resolveActiveOrgId($request, $tenantContext);

        $query = $user->notifications()->where('id', $id);
        if ($orgId !== null && ! $user->isSuperadmin()) {
            $this->applyTenantFilter($query, $orgId);
        }

        $notification = $query->firstOrFail();
        $notification->markAsRead();

        return response()->json([
            'message' => 'Notification marked as read.',
            'data' => $notification,
        ]);
    }

    public function markAllRead(Request $request, TenantContext $tenantContext): JsonResponse
    {
        $user = $request->user();
        $orgId = $this->resolveActiveOrgId($request, $tenantContext);

        $query = $user->unreadNotifications();
        if ($orgId !== null && ! $user->isSuperadmin()) {
            $this->applyTenantFilter($query, $orgId);
        }

        $query->update(['read_at' => now()]);

        return response()->json(['message' => 'All notifications marked as read.']);
    }

    private function resolveActiveOrgId(Request $request, TenantContext $tenantContext): ?int
    {
        if ($tenantContext->hasTenant()) {
            return $tenantContext->getTenantId();
        }

        $headerOrgId = $request->header('X-Organization-ID');
        if ($headerOrgId !== null && ctype_digit((string) $headerOrgId)) {
            return (int) $headerOrgId;
        }

        if ($request->hasSession()) {
            $sessionOrgId = (int) $request->session()->get('active_organization_id', 0);
            if ($sessionOrgId > 0) {
                return $sessionOrgId;
            }
        }

        return null;
    }

    private function applyTenantFilter(Builder $query, int $orgId): void
    {
        $query->where(function (Builder $q) use ($orgId): void {
            $q->where('data->organization_id', $orgId)
                ->orWhereNull('data->organization_id');
        });
    }
}
