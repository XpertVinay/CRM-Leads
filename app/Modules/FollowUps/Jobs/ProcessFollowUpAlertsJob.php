<?php

namespace App\Modules\FollowUps\Jobs;

use App\Modules\FollowUps\Services\FollowUpAlertService;
use App\Modules\Tracking\Models\BackgroundJobRun;
use App\Modules\Tracking\Services\JobTrackingService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Throwable;

class ProcessFollowUpAlertsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public function __construct(
        public readonly ?int $organizationId = null,
        public readonly int $dueWindowMinutes = 60,
        public readonly ?int $triggeredByUserId = null,
        public readonly ?int $jobRunId = null,
    ) {}

    public function handle(FollowUpAlertService $alertService, JobTrackingService $jobTracking): void
    {
        $existingRun = $this->jobRunId !== null
            ? BackgroundJobRun::query()->find($this->jobRunId)
            : null;

        $run = $jobTracking->startRun(
            jobName: 'follow_up_alerts',
            jobClass: self::class,
            organizationId: $this->organizationId,
            triggeredByUserId: $this->triggeredByUserId,
            queue: $this->queue ?: 'default',
            existingRun: $existingRun,
        );

        try {
            $result = $alertService->processAlerts(
                organizationId: $this->organizationId,
                dueWindowMinutes: $this->dueWindowMinutes,
                jobRun: $run,
            );

            $jobTracking->completeRun(
                run: $run,
                recordsProcessed: $result['processed'],
                alertsSent: $result['alerts_sent'],
                summary: $result,
            );
        } catch (Throwable $e) {
            $jobTracking->failRun($run, $e);
            throw $e;
        }
    }
}
