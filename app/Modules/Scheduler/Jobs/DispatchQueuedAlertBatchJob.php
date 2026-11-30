<?php

namespace App\Modules\Scheduler\Jobs;

use App\Modules\Scheduler\Services\HighPerformanceAlertService;
use App\Modules\Tracking\Models\BackgroundJobRun;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\Middleware\RateLimited;
use Illuminate\Queue\SerializesModels;

class DispatchQueuedAlertBatchJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    /** @var array<int, int> */
    public array $backoff = [30, 60, 120];

    /**
     * @param  array<int, array<int, int>>  $leadIdsByUser
     * @param  array<int, array<int, int>>  $dealIdsByUser
     * @param  array<int, array<int, int>>  $closingDealIdsByUser
     */
    public function __construct(
        public readonly int $organizationId,
        public readonly array $leadIdsByUser = [],
        public readonly array $dealIdsByUser = [],
        public readonly array $closingDealIdsByUser = [],
        public readonly ?int $digestThreshold = null,
        public readonly ?int $jobRunId = null,
    ) {
        $this->onQueue((string) config('scheduler.queues.notifications_batch', 'notifications-batch'));
    }

    /**
     * @return array<int, object>
     */
    public function middleware(): array
    {
        return [
            new RateLimited('scheduler-alerts'),
        ];
    }

    public function handle(HighPerformanceAlertService $alertService): void
    {
        $sent = $alertService->dispatchBatchAlerts(
            organizationId: $this->organizationId,
            leadIdsByUser: $this->leadIdsByUser,
            dealIdsByUser: $this->dealIdsByUser,
            closingDealIdsByUser: $this->closingDealIdsByUser,
            digestThreshold: $this->digestThreshold,
        );

        if ($this->jobRunId !== null && $sent > 0) {
            BackgroundJobRun::query()
                ->whereKey($this->jobRunId)
                ->increment('alerts_sent', $sent);
        }
    }
}
