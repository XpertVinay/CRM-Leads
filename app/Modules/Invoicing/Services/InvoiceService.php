<?php

namespace App\Modules\Invoicing\Services;

use App\Models\Organization;
use App\Models\User;
use App\Modules\Compliance\Services\AuditService;
use App\Modules\FollowUps\Models\FollowUp;
use App\Modules\Invoicing\Models\Invoice;
use App\Modules\Notifications\Notifications\InvoiceNotification;
use App\Modules\Pipeline\Models\Account;
use App\Modules\Pipeline\Models\Activity;
use App\Modules\Pipeline\Models\Contact;
use App\Modules\Pipeline\Models\Deal;
use App\Modules\Subscriptions\Models\Subscription;
use App\Modules\Subscriptions\Services\BillingTaxService;
use App\Modules\Tenancy\Scopes\OrganizationScope;
use App\Modules\Tracking\Models\BackgroundJobRun;
use App\Modules\Tracking\Services\JobTrackingService;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class InvoiceService
{
    public function __construct(
        private readonly BillingTaxService $billingTaxService,
        private readonly AuditService $auditService,
        private readonly JobTrackingService $jobTrackingService,
    ) {}

    public function generateInvoiceNumber(): string
    {
        $year = now('UTC')->format('Y');
        $prefix = "INV-{$year}-";

        $lastNumber = Invoice::withoutGlobalScope(OrganizationScope::class)
            ->where('invoice_number', 'like', $prefix . '%')
            ->orderByDesc('id')
            ->value('invoice_number');

        $seq = 1;
        if (is_string($lastNumber) && preg_match('/(\d+)$/', $lastNumber, $matches)) {
            $seq = ((int) $matches[1]) + 1;
        }

        do {
            $candidate = $prefix . str_pad((string) $seq, 5, '0', STR_PAD_LEFT);
            $seq++;
        } while (Invoice::withoutGlobalScope(OrganizationScope::class)->where('invoice_number', $candidate)->exists());

        return $candidate;
    }

    public function generateForSubscription(
        Subscription $subscription,
        ?User $actor = null,
        string $status = 'paid',
        ?string $paymentReference = null,
        bool $notify = true,
    ): Invoice {
        $subscription->loadMissing(['organization', 'plan', 'coupon']);

        if ($paymentReference !== null && $paymentReference !== '') {
            $existingByRef = Invoice::withoutGlobalScope(OrganizationScope::class)
                ->where('subscription_id', $subscription->id)
                ->where('payment_reference', $paymentReference)
                ->first();
            if ($existingByRef instanceof Invoice) {
                return $existingByRef;
            }
        } elseif ($status === 'paid') {
            $existingSubInvoice = Invoice::withoutGlobalScope(OrganizationScope::class)
                ->where('subscription_id', $subscription->id)
                ->where('invoice_type', 'subscription')
                ->where('status', 'paid')
                ->latest('id')
                ->first();
            if ($existingSubInvoice instanceof Invoice) {
                return $existingSubInvoice;
            }
        }

        $billingSettings = $this->billingTaxService->settings();
        $organization = $subscription->organization;
        $plan = $subscription->plan;

        $basePaise = (int) $subscription->base_amount_paise;
        $discountPaise = (int) $subscription->discount_paise;
        $netSubtotal = max(0, $basePaise - $discountPaise);
        $taxRate = (float) ($subscription->tax_rate_percent ?: $billingSettings->effectiveTaxRate());
        $taxAmountPaise = (int) $subscription->tax_amount_paise;
        $totalPaise = (int) ($subscription->initial_charge_paise ?: ($netSubtotal + $taxAmountPaise));
        $taxLabel = (string) ($subscription->metadata['tax_label'] ?? $billingSettings->tax_label ?: 'GST');
        $gstNumber = $subscription->metadata['gst_number'] ?? ($billingSettings->gst_enabled ? $billingSettings->gst_number : null);

        $buyerEmail = $this->resolveOrgPrimaryEmail($organization);
        $issueDate = now('UTC')->toDateString();
        $dueDate = $status === 'paid' ? $issueDate : now('UTC')->addDays(7)->toDateString();

        $lineDescription = ($plan?->name ?? 'CRM Subscription') . ' Plan (' . ucfirst((string) ($plan?->billing_interval ?? 'month')) . ')';
        if ($subscription->is_mandate_only) {
            $lineDescription .= ' — ₹1 Mandate Authorization';
        }

        $invoice = DB::transaction(function () use (
            $organization,
            $subscription,
            $actor,
            $status,
            $paymentReference,
            $basePaise,
            $discountPaise,
            $taxLabel,
            $taxRate,
            $taxAmountPaise,
            $totalPaise,
            $gstNumber,
            $billingSettings,
            $buyerEmail,
            $issueDate,
            $dueDate,
            $lineDescription,
            $plan,
        ): Invoice {
            $inv = Invoice::withoutGlobalScope(OrganizationScope::class)->create([
                'organization_id' => (int) $subscription->organization_id,
                'subscription_id' => (int) $subscription->id,
                'created_by_user_id' => $actor?->id,
                'invoice_number' => $this->generateInvoiceNumber(),
                'invoice_type' => 'subscription',
                'status' => $status,
                'issue_date' => $issueDate,
                'due_date' => $dueDate,
                'paid_at' => $status === 'paid' ? now('UTC') : null,
                'currency' => $subscription->currency ?: 'INR',
                'subtotal_paise' => $basePaise,
                'discount_paise' => $discountPaise,
                'tax_label' => $taxLabel,
                'tax_rate_percent' => $taxRate,
                'tax_amount_paise' => $taxAmountPaise,
                'total_paise' => $totalPaise,
                'gst_number' => $gstNumber,
                'seller_name' => (string) ($billingSettings->legal_entity_name ?: $billingSettings->brand_name),
                'seller_email' => (string) $billingSettings->support_email,
                'buyer_name' => (string) ($organization?->name ?? 'Organization #' . $subscription->organization_id),
                'buyer_email' => $buyerEmail,
                'payment_reference' => $paymentReference ?: $subscription->razorpay_subscription_id,
                'line_items' => [
                    [
                        'description' => $lineDescription,
                        'quantity' => 1,
                        'unit_price_paise' => $basePaise,
                        'discount_paise' => $discountPaise,
                        'tax_paise' => $taxAmountPaise,
                        'total_paise' => $totalPaise,
                    ],
                ],
                'notes' => $subscription->coupon
                    ? "Coupon applied: {$subscription->coupon->code}."
                    : ($billingSettings->tax_note ?: null),
                'metadata' => [
                    'plan_code' => $plan?->code,
                    'plan_name' => $plan?->name,
                    'razorpay_subscription_id' => $subscription->razorpay_subscription_id,
                    'coupon_code' => $subscription->coupon?->code,
                ],
            ]);

            $this->auditService->record(
                action: 'invoice.generated',
                auditable: $inv,
                newValues: [
                    'invoice_number' => $inv->invoice_number,
                    'invoice_type' => $inv->invoice_type,
                    'status' => $inv->status,
                    'total_paise' => $inv->total_paise,
                ],
                organizationId: (int) $inv->organization_id,
                userId: $actor?->id,
            );

            return $inv;
        });

        if ($notify && in_array($invoice->status, ['issued', 'paid'], true)) {
            $eventType = $invoice->status === 'paid' ? 'invoice_paid' : 'invoice_issued';
            $this->sendNotification($invoice, $eventType);
        }

        return $invoice;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createClientInvoice(
        Organization $organization,
        array $data,
        User $actor,
        bool $notify = true,
    ): Invoice {
        $invoiceType = in_array($data['invoice_type'] ?? 'client', Invoice::TYPES, true)
            ? (string) $data['invoice_type']
            : 'client';
        $status = in_array($data['status'] ?? 'issued', ['draft', 'issued', 'paid'], true)
            ? (string) $data['status']
            : 'issued';

        $deal = ! empty($data['deal_id'])
            ? Deal::withoutGlobalScope(OrganizationScope::class)->where('organization_id', $organization->id)->find($data['deal_id'])
            : null;
        $account = ! empty($data['account_id'])
            ? Account::withoutGlobalScope(OrganizationScope::class)->where('organization_id', $organization->id)->find($data['account_id'])
            : $deal?->account;
        $contact = ! empty($data['contact_id'])
            ? Contact::withoutGlobalScope(OrganizationScope::class)->where('organization_id', $organization->id)->find($data['contact_id'])
            : $deal?->contact;

        $rawItems = is_array($data['line_items'] ?? null) ? $data['line_items'] : [];
        $lineItems = [];
        $subtotalPaise = 0;

        foreach ($rawItems as $item) {
            if (! is_array($item)) {
                continue;
            }
            $desc = trim((string) ($item['description'] ?? 'Service'));
            if ($desc === '') {
                continue;
            }
            $qty = max(1, (int) ($item['quantity'] ?? 1));
            $unitPaise = isset($item['unit_price_paise'])
                ? max(0, (int) $item['unit_price_paise'])
                : max(0, (int) round(((float) ($item['unit_price'] ?? 0)) * 100));
            $lineTotal = $qty * $unitPaise;
            $subtotalPaise += $lineTotal;
            $lineItems[] = [
                'description' => $desc,
                'quantity' => $qty,
                'unit_price_paise' => $unitPaise,
                'total_paise' => $lineTotal,
            ];
        }

        if ($lineItems === []) {
            $fallbackPaise = isset($data['subtotal_paise'])
                ? max(0, (int) $data['subtotal_paise'])
                : ($deal ? (int) round(((float) $deal->amount) * 100) : 0);
            $subtotalPaise = $fallbackPaise;
            $lineItems[] = [
                'description' => $deal ? "Deal: {$deal->title}" : (string) ($data['description'] ?? 'CRM Services'),
                'quantity' => 1,
                'unit_price_paise' => $fallbackPaise,
                'total_paise' => $fallbackPaise,
            ];
        }

        $discountPaise = isset($data['discount_paise'])
            ? max(0, min($subtotalPaise, (int) $data['discount_paise']))
            : max(0, min($subtotalPaise, (int) round(((float) ($data['discount'] ?? 0)) * 100)));

        $taxablePaise = max(0, $subtotalPaise - $discountPaise);
        $taxRate = max(0.0, min(100.0, (float) ($data['tax_rate_percent'] ?? 0)));
        $taxAmountPaise = $taxRate > 0 && $taxablePaise > 0
            ? (int) round(($taxablePaise * $taxRate) / 100)
            : 0;
        $totalPaise = $taxablePaise + $taxAmountPaise;

        $billingSettings = $this->billingTaxService->settings();
        $buyerName = trim((string) ($data['buyer_name'] ?? ''));
        if ($buyerName === '') {
            if ($invoiceType === 'subscription') {
                $buyerName = (string) $organization->name;
            } else {
                $buyerName = (string) ($account?->name ?? $contact?->fullName() ?? $deal?->title ?? $organization->name);
            }
        }

        $buyerEmail = trim((string) ($data['buyer_email'] ?? ''));
        if ($buyerEmail === '') {
            $buyerEmail = (string) ($contact?->email ?? $this->resolveOrgPrimaryEmail($organization) ?? '');
        }

        $sellerName = $invoiceType === 'subscription'
            ? (string) ($billingSettings->legal_entity_name ?: $billingSettings->brand_name)
            : (string) $organization->name;
        $sellerEmail = $invoiceType === 'subscription'
            ? (string) $billingSettings->support_email
            : (string) ($this->resolveOrgPrimaryEmail($organization) ?? $actor->email);

        $issueDate = ! empty($data['issue_date'])
            ? Carbon::parse((string) $data['issue_date'])->toDateString()
            : now('UTC')->toDateString();
        $dueDate = ! empty($data['due_date'])
            ? Carbon::parse((string) $data['due_date'])->toDateString()
            : now('UTC')->addDays(14)->toDateString();

        $currency = strtoupper((string) ($data['currency'] ?? $deal?->currency ?? $organization->currency ?? 'INR'));
        if (strlen($currency) !== 3) {
            $currency = 'INR';
        }

        $invoice = DB::transaction(function () use (
            $organization,
            $deal,
            $account,
            $contact,
            $actor,
            $invoiceType,
            $status,
            $issueDate,
            $dueDate,
            $currency,
            $subtotalPaise,
            $discountPaise,
            $data,
            $taxRate,
            $taxAmountPaise,
            $totalPaise,
            $billingSettings,
            $sellerName,
            $sellerEmail,
            $buyerName,
            $buyerEmail,
            $lineItems,
        ): Invoice {
            $inv = Invoice::withoutGlobalScope(OrganizationScope::class)->create([
                'organization_id' => (int) $organization->id,
                'deal_id' => $deal?->id,
                'account_id' => $account?->id,
                'contact_id' => $contact?->id,
                'created_by_user_id' => $actor->id,
                'invoice_number' => $this->generateInvoiceNumber(),
                'invoice_type' => $invoiceType,
                'status' => $status,
                'issue_date' => $issueDate,
                'due_date' => $dueDate,
                'paid_at' => $status === 'paid' ? now('UTC') : null,
                'currency' => $currency,
                'subtotal_paise' => $subtotalPaise,
                'discount_paise' => $discountPaise,
                'tax_label' => trim((string) ($data['tax_label'] ?? $billingSettings->tax_label ?: 'GST')),
                'tax_rate_percent' => $taxRate,
                'tax_amount_paise' => $taxAmountPaise,
                'total_paise' => $totalPaise,
                'gst_number' => $data['gst_number'] ?? ($billingSettings->gst_enabled ? $billingSettings->gst_number : null),
                'seller_name' => $sellerName,
                'seller_email' => $sellerEmail,
                'buyer_name' => $buyerName,
                'buyer_email' => $buyerEmail !== '' ? $buyerEmail : null,
                'payment_reference' => $data['payment_reference'] ?? null,
                'line_items' => $lineItems,
                'notes' => $data['notes'] ?? null,
            ]);

            if ($deal instanceof Deal) {
                Activity::create([
                    'organization_id' => (int) $organization->id,
                    'user_id' => $actor->id,
                    'activitable_type' => Deal::class,
                    'activitable_id' => (int) $deal->id,
                    'action' => 'invoice_created',
                    'description' => "Invoice {$inv->invoice_number} ({$inv->formattedTotal()}) created.",
                    'metadata' => ['invoice_id' => $inv->id, 'invoice_number' => $inv->invoice_number],
                ]);
            }

            $this->auditService->record(
                action: 'invoice.created',
                auditable: $inv,
                newValues: [
                    'invoice_number' => $inv->invoice_number,
                    'invoice_type' => $inv->invoice_type,
                    'status' => $inv->status,
                    'total_paise' => $inv->total_paise,
                ],
                organizationId: (int) $organization->id,
                userId: $actor->id,
            );

            return $inv;
        });

        if ($notify && in_array($invoice->status, ['issued', 'paid'], true)) {
            $eventType = $invoice->status === 'paid' ? 'invoice_paid' : 'invoice_issued';
            $this->sendNotification($invoice, $eventType);
        }

        return $invoice;
    }

    public function markPaid(Invoice $invoice, ?string $paymentReference = null, ?User $actor = null): Invoice
    {
        $oldStatus = $invoice->status;

        $invoice->update([
            'status' => 'paid',
            'paid_at' => $invoice->paid_at ?? now('UTC'),
            'payment_reference' => $paymentReference ?: $invoice->payment_reference,
        ]);

        $this->auditService->record(
            action: 'invoice.paid',
            auditable: $invoice,
            oldValues: ['status' => $oldStatus],
            newValues: ['status' => 'paid', 'payment_reference' => $invoice->payment_reference],
            organizationId: (int) $invoice->organization_id,
            userId: $actor?->id,
        );

        $this->sendNotification($invoice->fresh(), 'invoice_paid');

        return $invoice->fresh();
    }

    public function markVoid(Invoice $invoice, ?User $actor = null): Invoice
    {
        $oldStatus = $invoice->status;
        $invoice->update(['status' => 'void']);

        $this->auditService->record(
            action: 'invoice.voided',
            auditable: $invoice,
            oldValues: ['status' => $oldStatus],
            newValues: ['status' => 'void'],
            organizationId: (int) $invoice->organization_id,
            userId: $actor?->id,
        );

        return $invoice->fresh();
    }

    public function sendNotification(Invoice $invoice, ?string $eventType = null): int
    {
        $invoice->loadMissing('organization');
        $organization = $invoice->organization;
        if (! $organization instanceof Organization) {
            return 0;
        }

        $eventType ??= match ($invoice->status) {
            'paid' => 'invoice_paid',
            'overdue' => 'invoice_overdue',
            default => 'invoice_issued',
        };

        $recipients = $organization->users()
            ->wherePivot('role', 'org_admin')
            ->get();

        if ($recipients->isEmpty() && $invoice->createdBy instanceof User) {
            $recipients = collect([$invoice->createdBy]);
        }

        if ($recipients->isEmpty()) {
            return 0;
        }

        foreach ($recipients as $recipient) {
            $recipient->notify(new InvoiceNotification($invoice, $eventType));
        }

        Invoice::withoutGlobalScope(OrganizationScope::class)
            ->whereKey($invoice->id)
            ->update(['last_notified_at' => now('UTC')]);

        return $recipients->count();
    }

    /**
     * Mark overdue issued invoices and dispatch overdue notifications idempotently.
     *
     * @return array{processed: int, marked_overdue: int, alerts_sent: int}
     */
    public function detectOverdueInvoices(?int $organizationId = null, ?BackgroundJobRun $jobRun = null): array
    {
        $today = now('UTC')->toDateString();

        $query = Invoice::withoutGlobalScope(OrganizationScope::class)
            ->with('organization')
            ->whereIn('status', ['issued', 'overdue'])
            ->whereNotNull('due_date')
            ->whereDate('due_date', '<', $today)
            ->whereNull('overdue_alert_sent_at');

        if ($organizationId !== null) {
            $query->where('organization_id', $organizationId);
        }

        $processed = 0;
        $markedOverdue = 0;
        $alertsSent = 0;

        $query->chunkById(100, function (Collection $invoices) use (&$processed, &$markedOverdue, &$alertsSent, $jobRun): void {
            foreach ($invoices as $invoice) {
                $processed++;
                if ($invoice->status === 'issued') {
                    $invoice->update(['status' => 'overdue']);
                    $markedOverdue++;
                }

                $sent = $this->sendNotification($invoice->fresh(), 'invoice_overdue');
                if ($sent > 0) {
                    $alertsSent += $sent;
                    Invoice::withoutGlobalScope(OrganizationScope::class)
                        ->whereKey($invoice->id)
                        ->update(['overdue_alert_sent_at' => now('UTC')]);
                }
            }
        });

        return [
            'processed' => $processed,
            'marked_overdue' => $markedOverdue,
            'alerts_sent' => $alertsSent,
            'job_run_id' => $jobRun?->id,
        ];
    }

    /**
     * Build invoicing, follow-up alert, and background job tracking summary for Org Admin or Superadmin.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function buildReportSummary(?int $organizationId = null, array $filters = []): array
    {
        $query = Invoice::withoutGlobalScope(OrganizationScope::class);

        if ($organizationId !== null) {
            $query->where('organization_id', $organizationId);
        } elseif (! empty($filters['organization_id'])) {
            $query->where('organization_id', (int) $filters['organization_id']);
        }

        if (! empty($filters['invoice_type']) && in_array($filters['invoice_type'], Invoice::TYPES, true)) {
            $query->where('invoice_type', $filters['invoice_type']);
        }

        if (! empty($filters['status']) && in_array($filters['status'], Invoice::STATUSES, true)) {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['date_from'])) {
            $query->whereDate('issue_date', '>=', (string) $filters['date_from']);
        }

        if (! empty($filters['date_to'])) {
            $query->whereDate('issue_date', '<=', (string) $filters['date_to']);
        }

        $invoices = $query->get();

        $activeInvoices = $invoices->where('status', '!=', 'void');
        $paid = $invoices->where('status', 'paid');
        $outstanding = $invoices->whereIn('status', ['issued', 'overdue']);
        $overdue = $invoices->filter(fn (Invoice $inv) => $inv->isOverdue());

        $kpis = [
            'total_invoices' => $invoices->count(),
            'total_billed_paise' => (int) $activeInvoices->sum('total_paise'),
            'paid_paise' => (int) $paid->sum('total_paise'),
            'outstanding_paise' => (int) $outstanding->sum('total_paise'),
            'overdue_paise' => (int) $overdue->sum('total_paise'),
            'tax_collected_paise' => (int) $paid->sum('tax_amount_paise'),
            'paid_count' => $paid->count(),
            'issued_count' => $invoices->where('status', 'issued')->count(),
            'overdue_count' => $overdue->count(),
            'draft_count' => $invoices->where('status', 'draft')->count(),
            'void_count' => $invoices->where('status', 'void')->count(),
            'subscription_total_paise' => (int) $activeInvoices->where('invoice_type', 'subscription')->sum('total_paise'),
            'client_total_paise' => (int) $activeInvoices->where('invoice_type', 'client')->sum('total_paise'),
        ];

        $followUpBase = FollowUp::withoutGlobalScope(OrganizationScope::class);
        if ($organizationId !== null) {
            $followUpBase->where('organization_id', $organizationId);
        } elseif (! empty($filters['organization_id'])) {
            $followUpBase->where('organization_id', (int) $filters['organization_id']);
        }

        $followUpAlerts = [
            'pending_total' => (clone $followUpBase)->where('status', 'pending')->count(),
            'overdue_pending' => (clone $followUpBase)->where('status', 'pending')->where('due_at', '<', now('UTC'))->count(),
            'alerted_follow_ups' => (clone $followUpBase)->whereNotNull('last_alerted_at')->count(),
            'total_alerts_dispatched' => (int) (clone $followUpBase)->sum('alert_count'),
        ];

        $byOrganization = [];
        if ($organizationId === null) {
            $orgs = Organization::query()->orderBy('name')->get(['id', 'name', 'slug', 'status', 'currency']);
            $groupedInvoices = $invoices->groupBy('organization_id');
            $followUpStats = FollowUp::withoutGlobalScope(OrganizationScope::class)
                ->selectRaw('organization_id, COUNT(*) as total_follow_ups, SUM(alert_count) as total_alerts')
                ->groupBy('organization_id')
                ->get()
                ->keyBy('organization_id');

            foreach ($orgs as $org) {
                $orgInvs = $groupedInvoices->get($org->id, collect());
                $orgActive = $orgInvs->where('status', '!=', 'void');
                $orgPaid = $orgInvs->where('status', 'paid');
                $orgOverdue = $orgInvs->filter(fn (Invoice $inv) => $inv->isOverdue());
                $fuStat = $followUpStats->get($org->id);

                $byOrganization[] = [
                    'organization_id' => $org->id,
                    'organization_name' => $org->name,
                    'organization_slug' => $org->slug,
                    'organization_status' => $org->status,
                    'currency' => $org->currency ?: 'INR',
                    'invoices_count' => $orgInvs->count(),
                    'total_billed_paise' => (int) $orgActive->sum('total_paise'),
                    'paid_paise' => (int) $orgPaid->sum('total_paise'),
                    'overdue_count' => $orgOverdue->count(),
                    'tax_collected_paise' => (int) $orgPaid->sum('tax_amount_paise'),
                    'follow_ups_count' => (int) ($fuStat->total_follow_ups ?? 0),
                    'follow_up_alerts_sent' => (int) ($fuStat->total_alerts ?? 0),
                ];
            }
        }

        $monthlyBreakdown = $activeInvoices
            ->groupBy(fn (Invoice $inv) => $inv->issue_date ? $inv->issue_date->format('Y-m') : now('UTC')->format('Y-m'))
            ->sortKeysDesc()
            ->take(6)
            ->map(fn (Collection $group, string $month): array => [
                'month' => $month,
                'count' => $group->count(),
                'billed_paise' => (int) $group->sum('total_paise'),
                'paid_paise' => (int) $group->where('status', 'paid')->sum('total_paise'),
            ])
            ->values()
            ->all();

        return [
            'kpis' => $kpis,
            'follow_up_alerts' => $followUpAlerts,
            'monthly_breakdown' => $monthlyBreakdown,
            'by_organization' => $byOrganization,
            'job_tracking' => $this->jobTrackingService->metrics($organizationId),
        ];
    }

    private function resolveOrgPrimaryEmail(?Organization $organization): ?string
    {
        if (! $organization instanceof Organization) {
            return null;
        }

        if (! empty($organization->primary_contact_email)) {
            return (string) $organization->primary_contact_email;
        }

        $admin = $organization->users()->wherePivot('role', 'org_admin')->first();

        return $admin?->email ? (string) $admin->email : null;
    }
}
