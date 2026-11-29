<?php

namespace App\Modules\Growth\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Growth\Models\ProductFeedback;
use App\Modules\Growth\Services\GrowthEngagementService;
use App\Modules\Tenancy\Context\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class GrowthController extends Controller
{
    public function snapshot(TenantContext $tenantContext, GrowthEngagementService $growthService): JsonResponse
    {
        $organization = $tenantContext->getTenant();

        return response()->json([
            'data' => $growthService->dashboardSnapshot($organization),
        ]);
    }

    public function enrich(
        Request $request,
        TenantContext $tenantContext,
        GrowthEngagementService $growthService,
    ): JsonResponse {
        $organization = $tenantContext->getTenant();
        Gate::authorize('update', $organization);

        $industryKeys = array_keys(config('relxcrm.industries', []));
        $validated = $request->validate([
            'industry_vertical' => ['required', 'string', Rule::in($industryKeys !== [] ? $industryKeys : ['saas'])],
            'team_size_band' => ['required', 'string', Rule::in(['solo', '2-5', '6-15', '16+'])],
            'monthly_lead_goal' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'primary_channels' => ['required', 'array', 'min:1'],
            'primary_channels.*' => ['string', 'max:60'],
            'apply_industry_template' => ['sometimes', 'boolean'],
        ]);

        $result = $growthService->enrichOrganizationProfile($organization, $validated, $request->user());

        return response()->json([
            'message' => $result['bonus_awarded'] > 0
                ? sprintf(
                    'Business profile enriched! +%d bonus lead credits unlocked%s.',
                    $result['bonus_awarded'],
                    $result['fields_created'] > 0 ? " and {$result['fields_created']} industry custom fields added" : '',
                )
                : sprintf(
                    'Business profile updated%s.',
                    $result['fields_created'] > 0 ? " ({$result['fields_created']} industry custom fields added)" : '',
                ),
            'bonus_awarded' => $result['bonus_awarded'],
            'fields_created' => $result['fields_created'],
            'snapshot' => $growthService->dashboardSnapshot($result['organization']),
        ]);
    }

    public function feedback(
        Request $request,
        TenantContext $tenantContext,
        GrowthEngagementService $growthService,
    ): JsonResponse {
        $organization = $tenantContext->getTenant();

        $validated = $request->validate([
            'category' => ['required', 'string', Rule::in(ProductFeedback::CATEGORIES)],
            'requested_channel' => ['nullable', 'string', 'max:60'],
            'rating' => ['nullable', 'integer', 'min:1', 'max:5'],
            'message' => ['required', 'string', 'min:5', 'max:2000'],
        ]);

        $feedback = $growthService->storeFeedback($organization, $request->user(), $validated);

        return response()->json([
            'message' => 'Thank you! Your product feedback helps shape RELXCRM integrations and roadmap.',
            'feedback' => $feedback,
        ], 201);
    }
}
