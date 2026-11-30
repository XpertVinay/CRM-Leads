<?php

namespace App\Modules\Scheduler\Services;

use App\Modules\Leads\Models\Lead;
use App\Modules\Pipeline\Models\Deal;
use App\Modules\Scheduler\Models\SchedulerConfig;
use App\Modules\Tenancy\Scopes\OrganizationScope;
use Illuminate\Support\Facades\DB;

class RoundRobinAssignmentService
{
    public const ASSIGNABLE_LEAD_STATUSES = [
        'new',
        'contacted',
        'interested',
        'qualified',
    ];

    public function __construct(
        private readonly TeamAvailabilityService $availabilityService,
    ) {}

    /**
     * Assign a chunk of unassigned leads in atomic round-robin order.
     *
     * @param  array<int, int>  $leadIds
     * @return array{assigned: int, by_user: array<int, array<int, int>>}
     */
    public function assignLeadChunk(SchedulerConfig $config, array $leadIds): array
    {
        if ($leadIds === []) {
            return ['assigned' => 0, 'by_user' => []];
        }

        $organizationId = (int) $config->organization_id;
        $candidates = $this->availabilityService->getAvailableMembers(
            $organizationId,
            'lead',
            $config->resolvedEligibleRoles(),
        );

        if ($candidates->isEmpty()) {
            return ['assigned' => 0, 'by_user' => []];
        }

        return DB::transaction(function () use ($organizationId, $leadIds, $candidates): array {
            $lockedConfig = SchedulerConfig::withoutGlobalScopes()
                ->where('organization_id', $organizationId)
                ->lockForUpdate()
                ->first();

            $leads = Lead::withoutGlobalScope(OrganizationScope::class)
                ->where('organization_id', $organizationId)
                ->whereIn('id', $leadIds)
                ->whereNull('assigned_user_id')
                ->whereIn('status', self::ASSIGNABLE_LEAD_STATUSES)
                ->orderByRaw("CASE priority WHEN 'urgent' THEN 1 WHEN 'high' THEN 2 WHEN 'medium' THEN 3 ELSE 4 END")
                ->orderBy('id')
                ->lockForUpdate()
                ->get(['id', 'organization_id', 'assigned_user_id']);

            if ($leads->isEmpty()) {
                return ['assigned' => 0, 'by_user' => []];
            }

            $pool = $candidates->keyBy('user_id')->all();
            $cursor = $lockedConfig?->lead_rr_cursor_user_id;
            $now = now('UTC');

            $byUser = [];
            $leadAssignmentRows = [];
            $activityRows = [];
            $touchedUsers = [];

            foreach ($leads as $lead) {
                if ($pool === []) {
                    break;
                }

                $sortedIds = array_keys($pool);
                sort($sortedIds);

                $chosenId = $this->availabilityService->resolveNextAfterCursor($sortedIds, $cursor);
                if ($chosenId === null) {
                    break;
                }

                $cursor = $chosenId;
                $touchedUsers[$chosenId] = $now;
                $byUser[$chosenId][] = (int) $lead->id;

                $leadAssignmentRows[] = [
                    'organization_id' => $organizationId,
                    'lead_id' => (int) $lead->id,
                    'assigned_to_user_id' => $chosenId,
                    'assigned_by_user_id' => null,
                    'assigned_at' => $now,
                    'notes' => 'Auto-assigned via round-robin scheduler',
                ];

                $activityRows[] = [
                    'organization_id' => $organizationId,
                    'user_id' => $chosenId,
                    'activitable_type' => Lead::class,
                    'activitable_id' => (int) $lead->id,
                    'action' => 'assignment',
                    'description' => sprintf('Lead auto-assigned to user #%d via round-robin scheduler', $chosenId),
                    'metadata' => json_encode([
                        'from_user_id' => null,
                        'to_user_id' => $chosenId,
                        'source' => 'scheduler_round_robin',
                    ]),
                    'created_at' => $now,
                    'updated_at' => $now,
                ];

                $pool[$chosenId]['active_count']++;
                $maxCapacity = $pool[$chosenId]['max_capacity'];
                if ($maxCapacity !== null && $pool[$chosenId]['active_count'] >= $maxCapacity) {
                    unset($pool[$chosenId]);
                }
            }

            $assignedTotal = 0;
            foreach ($byUser as $userId => $idsForUser) {
                Lead::withoutGlobalScope(OrganizationScope::class)
                    ->where('organization_id', $organizationId)
                    ->whereIn('id', $idsForUser)
                    ->update([
                        'assigned_user_id' => $userId,
                        'updated_at' => $now,
                    ]);
                $assignedTotal += count($idsForUser);
            }

            if ($leadAssignmentRows !== []) {
                foreach (array_chunk($leadAssignmentRows, 500) as $chunk) {
                    DB::table('lead_assignments')->insert($chunk);
                }
            }

            if ($activityRows !== []) {
                foreach (array_chunk($activityRows, 500) as $chunk) {
                    DB::table('activities')->insert($chunk);
                }
            }

            if ($touchedUsers !== []) {
                DB::table('organization_user')
                    ->where('organization_id', $organizationId)
                    ->whereIn('user_id', array_keys($touchedUsers))
                    ->update(['last_lead_assigned_at' => $now]);
            }

            if ($lockedConfig instanceof SchedulerConfig) {
                $lockedConfig->update([
                    'lead_rr_cursor_user_id' => $cursor,
                    'last_run_at' => $now,
                ]);
            }

            return [
                'assigned' => $assignedTotal,
                'by_user' => $byUser,
            ];
        });
    }

