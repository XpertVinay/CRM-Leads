<?php

namespace App\Console\Commands;

use App\Modules\FollowUps\Jobs\ProcessFollowUpAlertsJob;
use App\Modules\Tracking\Services\JobTrackingService;
use Illuminate\Console\Command;

class ProcessFollowUpAlertsCommand extends Command
{
    protected $signature = 'crm:process-follow-up-alerts
        {--org= : Organization ID to scan (all organizations if omitted)}
        {--window=60 : Upcoming due window in minutes}
        {--sync : Run synchronously instead of dispatching to the background queue}';

    protected $description = 'Dispatch background job alerts for due-soon and overdue follow-ups';

    public function handle(JobTrackingService $jobTracking): int
    {
        $orgOption = $this->option('org');
        $orgId = $orgOption !== null && $orgOption !== '' ? (int) $orgOption : null;
        $window = max(1, (int) $this->option('window'));

        $run = $jobTracking->createQueuedRun(
            jobName: 'follow_up_alerts',
            jobClass: ProcessFollowUpAlertsJob::class,
            organizationId: $orgId,
        );

        if ($this->option('sync')) {
            ProcessFollowUpAlertsJob::dispatchSync($orgId, $window, null, $run->id);
            $fresh = $run->fresh();
            $this->info(sprintf(
                'Processed %d follow-up(s), sent %d alert(s) [JobRun #%d].',
                (int) ($fresh?->records_processed ?? 0),
                (int) ($fresh?->alerts_sent ?? 0),
                $run->id,
            ));

            return self::SUCCESS;
        }

        ProcessFollowUpAlertsJob::dispatch($orgId, $window, null, $run->id);
        $this->info("Queued follow-up alert job [JobRun #{$run->id}].");

        return self::SUCCESS;
    }
}
