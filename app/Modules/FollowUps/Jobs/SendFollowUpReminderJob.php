<?php

namespace App\Modules\FollowUps\Jobs;

use App\Modules\FollowUps\Models\FollowUp;
use App\Modules\FollowUps\Services\FollowUpAlertService;
use App\Modules\Tenancy\Scopes\OrganizationScope;
use App\Modules\Tracking\Models\BackgroundJobRun;
use App\Modules\Tracking\Services\JobTrackingService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Throwable;

class SendFollowUpReminderJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public function __construct(
        public readonly int $followUpId,
        public readonly string $alertKind = 'manual',
        public readonly ?int $triggeredByUserId = null,
        public readonly ?int $jobRunId = null,
    ) {}

    public function handle(FollowUpAlertService $alertService, JobTrackingService $jobTracking): void
    {
        $followUp = FollowUp::withoutGlobalScope(OrganizationScope::class)
            ->with(['lead', 'assignedUser', 'organization'])
            ->find($this->followUpId);

        $existingRun = $this->jobRunId !== null
            ? BackgroundJobRun::query()->find($this->jobRunId)
            : null;

        $run = $jobTracking->startRun(
            jobName: 'follow_up_single_alert',
            jobClass: self::class,
            organizationId: $followUp?->organization_id,
            triggeredByUserId: $this->triggeredByUserId,
            queue: $this->queue ?: 'default',
            existingRun: $existingRun,
        );

        try {
            if (! $followUp instanceof FollowUp) {
                $jobTracking->completeRun($run, 0, 0, 0, ['skipped' => 'follow_up_not_found']);

                return;
            }

            $sent = $alertService->sendReminderForFollowUp($followUp, $this->alertKind, $run);

            $jobTracking->completeRun(
                run: $run,
                recordsProcessed: 1,
                alertsSent: $sent,
                summary: [
                    'follow_up_id' => $followUp->id,
                    'alert_kind' => $this->alertKind,
                    'alerts_sent' => $sent,
                ],
            );
        } catch (Throwable $e) {
            $jobTracking->failRun($run, $e);
            throw $e;
        }
    }
}
