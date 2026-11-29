<?php

namespace App\Modules\Invoicing\Jobs;

use App\Models\User;
use App\Modules\Invoicing\Services\InvoiceService;
use App\Modules\Subscriptions\Models\Subscription;
use App\Modules\Tracking\Models\BackgroundJobRun;
use App\Modules\Tracking\Services\JobTrackingService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Throwable;

class GenerateSubscriptionInvoiceJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public function __construct(
        public readonly int $subscriptionId,
        public readonly string $status = 'paid',
        public readonly ?string $paymentReference = null,
        public readonly ?int $triggeredByUserId = null,
        public readonly ?int $jobRunId = null,
    ) {}

    public function handle(InvoiceService $invoiceService, JobTrackingService $jobTracking): void
    {
        $subscription = Subscription::query()
            ->with(['organization', 'plan', 'coupon'])
            ->find($this->subscriptionId);

        $existingRun = $this->jobRunId !== null
            ? BackgroundJobRun::query()->find($this->jobRunId)
            : null;

        $run = $jobTracking->startRun(
            jobName: 'invoice_generation',
            jobClass: self::class,
            organizationId: $subscription?->organization_id,
            triggeredByUserId: $this->triggeredByUserId,
            queue: $this->queue ?: 'default',
            existingRun: $existingRun,
        );

        try {
            if (! $subscription instanceof Subscription) {
                $jobTracking->completeRun($run, 0, 0, 0, ['skipped' => 'subscription_not_found']);

                return;
            }

            $actor = $this->triggeredByUserId !== null ? User::query()->find($this->triggeredByUserId) : null;
            $invoice = $invoiceService->generateForSubscription(
                subscription: $subscription,
                actor: $actor,
                status: $this->status,
                paymentReference: $this->paymentReference,
                notify: true,
            );

            $jobTracking->completeRun(
                run: $run,
                recordsProcessed: 1,
                alertsSent: $invoice->last_notified_at ? 1 : 0,
                invoicesGenerated: 1,
                summary: [
                    'invoice_id' => $invoice->id,
                    'invoice_number' => $invoice->invoice_number,
                    'subscription_id' => $subscription->id,
                ],
            );
        } catch (Throwable $e) {
            $jobTracking->failRun($run, $e);
            throw $e;
        }
    }
}
