<?php

namespace App\Modules\Invoicing\Jobs;

use App\Modules\Invoicing\Services\InvoiceService;
use App\Modules\Tracking\Models\BackgroundJobRun;
use App\Modules\Tracking\Services\JobTrackingService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Throwable;

class ProcessOverdueInvoiceAlertsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public function __construct(
        public readonly ?int $organizationId = null,
        public readonly ?int $triggeredByUserId = null,
        public readonly ?int $jobRunId = null,
    ) {}

    public function handle(InvoiceService $invoiceService, JobTrackingService $jobTracking): void
    {
        $existingRun = $this->jobRunId !== null
            ? BackgroundJobRun::query()->find($this->jobRunId)
            : null;

        $run = $jobTracking->startRun(
            jobName: 'overdue_invoice_alerts',
            jobClass: self::class,
            organizationId: $this->organizationId,
            triggeredByUserId: $this->triggeredByUserId,
            queue: $this->queue ?: 'default',
            existingRun: $existingRun,
        );

        try {
            $result = $invoiceService->detectOverdueInvoices($this->organizationId, $run);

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
