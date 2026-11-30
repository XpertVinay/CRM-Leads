<?php

namespace App\Modules\Scheduler\Services;

use App\Modules\Leads\Models\Lead;
use App\Modules\Pipeline\Models\Deal;
use App\Modules\Scheduler\Models\SchedulerConfig;
use App\Modules\Tenancy\Scopes\OrganizationScope;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class TeamAvailabilityService
{
    public const AVAILABILITY_STATUSES = ['available', 'busy', 'ooo'];

    public const CLOSED_LEAD_STATUSES = ['won', 'lost', 'unqualified', 'converted'];

    /**
     * Return eligible, available organization members with active workload & capacity metadata.
     *
     * @param  array<int, string>|null  $eligibleRoles
     * @return Collection<int, array{user_id: int, role: string, active_count: int, max_capacity: ?int, last_assigned_at: ?string}>
     */
    public function getAvailableMembers(
        int $organizationId,
        string $entityType = 'lead',
        ?array $eligibleRoles = null,
    ): Collection {
        $roles = $eligibleRoles !== null && $eligibleRoles !== []
            ? array_values(array_diff($eligibleRoles, ['read_only']))
            : SchedulerConfig::DEFAULT_ELIGIBLE_ROLES;

        if ($roles === []) {
            return collect();
        }

        $members = DB::table('organization_user')
            ->where('organization_id', $organizationId)
            ->where('is_available_for_assignment', true)
            ->where('availability_status', 'available')
            ->whereIn('role', $roles)
            ->orderBy('user_id')
            ->get([
                'user_id',
                'role',
                'max_active_leads',
                'max_active_deals',
                'last_lead_assigned_at',
                'last_deal_assigned_at',
            ]);

        if ($members->isEmpty()) {
            return collect();
        }

        $memberIds = $members->pluck('user_id')->map(static fn ($id): int => (int) $id)->all();
        $activeCounts = $this->loadActiveCounts($organizationId, $entityType, $memberIds);

        return $members
            ->map(function (object $row) use ($entityType, $activeCounts): array {
                $userId = (int) $row->user_id;
                $activeCount = (int) ($activeCounts[$userId] ?? 0);
                $maxCapacity = $entityType === 'deal'
                    ? ($row->max_active_deals !== null ? (int) $row->max_active_deals : null)
                    : ($row->max_active_leads !== null ? (int) $row->max_active_leads : null);

                return [
                    'user_id' => $userId,
                    'role' => (string) $row->role,
                    'active_count' => $activeCount,
                    'max_capacity' => $maxCapacity,
                    'last_assigned_at' => $entityType === 'deal'
                        ? ($row->last_deal_assigned_at !== null ? (string) $row->last_deal_assigned_at : null)
                        : ($row->last_lead_assigned_at !== null ? (string) $row->last_lead_assigned_at : null),
                ];
            })
            ->filter(static fn (array $member): bool => $member['max_capacity'] === null || $member['active_count'] < $member['max_capacity'])
            ->values();
    }

    /**
     * Atomically select the next round-robin member ID from a pre-loaded candidate pool,
     * advancing the persisted cursor inside a row-locked transaction.
     */
    public function pickNextRoundRobinMemberId(
        int $organizationId,
        string $entityType = 'lead',
        ?array $eligibleRoles = null,
    ): ?int {
        $candidates = $this->getAvailableMembers($organizationId, $entityType, $eligibleRoles);

        if ($candidates->isEmpty()) {
            return null;
        }

        $candidateIds = $candidates->pluck('user_id')->all();

        return DB::transaction(function () use ($organizationId, $entityType, $candidateIds): ?int {
            $config = SchedulerConfig::withoutGlobalScopes()
                ->where('organization_id', $organizationId)
                ->lockForUpdate()
                ->first();

            if (! $config instanceof SchedulerConfig) {
                $config = SchedulerConfig::forOrganization($organizationId);
            }

            $cursorColumn = $entityType === 'deal' ? 'deal_rr_cursor_user_id' : 'lead_rr_cursor_user_id';
            $currentCursor = $config->{$cursorColumn};

            $nextUserId = $this->resolveNextAfterCursor($candidateIds, $currentCursor);

            if ($nextUserId === null) {
                return null;
            }

            $config->update([$cursorColumn => $nextUserId]);

            $timestampColumn = $entityType === 'deal' ? 'last_deal_assigned_at' : 'last_lead_assigned_at';
            DB::table('organization_user')
                ->where('organization_id', $organizationId)
                ->where('user_id', $nextUserId)
                ->update([$timestampColumn => now('UTC')]);

            return $nextUserId;
        });
    }

    /**
     * Given a sorted list of candidate user IDs and the previous cursor, return the next ID (wrapping around).
     *
     * @param  array<int, int>  $sortedCandidateIds
     */
    public function resolveNextAfterCursor(array $sortedCandidateIds, ?int $currentCursor): ?int
    {
        if ($sortedCandidateIds === []) {
            return null;
        }

        if ($currentCursor === null) {
            return $sortedCandidateIds[0];
        }

        foreach ($sortedCandidateIds as $id) {
            if ($id > $currentCursor) {
                return $id;
            }
        }

        return $sortedCandidateIds[0];
    }

    /**
     * Load active open Lead or Deal counts per user in a single GROUP BY query.
     *
     * @param  array<int, int>  $userIds
     * @return array<int, int>
     */
    public function loadActiveCounts(int $organizationId, string $entityType, array $userIds): array
    {
        if ($userIds === []) {
            return [];
        }

        if ($entityType === 'deal') {
            return Deal::withoutGlobalScope(OrganizationScope::class)
                ->where('organization_id', $organizationId)
                ->whereNull('closed_at')
                ->whereIn('assigned_user_id', $userIds)
                ->selectRaw('assigned_user_id, COUNT(*) as aggregate_count')
                ->groupBy('assigned_user_id')
                ->pluck('aggregate_count', 'assigned_user_id')
                ->map(static fn ($count): int => (int) $count)
                ->all();
        }

        return Lead::withoutGlobalScope(OrganizationScope::class)
            ->where('organization_id', $organizationId)
            ->whereNotIn('status', self::CLOSED_LEAD_STATUSES)
            ->whereIn('assigned_user_id', $userIds)
            ->selectRaw('assigned_user_id, COUNT(*) as aggregate_count')
            ->groupBy('assigned_user_id')
            ->pluck('aggregate_count', 'assigned_user_id')
            ->map(static fn ($count): int => (int) $count)
            ->all();
    }
}
