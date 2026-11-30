<?php

namespace App\Modules\Scheduler\Jobs;

use App\Modules\Scheduler\Models\SchedulerConfig;
use App\Modules\Scheduler\Services\RoundRobinAssignmentService;
use App\Modules\Tracking\Models\BackgroundJobRun;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Illuminate\Queue\SerializesModels;

class ProcessLeadAssignmentChunkJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    /** @var array<int, int> */
    public array $backoff = [10, 30, 60];

    /**
     * @param  array<int, int>  $leadIds
     */
    public function __construct(
        public readonly int $organizationId,
        public readonly array $leadIds,
        public readonly ?int $jobRunId = null,
    ) {
        $this->onQueue((string) config('scheduler.queues.scheduler', 'scheduler'));
    }

    /**
     * @return array<int, object>
     */
    public function middleware(): array
    {
        return [
            (new WithoutOverlapping('scheduler-org-leads-' . $this->organizationId))
                ->releaseAfter(15)
                ->expireAfter(120),
        ];
    }

    public function handle(RoundRobinAssignmentService $assignmentService): void
    {
        $config = SchedulerConfig::forOrganization($this->organizationId);
        if (! $config->is_enabled || ! $config->assign_leads) {
            return;
        }

        $result = $assignmentService->assignLeadChunk($config, $this->leadIds);

        if ($this->jobRunId !== null && $result['assigned'] > 0) {
            BackgroundJobRun::query()
                ->whereKey($this->jobRunId)
                ->increment('records_processed', $result['assigned']);
        }

        if ($result['by_user'] !== []) {
            DispatchQueuedAlertBatchJob::dispatch(
                organizationId: $this->organizationId,
                leadIdsByUser: $result['by_user'],
                digestThreshold: (int) $config->digest_threshold,
                jobRunId: $this->jobRunId,
            );
        }
    }
}
