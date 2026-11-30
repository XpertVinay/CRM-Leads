<?php

namespace App\Modules\Invoicing\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Organization;
use App\Modules\FollowUps\Jobs\ProcessFollowUpAlertsJob;
use App\Modules\Invoicing\Jobs\GenerateSubscriptionInvoiceJob;
use App\Modules\Invoicing\Jobs\ProcessOverdueInvoiceAlertsJob;
use App\Modules\Invoicing\Models\Invoice;
use App\Modules\Invoicing\Services\InvoiceService;
use App\Modules\Subscriptions\Models\Subscription;
use App\Modules\Tenancy\Scopes\OrganizationScope;
use App\Modules\Tracking\Services\JobTrackingService;
use App\Support\Queries\PaginationHelper;
use App\Support\Queries\SqlSearchHelper;
use App\Support\Security\CsvSanitizer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SuperadminInvoicingController extends Controller
{
    public function index(
        Request $request,
        InvoiceService $invoiceService,
        JobTrackingService $jobTracking,
    ): View {
        $organizations = Organization::query()->orderBy('name')->get(['id', 'name', 'slug', 'currency', 'status']);
        $selectedOrgId = $request->query('organization_id');
        $filters = $request->only(['organization_id', 'invoice_type', 'status', 'date_from', 'date_to']);
        $summary = $invoiceService->buildReportSummary(null, $filters);

        $subscriptions = Subscription::query()
            ->with(['organization:id,name,slug', 'plan:id,name,code'])
            ->latest('id')
            ->limit(50)
            ->get();

        return view('superadmin.invoices', [
            'organizations' => $organizations,
            'selectedOrgId' => $selectedOrgId,
            'summary' => $summary,
            'statuses' => Invoice::STATUSES,
            'types' => Invoice::TYPES,
            'subscriptions' => $subscriptions,
            'jobRuns' => $jobTracking->recentRuns(null, 25),
        ]);
    }

    public function list(Request $request, InvoiceService $invoiceService): JsonResponse
    {
        $query = Invoice::withoutGlobalScope(OrganizationScope::class)
            ->with(['organization:id,name,slug', 'subscription.plan:id,name,code'])
            ->orderByDesc('issue_date')
            ->orderByDesc('id');

        if ($request->filled('organization_id') && ctype_digit((string) $request->query('organization_id'))) {
            $query->where('organization_id', (int) $request->query('organization_id'));
        }

        $status = $request->query('status');
        if (is_string($status) && in_array($status, Invoice::STATUSES, true)) {
            $query->where('status', $status);
        }

        $type = $request->query('invoice_type');
        if (is_string($type) && in_array($type, Invoice::TYPES, true)) {
            $query->where('invoice_type', $type);
        }

        $search = trim((string) $request->query('search', ''));
        if ($search !== '') {
            SqlSearchHelper::applyCaseInsensitiveLike($query, ['invoice_number', 'buyer_name', 'payment_reference'], $search);
        }

        PaginationHelper::applyDateRange($query, $request, 'issue_date');

        $summary = $invoiceService->buildReportSummary(
            null,
            $request->only(['organization_id', 'invoice_type', 'status', 'date_from', 'date_to']),
        );

        $perPage = PaginationHelper::perPage($request, 25, 100);
        $paginator = $query->paginate($perPage);

        return response()->json([
            'data' => $paginator->items(),
            'meta' => PaginationHelper::meta($paginator),
            'summary' => $summary,
        ]);
    }

    public function store(Request $request, InvoiceService $invoiceService): JsonResponse
    {
        $validated = $request->validate([
            'organization_id' => ['required', 'integer', 'exists:organizations,id'],
            'invoice_type' => ['nullable', 'string', Rule::in(Invoice::TYPES)],
            'status' => ['nullable', 'string', Rule::in(['draft', 'issued', 'paid'])],
            'buyer_name' => ['nullable', 'string', 'max:191'],
            'buyer_email' => ['nullable', 'email', 'max:191'],
            'currency' => ['nullable', 'string', 'size:3'],
            'issue_date' => ['nullable', 'date'],
            'due_date' => ['nullable', 'date'],
            'tax_label' => ['nullable', 'string', 'max:32'],
            'tax_rate_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'discount' => ['nullable', 'numeric', 'min:0'],
            'discount_paise' => ['nullable', 'integer', 'min:0'],
            'subtotal_paise' => ['nullable', 'integer', 'min:0'],
            'description' => ['nullable', 'string', 'max:255'],
            'payment_reference' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'line_items' => ['nullable', 'array'],
            'line_items.*.description' => ['required_with:line_items', 'string', 'max:255'],
            'line_items.*.quantity' => ['nullable', 'integer', 'min:1'],
            'line_items.*.unit_price' => ['nullable', 'numeric', 'min:0'],
            'line_items.*.unit_price_paise' => ['nullable', 'integer', 'min:0'],
        ]);

        $organization = Organization::query()->findOrFail((int) $validated['organization_id']);
        $validated['invoice_type'] = $validated['invoice_type'] ?? 'subscription';

        $invoice = $invoiceService->createClientInvoice($organization, $validated, $request->user());

        return response()->json([
            'message' => 'Platform invoice created successfully.',
            'data' => $invoice->load('organization:id,name,slug'),
        ], 201);
    }

    public function show(int $invoice): View
    {
        $record = Invoice::withoutGlobalScope(OrganizationScope::class)
            ->with(['organization', 'deal', 'account', 'contact', 'subscription.plan', 'createdBy'])
            ->findOrFail($invoice);

        return view('invoices.show', [
            'invoice' => $record,
            'isSuperadminView' => true,
        ]);
    }

    public function markPaid(Request $request, int $invoice, InvoiceService $invoiceService): JsonResponse
    {
        $record = Invoice::withoutGlobalScope(OrganizationScope::class)->findOrFail($invoice);
        $validated = $request->validate([
            'payment_reference' => ['nullable', 'string', 'max:120'],
        ]);

        $updated = $invoiceService->markPaid($record, $validated['payment_reference'] ?? null, $request->user());

        return response()->json([
            'message' => 'Invoice marked as paid.',
            'data' => $updated,
        ]);
    }

    public function markVoid(Request $request, int $invoice, InvoiceService $invoiceService): JsonResponse
    {
        $record = Invoice::withoutGlobalScope(OrganizationScope::class)->findOrFail($invoice);
        $updated = $invoiceService->markVoid($record, $request->user());

        return response()->json([
            'message' => 'Invoice voided.',
            'data' => $updated,
        ]);
    }

    public function notify(int $invoice, InvoiceService $invoiceService): JsonResponse
    {
        $record = Invoice::withoutGlobalScope(OrganizationScope::class)->findOrFail($invoice);
        $sent = $invoiceService->sendNotification($record);

        return response()->json([
            'message' => $sent > 0
                ? "Invoice notification dispatched to {$sent} organization admin(s)."
                : 'No organization admin recipients found.',
            'sent' => $sent,
        ]);
    }

    public function generateFromSubscription(Request $request, JobTrackingService $jobTracking): JsonResponse
    {
        $validated = $request->validate([
            'subscription_id' => ['required', 'integer', 'exists:subscriptions,id'],
            'status' => ['nullable', 'string', Rule::in(['issued', 'paid'])],
        ]);

        $subscription = Subscription::query()->findOrFail((int) $validated['subscription_id']);
        $status = (string) ($validated['status'] ?? ($subscription->isOperational() ? 'paid' : 'issued'));

        $run = $jobTracking->createQueuedRun(
            jobName: 'invoice_generation',
            jobClass: GenerateSubscriptionInvoiceJob::class,
            organizationId: (int) $subscription->organization_id,
            triggeredByUserId: $request->user()?->id,
        );

        GenerateSubscriptionInvoiceJob::dispatch(
            subscriptionId: (int) $subscription->id,
            status: $status,
            paymentReference: $subscription->razorpay_subscription_id,
            triggeredByUserId: $request->user()?->id,
            jobRunId: $run->id,
        );

        return response()->json([
            'message' => 'Subscription invoice generation job queued.',
            'job_run' => $run->fresh(),
        ], 202);
    }

    public function runOverdueAlerts(Request $request, JobTrackingService $jobTracking): JsonResponse
    {
        $orgId = $request->filled('organization_id') && ctype_digit((string) $request->input('organization_id'))
            ? (int) $request->input('organization_id')
            : null;

        $run = $jobTracking->createQueuedRun(
            jobName: 'overdue_invoice_alerts',
            jobClass: ProcessOverdueInvoiceAlertsJob::class,
            organizationId: $orgId,
            triggeredByUserId: $request->user()?->id,
        );

        ProcessOverdueInvoiceAlertsJob::dispatch(
            organizationId: $orgId,
            triggeredByUserId: $request->user()?->id,
            jobRunId: $run->id,
        );

        return response()->json([
            'message' => 'Global overdue invoice alert job queued.',
            'job_run' => $run->fresh(),
        ], 202);
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $query = Invoice::withoutGlobalScope(OrganizationScope::class)
            ->with('organization:id,name,slug')
            ->orderByDesc('issue_date')
            ->orderByDesc('id');

        if ($request->filled('organization_id') && ctype_digit((string) $request->query('organization_id'))) {
            $query->where('organization_id', (int) $request->query('organization_id'));
        }

        $invoices = $query->get();
        $filename = 'platform-invoices-' . now('UTC')->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($invoices): void {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, [
                'Invoice Number',
                'Organization',
                'Type',
                'Status',
                'Buyer',
                'Issue Date',
                'Due Date',
                'Currency',
                'Subtotal',
                'Discount',
                'Tax',
                'Total',
                'Payment Reference',
            ]);

            foreach ($invoices as $inv) {
                fputcsv($handle, CsvSanitizer::sanitizeRow([
                    $inv->invoice_number,
                    $inv->organization?->name ?? ('Org #' . $inv->organization_id),
                    $inv->invoice_type,
                    $inv->status,
                    $inv->buyer_name,
                    $inv->issue_date?->toDateString(),
                    $inv->due_date?->toDateString(),
                    $inv->currency,
                    number_format($inv->subtotal_paise / 100, 2, '.', ''),
                    number_format($inv->discount_paise / 100, 2, '.', ''),
                    number_format($inv->tax_amount_paise / 100, 2, '.', ''),
                    number_format($inv->total_paise / 100, 2, '.', ''),
                    $inv->payment_reference,
                ]));
            }

            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function reportsIndex(
        Request $request,
        InvoiceService $invoiceService,
        JobTrackingService $jobTracking,
    ): View {
        $organizations = Organization::query()->orderBy('name')->get(['id', 'name', 'slug']);
        $filters = $request->only(['organization_id', 'date_from', 'date_to', 'invoice_type', 'status']);
        $summary = $invoiceService->buildReportSummary(null, $filters);

        return view('superadmin.reports', [
            'organizations' => $organizations,
            'summary' => $summary,
            'jobRuns' => $jobTracking->recentRuns(null, 30),
        ]);
    }

    public function reportsData(
        Request $request,
        InvoiceService $invoiceService,
        JobTrackingService $jobTracking,
    ): JsonResponse {
        $filters = $request->only(['organization_id', 'date_from', 'date_to', 'invoice_type', 'status']);
        $orgId = ! empty($filters['organization_id']) && ctype_digit((string) $filters['organization_id'])
            ? (int) $filters['organization_id']
            : null;

        return response()->json([
            'summary' => $invoiceService->buildReportSummary(null, $filters),
            'job_runs' => $jobTracking->recentRuns($orgId, 30),
        ]);
    }

    public function runFollowUpAlerts(Request $request, JobTrackingService $jobTracking): JsonResponse
    {
        $orgId = $request->filled('organization_id') && ctype_digit((string) $request->input('organization_id'))
            ? (int) $request->input('organization_id')
            : null;
        $windowMinutes = max(1, min(1440, (int) $request->input('window_minutes', 60)));

        $run = $jobTracking->createQueuedRun(
            jobName: 'follow_up_alerts',
            jobClass: ProcessFollowUpAlertsJob::class,
            organizationId: $orgId,
            triggeredByUserId: $request->user()?->id,
        );

        ProcessFollowUpAlertsJob::dispatch(
            organizationId: $orgId,
            dueWindowMinutes: $windowMinutes,
            triggeredByUserId: $request->user()?->id,
            jobRunId: $run->id,
        );

        return response()->json([
            'message' => 'Global follow-up alert background job queued.',
            'job_run' => $run->fresh(),
        ], 202);
    }

    public function reportsExportCsv(Request $request, InvoiceService $invoiceService): StreamedResponse
    {
        $summary = $invoiceService->buildReportSummary(
            null,
            $request->only(['organization_id', 'date_from', 'date_to']),
        );

        $filename = 'superadmin-org-billing-report-' . now('UTC')->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($summary): void {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, [
                'Organization',
                'Slug',
                'Status',
                'Currency',
                'Invoices Count',
                'Total Billed',
                'Paid Amount',
                'Tax Collected',
                'Overdue Invoices',
                'Follow-ups',
                'Follow-up Alerts Sent',
            ]);

            foreach ($summary['by_organization'] ?? [] as $row) {
                fputcsv($handle, CsvSanitizer::sanitizeRow([
                    $row['organization_name'],
                    $row['organization_slug'],
                    $row['organization_status'],
                    $row['currency'],
                    $row['invoices_count'],
                    number_format(($row['total_billed_paise'] ?? 0) / 100, 2, '.', ''),
                    number_format(($row['paid_paise'] ?? 0) / 100, 2, '.', ''),
                    number_format(($row['tax_collected_paise'] ?? 0) / 100, 2, '.', ''),
                    $row['overdue_count'],
                    $row['follow_ups_count'],
                    $row['follow_up_alerts_sent'],
                ]));
            }

            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
