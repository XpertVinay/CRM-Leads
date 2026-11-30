<?php

namespace App\Modules\Scheduler\Jobs;

use App\Modules\Leads\Models\Lead;
use App\Modules\Pipeline\Models\Deal;
use App\Modules\Scheduler\Models\SchedulerConfig;
use App\Modules\Scheduler\Services\HighPerformanceAlertService;
use App\Modules\Scheduler\Services\RoundRobinAssignmentService;
use App\Modules\Tenancy\Scopes\OrganizationScope;
use App\Modules\Tracking\Models\BackgroundJobRun;
use App\Modules\Tracking\Services\JobTrackingService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Throwable;

class RunSchedulerCoordinatorJob implements ShouldBeUnique, ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $uniqueFor = 180;

    public function __construct(
        public readonly ?int $organizationId = null,
        public readonly bool $leadsOnly = false,
        public readonly bool $dealsOnly = false,
        public readonly ?int $triggeredByUserId = null,
        public readonly ?int $jobRunId = null,
        public readonly bool $runInline = false,
    ) {
        $this->onQueue((string) config('scheduler.queues.scheduler', 'scheduler'));
    }

    public function uniqueId(): string
    {
        return 'scheduler-coordinator-' . ($this->organizationId ?? 'all');
    }

    public function handle(
        RoundRobinAssignmentService $assignmentService,
        HighPerformanceAlertService $alertService,
        JobTrackingService $jobTracking,
    ): void {
        $existingRun = $this->jobRunId !== null
            ? BackgroundJobRun::query()->find($this->jobRunId)
            : null;

        $run = $jobTracking->startRun(
            jobName: 'round_robin_scheduler',
            jobClass: self::class,
            organizationId: $this->organizationId,
            triggeredByUserId: $this->triggeredByUserId,
            queue: $this->queue ?: (string) config('scheduler.queues.scheduler', 'scheduler'),
            existingRun: $existingRun,
        );

        try {
            $configsQuery = SchedulerConfig::withoutGlobalScopes()
                ->where('is_enabled', true);

            if ($this->organizationId !== null) {
                $configsQuery->where('organization_id', $this->organizationId);
            }

            $configs = $configsQuery->get();

            $orgsScanned = 0;
            $leadChunksDispatched = 0;
            $dealChunksDispatched = 0;
            $recordsProcessed = 0;
            $alertsSent = 0;

            foreach ($configs as $config) {
                $orgsScanned++;
                $orgId = (int) $config->organization_id;
                $batchSize = max(10, (int) $config->batch_size);
                $maxPerRun = max(1, (int) $config->max_assignments_per_run);

                if (! $this->dealsOnly && $config->assign_leads) {
                    $leadIds = Lead::withoutGlobalScope(OrganizationScope::class)
                        ->where('organization_id', $orgId)
                        ->whereNull('assigned_user_id')
                        ->whereIn('status', RoundRobinAssignmentService::ASSIGNABLE_LEAD_STATUSES)
                        ->orderByRaw("CASE priority WHEN 'urgent' THEN 1 WHEN 'high' THEN 2 WHEN 'medium' THEN 3 ELSE 4 END")
                        ->orderBy('id')
                        ->limit($maxPerRun)
                        ->pluck('id')
                        ->map(static fn ($id): int => (int) $id)
                        ->all();

                    foreach (array_chunk($leadIds, $batchSize) as $chunk) {
                        if ($this->runInline) {
                            $result = $assignmentService->assignLeadChunk($config, $chunk);
                            $recordsProcessed += $result['assigned'];
                            if ($result['by_user'] !== []) {
                                $alertsSent += $alertService->dispatchBatchAlerts(
                                    organizationId: $orgId,
                                    leadIdsByUser: $result['by_user'],
                                    digestThreshold: (int) $config->digest_threshold,
                                );
                            }
                        } else {
                            ProcessLeadAssignmentChunkJob::dispatch($orgId, $chunk, $run->id);
                        }
                        $leadChunksDispatched++;
                    }
                }

                if (! $this->leadsOnly && $config->assign_deals) {
                    $dealIds = Deal::withoutGlobalScope(OrganizationScope::class)
                        ->where('organization_id', $orgId)
                        ->whereNull('assigned_user_id')
                        ->whereNull('closed_at')
                        ->orderBy('expected_close_date')
                        ->orderBy('id')
                        ->limit($maxPerRun)
                        ->pluck('id')
                        ->map(static fn ($id): int => (int) $id)
                        ->all();

                    foreach (array_chunk($dealIds, $batchSize) as $chunk) {
                        if ($this->runInline) {
                            $result = $assignmentService->assignDealChunk($config, $chunk);
                            $recordsProcessed += $result['assigned'];
                            if ($result['by_user'] !== []) {
                                $alertsSent += $alertService->dispatchBatchAlerts(
                                    organizationId: $orgId,
                                    dealIdsByUser: $result['by_user'],
                                    digestThreshold: (int) $config->digest_threshold,
                                );
                            }
                        } else {
                            ProcessDealAssignmentChunkJob::dispatch($orgId, $chunk, $run->id);
                        }
                        $dealChunksDispatched++;
                    }
                }

                if (! $this->leadsOnly && $config->deal_closing_alert_enabled) {
                    $closing = $assignmentService->scanClosingReminders($config);
                    if ($closing['by_user'] !== []) {
                        if ($this->runInline) {
                            $alertsSent += $alertService->dispatchBatchAlerts(
                                organizationId: $orgId,
                                closingDealIdsByUser: $closing['by_user'],
                                digestThreshold: (int) $config->digest_threshold,
                            );
                        } else {
                            DispatchQueuedAlertBatchJob::dispatch(
                                organizationId: $orgId,
                                closingDealIdsByUser: $closing['by_user'],
                                digestThreshold: (int) $config->digest_threshold,
                                jobRunId: $run->id,
                            );
                        }
                    }
                }
            }

            $jobTracking->completeRun(
                run: $run,
                recordsProcessed: $recordsProcessed,
                alertsSent: $alertsSent,
                summary: [
                    'organizations_scanned' => $orgsScanned,
                    'lead_chunks_dispatched' => $leadChunksDispatched,
                    'deal_chunks_dispatched' => $dealChunksDispatched,
                    'run_inline' => $this->runInline,
                ],
            );
        } catch (Throwable $e) {
            $jobTracking->failRun($run, $e);
            throw $e;
        }
    }
}
