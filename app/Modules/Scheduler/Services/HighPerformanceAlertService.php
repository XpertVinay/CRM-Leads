<?php

namespace App\Modules\Scheduler\Services;

use App\Models\User;
use App\Modules\Leads\Models\Lead;
use App\Modules\Notifications\Notifications\AssignmentBatchDigestNotification;
use App\Modules\Notifications\Notifications\DealClosingAssignedNotification;
use App\Modules\Notifications\Notifications\DealClosingReminderNotification;
use App\Modules\Notifications\Notifications\LeadAssignedNotification;
use App\Modules\Pipeline\Models\Deal;
use App\Modules\Tenancy\Scopes\OrganizationScope;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class HighPerformanceAlertService
{
    /**
     * Dispatch queued alerts using digest consolidation and bulk DB inserts to prevent server overwhelm.
     *
     * @param  array<int, array<int, int>>  $leadIdsByUser
     * @param  array<int, array<int, int>>  $dealIdsByUser
     * @param  array<int, array<int, int>>  $closingDealIdsByUser
     */
    public function dispatchBatchAlerts(
        int $organizationId,
        array $leadIdsByUser = [],
        array $dealIdsByUser = [],
        array $closingDealIdsByUser = [],
        ?int $digestThreshold = null,
    ): int {
        $threshold = $digestThreshold ?? (int) config('scheduler.default_digest_threshold', 3);
        $highQueue = (string) config('scheduler.queues.notifications_high', 'notifications-high');
        $batchQueue = (string) config('scheduler.queues.notifications_batch', 'notifications-batch');

        $userIds = array_values(array_unique(array_merge(
            array_keys($leadIdsByUser),
            array_keys($dealIdsByUser),
            array_keys($closingDealIdsByUser),
        )));

        if ($userIds === []) {
            return 0;
        }

        $users = User::query()->whereIn('id', $userIds)->get()->keyBy('id');
        $alertsDispatched = 0;
        $bulkDbRows = [];
        $now = now('UTC');

        foreach ($userIds as $userId) {
            /** @var ?User $user */
            $user = $users->get($userId);
            if (! $user instanceof User) {
                continue;
            }

            $leadIds = $leadIdsByUser[$userId] ?? [];
            $dealIds = $dealIdsByUser[$userId] ?? [];
            $closingDealIds = $closingDealIdsByUser[$userId] ?? [];

            $assignmentCount = count($leadIds) + count($dealIds);

            if ($assignmentCount > 0) {
                if ($assignmentCount <= $threshold) {
                    if ($leadIds !== []) {
                        $leads = Lead::withoutGlobalScope(OrganizationScope::class)
                            ->where('organization_id', $organizationId)
                            ->whereIn('id', $leadIds)
                            ->get();

                        foreach ($leads as $lead) {
                            $user->notify((new LeadAssignedNotification($lead))->onQueue($highQueue));
                            $alertsDispatched++;
                        }
                    }

                    if ($dealIds !== []) {
                        $deals = Deal::withoutGlobalScope(OrganizationScope::class)
                            ->where('organization_id', $organizationId)
                            ->whereIn('id', $dealIds)
                            ->get();

                        foreach ($deals as $deal) {
                            $user->notify((new DealClosingAssignedNotification($deal))->onQueue($highQueue));
                            $alertsDispatched++;
                        }
                    }
                } else {
                    $user->notify((new AssignmentBatchDigestNotification(
                        organizationId: $organizationId,
                        leadCount: count($leadIds),
                        dealCount: count($dealIds),
                        leadIds: array_slice($leadIds, 0, 10),
                        dealIds: array_slice($dealIds, 0, 10),
                    ))->onQueue($batchQueue));
                    $alertsDispatched++;

                    foreach ($leadIds as $leadId) {
                        $bulkDbRows[] = $this->buildDatabaseNotificationRow(
                            userId: $userId,
                            type: LeadAssignedNotification::class,
                            data: [
                                'category' => 'scheduler',
                                'title' => 'Lead Assigned',
                                'message' => sprintf('Lead #%d was assigned to you via round-robin scheduler.', $leadId),
                                'lead_id' => $leadId,
                                'organization_id' => $organizationId,
                                'url' => '/leads/' . $leadId,
                            ],
                            now: $now,
                        );
                    }

                    foreach ($dealIds as $dealId) {
                        $bulkDbRows[] = $this->buildDatabaseNotificationRow(
                            userId: $userId,
                            type: DealClosingAssignedNotification::class,
                            data: [
                                'category' => 'scheduler',
                                'title' => 'Deal Assigned for Closing',
                                'message' => sprintf('Deal #%d was assigned to you for closing.', $dealId),
                                'deal_id' => $dealId,
                                'organization_id' => $organizationId,
                                'url' => '/deals/' . $dealId,
                            ],
                            now: $now,
                        );
                    }
                }
            }

            if ($closingDealIds !== []) {
                $closingDeals = Deal::withoutGlobalScope(OrganizationScope::class)
                    ->where('organization_id', $organizationId)
                    ->whereIn('id', $closingDealIds)
                    ->get();

                foreach ($closingDeals as $deal) {
                    $user->notify((new DealClosingReminderNotification($deal))->onQueue($highQueue));
                    $alertsDispatched++;
                }
            }
        }

        if ($bulkDbRows !== []) {
            $chunkSize = max(50, (int) config('scheduler.bulk_insert_chunk_size', 500));
            foreach (array_chunk($bulkDbRows, $chunkSize) as $chunk) {
                DB::table('notifications')->insert($chunk);
            }
        }

        return $alertsDispatched;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function buildDatabaseNotificationRow(int $userId, string $type, array $data, $now): array
    {
        return [
            'id' => (string) Str::uuid(),
            'type' => $type,
            'notifiable_type' => User::class,
            'notifiable_id' => $userId,
            'data' => json_encode($data),
            'read_at' => null,
            'created_at' => $now,
            'updated_at' => $now,
        ];
    }
}
