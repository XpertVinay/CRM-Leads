<?php

namespace App\Modules\Tenancy\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Analytics\Services\DashboardMetricsService;
use App\Modules\Campaigns\Models\Campaign;
use App\Modules\Growth\Services\GrowthEngagementService;
use App\Modules\Leads\Models\Lead;
use App\Modules\Tenancy\Context\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(
        Request $request,
        TenantContext $tenantContext,
        DashboardMetricsService $metricsService,
        GrowthEngagementService $growthService,
    ): View {
        $organization = $tenantContext->getTenant();
        $user = $request->user();
        $metrics = $metricsService->getMetrics($organization);
        $growth = $growthService->dashboardSnapshot($organization);

        return view('dashboard', [
            'organization' => $organization,
            'role' => $user->effectiveRoleIn($organization),
            'metrics' => $metrics,
            'growth' => $growth,
            'industries' => config('relxcrm.industries', []),
            'campaigns' => Campaign::query()->orderBy('name')->get(['id', 'name']),
            'members' => $organization->users()
                ->get(['users.id', 'users.name'])
                ->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)
                ->values(),
            'statuses' => Lead::PIPELINE_STATUSES,
        ]);
    }

    public function metricsJson(
        Request $request,
        TenantContext $tenantContext,
        DashboardMetricsService $metricsService,
    ): JsonResponse {
        $organization = $tenantContext->getTenant();
        $filters = $request->only([
            'date_from',
            'date_to',
            'campaign_id',
            'source',
            'assigned_user_id',
            'status',
        ]);

        return response()->json([
            'data' => $metricsService->getMetrics($organization, $filters),
        ]);
    }
}
