<?php

namespace App\Console\Commands;

use App\Modules\Scheduler\Jobs\RunSchedulerCoordinatorJob;
use App\Modules\Tracking\Services\JobTrackingService;
use Illuminate\Console\Command;

class RunAssignmentSchedulerCommand extends Command
{
    protected $signature = 'crm:run-assignment-scheduler
        {--org= : Organization ID to process (all enabled organizations if omitted)}
        {--leads-only : Only process unassigned leads}
        {--deals-only : Only process unassigned deals and closing reminders}
        {--sync : Run synchronously instead of dispatching to the background queue}';

    protected $description = 'Dispatch round-robin lead & deal assignment and queued high-performance alerts';

    public function handle(JobTrackingService $jobTracking): int
    {
        $orgOption = $this->option('org');
        $orgId = $orgOption !== null && $orgOption !== '' ? (int) $orgOption : null;
        $leadsOnly = (bool) $this->option('leads-only');
        $dealsOnly = (bool) $this->option('deals-only');

        $run = $jobTracking->createQueuedRun(
            jobName: 'round_robin_scheduler',
            jobClass: RunSchedulerCoordinatorJob::class,
            organizationId: $orgId,
            queue: (string) config('scheduler.queues.scheduler', 'scheduler'),
        );

        if ($this->option('sync')) {
            RunSchedulerCoordinatorJob::dispatchSync(
                organizationId: $orgId,
                leadsOnly: $leadsOnly,
                dealsOnly: $dealsOnly,
                triggeredByUserId: null,
                jobRunId: $run->id,
                runInline: true,
            );

            $fresh = $run->fresh();
            $this->info(sprintf(
                'Processed %d record(s), dispatched %d alert(s) [JobRun #%d].',
                (int) ($fresh?->records_processed ?? 0),
                (int) ($fresh?->alerts_sent ?? 0),
                $run->id,
            ));

            return self::SUCCESS;
        }

        RunSchedulerCoordinatorJob::dispatch(
            organizationId: $orgId,
            leadsOnly: $leadsOnly,
            dealsOnly: $dealsOnly,
            triggeredByUserId: null,
            jobRunId: $run->id,
            runInline: false,
        );

        $this->info("Queued round-robin scheduler job [JobRun #{$run->id}].");

        return self::SUCCESS;
    }
}
