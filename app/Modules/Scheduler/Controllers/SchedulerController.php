<?php

namespace App\Modules\Scheduler\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Leads\Models\Lead;
use App\Modules\Pipeline\Models\Deal;
use App\Modules\Scheduler\Jobs\RunSchedulerCoordinatorJob;
use App\Modules\Scheduler\Models\SchedulerConfig;
use App\Modules\Scheduler\Services\RoundRobinAssignmentService;
use App\Modules\Scheduler\Services\TeamAvailabilityService;
use App\Modules\Tenancy\Context\TenantContext;
use App\Modules\Tenancy\Scopes\OrganizationScope;
use App\Modules\Tracking\Models\BackgroundJobRun;
use App\Modules\Tracking\Services\JobTrackingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SchedulerController extends Controller
{
    public function index(TenantContext $tenantContext, TeamAvailabilityService $availabilityService): View
    {
        $tenant = $tenantContext->getTenant();
        $orgId = (int) $tenant->id;
        $config = SchedulerConfig::forOrganization($orgId);

        $members = $this->buildMemberSummary($orgId, $availabilityService);

        $unassignedLeadsCount = Lead::withoutGlobalScope(OrganizationScope::class)
            ->where('organization_id', $orgId)
            ->whereNull('assigned_user_id')
            ->whereIn('status', RoundRobinAssignmentService::ASSIGNABLE_LEAD_STATUSES)
            ->count();

        $unassignedDealsCount = Deal::withoutGlobalScope(OrganizationScope::class)
            ->where('organization_id', $orgId)
            ->whereNull('assigned_user_id')
            ->whereNull('closed_at')
            ->count();

        $recentRuns = BackgroundJobRun::query()
            ->where('organization_id', $orgId)
            ->where('job_name', 'round_robin_scheduler')
            ->orderByDesc('id')
            ->limit(15)
            ->get();

        return view('scheduler.index', [
            'config' => $config,
            'members' => $members,
            'unassignedLeadsCount' => $unassignedLeadsCount,
            'unassignedDealsCount' => $unassignedDealsCount,
            'recentRuns' => $recentRuns,
            'availabilityStatuses' => TeamAvailabilityService::AVAILABILITY_STATUSES,
        ]);
    }

    public function updateConfig(Request $request, TenantContext $tenantContext): JsonResponse
    {
        $orgId = (int) $tenantContext->getTenant()->id;
        $config = SchedulerConfig::forOrganization($orgId);

        $validated = $request->validate([
            'is_enabled' => ['required', 'boolean'],
            'assign_leads' => ['required', 'boolean'],
            'assign_deals' => ['required', 'boolean'],
            'assign_closing_stage_deals' => ['sometimes', 'boolean'],
            'deal_closing_alert_enabled' => ['required', 'boolean'],
            'deal_closing_window_hours' => ['required', 'integer', 'min:1', 'max:720'],
            'eligible_roles' => ['sometimes', 'array', 'min:1'],
            'eligible_roles.*' => ['string', Rule::in(['org_admin', 'sales_manager', 'sales_rep'])],
            'batch_size' => ['required', 'integer', 'min:10', 'max:500'],
            'max_assignments_per_run' => ['required', 'integer', 'min:1', 'max:10000'],
            'digest_threshold' => ['required', 'integer', 'min:1', 'max:100'],
            'mail_rate_limit_per_minute' => ['required', 'integer', 'min:10', 'max:1000'],
        ]);

        $config->update($validated);

        return response()->json([
            'message' => 'Scheduler configuration updated.',
            'data' => $config->fresh(),
        ]);
    }

    public function updateMemberAvailability(Request $request, int $userId, TenantContext $tenantContext): JsonResponse
    {
        $orgId = (int) $tenantContext->getTenant()->id;

        $exists = DB::table('organization_user')
            ->where('organization_id', $orgId)
            ->where('user_id', $userId)
            ->exists();

        if (! $exists) {
            abort(404, 'Team member not found in this organization.');
        }

        $validated = $request->validate([
            'is_available_for_assignment' => ['required', 'boolean'],
            'availability_status' => ['required', 'string', Rule::in(TeamAvailabilityService::AVAILABILITY_STATUSES)],
            'max_active_leads' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'max_active_deals' => ['nullable', 'integer', 'min:1', 'max:100000'],
        ]);

        DB::table('organization_user')
            ->where('organization_id', $orgId)
            ->where('user_id', $userId)
            ->update([
                'is_available_for_assignment' => (bool) $validated['is_available_for_assignment'],
                'availability_status' => $validated['availability_status'],
                'max_active_leads' => $validated['max_active_leads'] ?? null,
                'max_active_deals' => $validated['max_active_deals'] ?? null,
                'updated_at' => now('UTC'),
            ]);

        return response()->json([
            'message' => 'Team member availability updated.',
        ]);
    }

    public function runNow(Request $request, TenantContext $tenantContext, JobTrackingService $jobTracking): JsonResponse
    {
        $orgId = (int) $tenantContext->getTenant()->id;

        $run = $jobTracking->createQueuedRun(
            jobName: 'round_robin_scheduler',
            jobClass: RunSchedulerCoordinatorJob::class,
            organizationId: $orgId,
            triggeredByUserId: (int) $request->user()->id,
            queue: (string) config('scheduler.queues.scheduler', 'scheduler'),
        );

        RunSchedulerCoordinatorJob::dispatch(
            organizationId: $orgId,
            leadsOnly: false,
            dealsOnly: false,
            triggeredByUserId: (int) $request->user()->id,
            jobRunId: $run->id,
            runInline: false,
        );

        return response()->json([
            'message' => 'Round-robin scheduler job queued.',
            'job_run_id' => $run->id,
            'data' => $run,
        ], 202);
    }

    public function jobRuns(TenantContext $tenantContext): JsonResponse
    {
        $orgId = (int) $tenantContext->getTenant()->id;

        $runs = BackgroundJobRun::query()
            ->where('organization_id', $orgId)
            ->where('job_name', 'round_robin_scheduler')
            ->orderByDesc('id')
            ->limit(25)
            ->get();

        return response()->json(['data' => $runs]);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function buildMemberSummary(int $orgId, TeamAvailabilityService $availabilityService): array
    {
        $rows = DB::table('organization_user')
            ->join('users', 'users.id', '=', 'organization_user.user_id')
            ->where('organization_user.organization_id', $orgId)
            ->orderBy('organization_user.user_id')
            ->get([
                'organization_user.user_id',
                'organization_user.role',
                'organization_user.is_available_for_assignment',
                'organization_user.availability_status',
                'organization_user.max_active_leads',
                'organization_user.max_active_deals',
                'organization_user.last_lead_assigned_at',
                'organization_user.last_deal_assigned_at',
                'users.name as encrypted_name',
            ]);

        $userIds = $rows->pluck('user_id')->map(static fn ($id): int => (int) $id)->all();
        $leadCounts = $availabilityService->loadActiveCounts($orgId, 'lead', $userIds);
        $dealCounts = $availabilityService->loadActiveCounts($orgId, 'deal', $userIds);

        $users = \App\Models\User::query()->whereIn('id', $userIds)->get()->keyBy('id');

        return $rows->map(function (object $row) use ($users, $leadCounts, $dealCounts): array {
            $uid = (int) $row->user_id;
            $user = $users->get($uid);

            return [
                'user_id' => $uid,
                'name' => $user?->name ?? ('User #' . $uid),
                'email' => $user?->email ?? '',
                'role' => (string) $row->role,
                'is_available_for_assignment' => (bool) $row->is_available_for_assignment,
                'availability_status' => (string) $row->availability_status,
                'max_active_leads' => $row->max_active_leads,
                'max_active_deals' => $row->max_active_deals,
                'active_leads' => $leadCounts[$uid] ?? 0,
                'active_deals' => $dealCounts[$uid] ?? 0,
                'last_lead_assigned_at' => $row->last_lead_assigned_at,
                'last_deal_assigned_at' => $row->last_deal_assigned_at,
            ];
        })->all();
    }
}
