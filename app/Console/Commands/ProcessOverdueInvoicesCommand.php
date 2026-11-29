<?php

namespace App\Console\Commands;

use App\Modules\Invoicing\Jobs\ProcessOverdueInvoiceAlertsJob;
use App\Modules\Tracking\Services\JobTrackingService;
use Illuminate\Console\Command;

class ProcessOverdueInvoicesCommand extends Command
{
    protected $signature = 'crm:process-overdue-invoices
        {--org= : Organization ID to scan (all organizations if omitted)}
        {--sync : Run synchronously instead of dispatching to the background queue}';

    protected $description = 'Detect overdue invoices and dispatch background alert notifications';

    public function handle(JobTrackingService $jobTracking): int
    {
        $orgOption = $this->option('org');
        $orgId = $orgOption !== null && $orgOption !== '' ? (int) $orgOption : null;

        $run = $jobTracking->createQueuedRun(
            jobName: 'overdue_invoice_alerts',
            jobClass: ProcessOverdueInvoiceAlertsJob::class,
            organizationId: $orgId,
        );

        if ($this->option('sync')) {
            ProcessOverdueInvoiceAlertsJob::dispatchSync($orgId, null, $run->id);
            $fresh = $run->fresh();
            $this->info(sprintf(
                'Processed %d invoice(s), sent %d alert(s) [JobRun #%d].',
                (int) ($fresh?->records_processed ?? 0),
                (int) ($fresh?->alerts_sent ?? 0),
                $run->id,
            ));

            return self::SUCCESS;
        }

        ProcessOverdueInvoiceAlertsJob::dispatch($orgId, null, $run->id);
        $this->info("Queued overdue invoice alerts job [JobRun #{$run->id}].");

        return self::SUCCESS;
    }
}