    /**
     * Assign a chunk of unassigned open deals in atomic round-robin order for deal closing.
     *
     * @param  array<int, int>  $dealIds
     * @return array{assigned: int, by_user: array<int, array<int, int>>}
     */
    public function assignDealChunk(SchedulerConfig $config, array $dealIds): array
    {
        if ($dealIds === []) {
            return ['assigned' => 0, 'by_user' => []];
        }

        $organizationId = (int) $config->organization_id;
        $candidates = $this->availabilityService->getAvailableMembers(
            $organizationId,
            'deal',
            $config->resolvedEligibleRoles(),
        );

        if ($candidates->isEmpty()) {
            return ['assigned' => 0, 'by_user' => []];
        }

        return DB::transaction(function () use ($organizationId, $dealIds, $candidates): array {
            $lockedConfig = SchedulerConfig::withoutGlobalScopes()
                ->where('organization_id', $organizationId)
                ->lockForUpdate()
                ->first();

            $deals = Deal::withoutGlobalScope(OrganizationScope::class)
                ->where('organization_id', $organizationId)
                ->whereIn('id', $dealIds)
                ->whereNull('assigned_user_id')
                ->whereNull('closed_at')
                ->orderBy('expected_close_date')
                ->orderBy('id')
                ->lockForUpdate()
                ->get(['id', 'organization_id', 'assigned_user_id']);

            if ($deals->isEmpty()) {
                return ['assigned' => 0, 'by_user' => []];
            }

            $pool = $candidates->keyBy('user_id')->all();
            $cursor = $lockedConfig?->deal_rr_cursor_user_id;
            $now = now('UTC');

            $byUser = [];
            $activityRows = [];
            $touchedUsers = [];

            foreach ($deals as $deal) {
                if ($pool === []) {
                    break;
                }

                $sortedIds = array_keys($pool);
                sort($sortedIds);

                $chosenId = $this->availabilityService->resolveNextAfterCursor($sortedIds, $cursor);
                if ($chosenId === null) {
                    break;
                }

                $cursor = $chosenId;
                $touchedUsers[$chosenId] = $now;
                $byUser[$chosenId][] = (int) $deal->id;

                $activityRows[] = [
                    'organization_id' => $organizationId,
                    'user_id' => $chosenId,
                    'activitable_type' => Deal::class,
                    'activitable_id' => (int) $deal->id,
                    'action' => 'assignment',
                    'description' => sprintf('Deal auto-assigned to user #%d for closing via round-robin scheduler', $chosenId),
                    'metadata' => json_encode([
                        'from_user_id' => null,
                        'to_user_id' => $chosenId,
                        'source' => 'scheduler_round_robin',
                    ]),
                    'created_at' => $now,
                    'updated_at' => $now,
                ];

                $pool[$chosenId]['active_count']++;
                $maxCapacity = $pool[$chosenId]['max_capacity'];
                if ($maxCapacity !== null && $pool[$chosenId]['active_count'] >= $maxCapacity) {
                    unset($pool[$chosenId]);
                }
            }

            $assignedTotal = 0;
            foreach ($byUser as $userId => $idsForUser) {
                Deal::withoutGlobalScope(OrganizationScope::class)
                    ->where('organization_id', $organizationId)
                    ->whereIn('id', $idsForUser)
                    ->update([
                        'assigned_user_id' => $userId,
                        'last_assigned_at' => $now,
                        'updated_at' => $now,
                    ]);
                $assignedTotal += count($idsForUser);
            }

            if ($activityRows !== []) {
                foreach (array_chunk($activityRows, 500) as $chunk) {
                    DB::table('activities')->insert($chunk);
                }
            }

            if ($touchedUsers !== []) {
                DB::table('organization_user')
                    ->where('organization_id', $organizationId)
                    ->whereIn('user_id', array_keys($touchedUsers))
                    ->update(['last_deal_assigned_at' => $now]);
            }

            if ($lockedConfig instanceof SchedulerConfig) {
                $lockedConfig->update([
                    'deal_rr_cursor_user_id' => $cursor,
                    'last_run_at' => $now,
                ]);
            }

            return [
                'assigned' => $assignedTotal,
                'by_user' => $byUser,
            ];
        });
    }

    /**
     * Scan open deals approaching expected_close_date within the configured window and flag idempotently.
     *
     * @return array{scanned: int, by_user: array<int, array<int, int>>}
     */
    public function scanClosingReminders(SchedulerConfig $config): array
    {
        if (! $config->deal_closing_alert_enabled) {
            return ['scanned' => 0, 'by_user' => []];
        }

        $organizationId = (int) $config->organization_id;
        $windowEnd = now('UTC')->addHours(max(1, (int) $config->deal_closing_window_hours));

        $deals = Deal::withoutGlobalScope(OrganizationScope::class)
            ->where('organization_id', $organizationId)
            ->whereNotNull('assigned_user_id')
            ->whereNull('closed_at')
            ->whereNull('closing_alert_sent_at')
            ->whereNotNull('expected_close_date')
            ->where('expected_close_date', '<=', $windowEnd->toDateString())
            ->orderBy('expected_close_date')
            ->limit((int) $config->max_assignments_per_run)
            ->get(['id', 'assigned_user_id']);

        if ($deals->isEmpty()) {
            return ['scanned' => 0, 'by_user' => []];
        }

        $now = now('UTC');
        $dealIds = $deals->pluck('id')->all();

        Deal::withoutGlobalScope(OrganizationScope::class)
            ->where('organization_id', $organizationId)
            ->whereIn('id', $dealIds)
            ->update(['closing_alert_sent_at' => $now]);

        $byUser = [];
        foreach ($deals as $deal) {
            $byUser[(int) $deal->assigned_user_id][] = (int) $deal->id;
        }

        return [
            'scanned' => $deals->count(),
            'by_user' => $byUser,
        ];
    }
}
