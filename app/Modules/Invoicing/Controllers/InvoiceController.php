<?php

namespace App\Modules\Invoicing\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Invoicing\Jobs\GenerateSubscriptionInvoiceJob;
use App\Modules\Invoicing\Jobs\ProcessOverdueInvoiceAlertsJob;
use App\Modules\Invoicing\Models\Invoice;
use App\Modules\Invoicing\Services\InvoiceService;
use App\Modules\Pipeline\Models\Account;
use App\Modules\Pipeline\Models\Contact;
use App\Modules\Pipeline\Models\Deal;
use App\Modules\Subscriptions\Models\Subscription;
use App\Modules\Tenancy\Context\TenantContext;
use App\Modules\Tracking\Services\JobTrackingService;
use App\Support\Queries\PaginationHelper;
use App\Support\Queries\SqlSearchHelper;
use App\Support\Security\CsvSanitizer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class InvoiceController extends Controller
{
    public function index(
        TenantContext $tenantContext,
        InvoiceService $invoiceService,
        JobTrackingService $jobTracking,
    ): View {
        Gate::authorize('viewAny', Invoice::class);

        $organization = $tenantContext->getTenant();
        $summary = $invoiceService->buildReportSummary((int) $organization->id);

        return view('invoices.index', [
            'organization' => $organization,
            'summary' => $summary,
            'statuses' => Invoice::STATUSES,
            'types' => Invoice::TYPES,
            'deals' => Deal::query()->orderByDesc('id')->limit(100)->get(['id', 'title', 'amount', 'currency']),
            'accounts' => Account::query()->orderByDesc('id')->limit(100)->get(['id', 'name']),
            'contacts' => Contact::query()->orderByDesc('id')->limit(100)->get(['id', 'first_name', 'last_name', 'email']),
            'subscriptions' => Subscription::query()
                ->with('plan:id,name,code')
                ->where('organization_id', $organization->id)
                ->latest('id')
                ->limit(10)
                ->get(),
            'jobRuns' => $jobTracking->recentRuns((int) $organization->id, 15),
        ]);
    }

    public function list(Request $request, TenantContext $tenantContext, InvoiceService $invoiceService): JsonResponse
    {
        Gate::authorize('viewAny', Invoice::class);

        $organization = $tenantContext->getTenant();
        $query = Invoice::query()
            ->with(['deal:id,title', 'account:id,name', 'contact:id,first_name,last_name,email', 'subscription.plan:id,name,code'])
            ->orderByDesc('issue_date')
            ->orderByDesc('id');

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
            (int) $organization->id,
            $request->only(['invoice_type', 'status', 'date_from', 'date_to']),
        );

        $perPage = PaginationHelper::perPage($request, 25, 100);
        $paginator = $query->paginate($perPage);

        return response()->json([
            'data' => $paginator->items(),
            'meta' => PaginationHelper::meta($paginator),
            'summary' => $summary,
        ]);
    }

    public function store(Request $request, TenantContext $tenantContext, InvoiceService $invoiceService): JsonResponse
    {
        Gate::authorize('create', Invoice::class);

        $organization = $tenantContext->getTenant();
        $validated = $request->validate([
            'invoice_type' => ['nullable', 'string', Rule::in(Invoice::TYPES)],
            'status' => ['nullable', 'string', Rule::in(['draft', 'issued', 'paid'])],
            'deal_id' => ['nullable', 'integer'],
            'account_id' => ['nullable', 'integer'],
            'contact_id' => ['nullable', 'integer'],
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

        $invoice = $invoiceService->createClientInvoice($organization, $validated, $request->user());

        return response()->json([
            'message' => 'Invoice created successfully.',
            'data' => $invoice->load(['deal:id,title', 'account:id,name', 'contact:id,first_name,last_name']),
        ], 201);
    }

    public function show(Invoice $invoice): View
    {
        Gate::authorize('view', $invoice);

        $invoice->load(['organization', 'deal', 'account', 'contact', 'subscription.plan', 'createdBy']);

        return view('invoices.show', [
            'invoice' => $invoice,
            'isSuperadminView' => false,
        ]);
    }

    public function showJson(Invoice $invoice): JsonResponse
    {
        Gate::authorize('view', $invoice);

        return response()->json([
            'data' => $invoice->load(['organization', 'deal', 'account', 'contact', 'subscription.plan']),
        ]);
    }

    public function markPaid(Request $request, Invoice $invoice, InvoiceService $invoiceService): JsonResponse
    {
        Gate::authorize('update', $invoice);

        $validated = $request->validate([
            'payment_reference' => ['nullable', 'string', 'max:120'],
        ]);

        $updated = $invoiceService->markPaid(
            $invoice,
            $validated['payment_reference'] ?? null,
            $request->user(),
        );

        return response()->json([
            'message' => 'Invoice marked as paid.',
            'data' => $updated,
        ]);
    }

    public function markVoid(Request $request, Invoice $invoice, InvoiceService $invoiceService): JsonResponse
    {
        Gate::authorize('update', $invoice);

        $updated = $invoiceService->markVoid($invoice, $request->user());

        return response()->json([
            'message' => 'Invoice voided.',
            'data' => $updated,
        ]);
    }

    public function notify(Invoice $invoice, InvoiceService $invoiceService): JsonResponse
    {
        Gate::authorize('update', $invoice);

        $sent = $invoiceService->sendNotification($invoice);

        return response()->json([
            'message' => $sent > 0
                ? "Invoice notification dispatched to {$sent} recipient(s)."
                : 'No organization admin recipients found to notify.',
            'sent' => $sent,
        ]);
    }

    public function generateFromSubscription(
        Request $request,
        TenantContext $tenantContext,
        JobTrackingService $jobTracking,
    ): JsonResponse {
        Gate::authorize('create', Invoice::class);

        $organization = $tenantContext->getTenant();
        $validated = $request->validate([
            'subscription_id' => ['required', 'integer'],
            'status' => ['nullable', 'string', Rule::in(['issued', 'paid'])],
        ]);

        $subscription = Subscription::query()
            ->where('organization_id', $organization->id)
            ->findOrFail((int) $validated['subscription_id']);

        $status = (string) ($validated['status'] ?? ($subscription->isOperational() ? 'paid' : 'issued'));

        $run = $jobTracking->createQueuedRun(
            jobName: 'invoice_generation',
            jobClass: GenerateSubscriptionInvoiceJob::class,
            organizationId: (int) $organization->id,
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

    public function runOverdueAlerts(
        Request $request,
        TenantContext $tenantContext,
        JobTrackingService $jobTracking,
    ): JsonResponse {
        Gate::authorize('viewAny', Invoice::class);

        $organization = $tenantContext->getTenant();
        $run = $jobTracking->createQueuedRun(
            jobName: 'overdue_invoice_alerts',
            jobClass: ProcessOverdueInvoiceAlertsJob::class,
            organizationId: (int) $organization->id,
            triggeredByUserId: $request->user()?->id,
        );

        ProcessOverdueInvoiceAlertsJob::dispatch(
            organizationId: (int) $organization->id,
            triggeredByUserId: $request->user()?->id,
            jobRunId: $run->id,
        );

        return response()->json([
            'message' => 'Overdue invoice alerts background job queued.',
            'job_run' => $run->fresh(),
        ], 202);
    }

    public function exportCsv(Request $request, TenantContext $tenantContext): StreamedResponse
    {
        Gate::authorize('viewAny', Invoice::class);

        $organization = $tenantContext->getTenant();
        $invoices = Invoice::query()
            ->where('organization_id', $organization->id)
            ->orderByDesc('issue_date')
            ->orderByDesc('id')
            ->get();

        $filename = 'invoices-' . $organization->slug . '-' . now('UTC')->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($invoices): void {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, [
                'Invoice Number',
                'Type',
                'Status',
                'Buyer',
                'Buyer Email',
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
                    $inv->invoice_type,
                    $inv->status,
                    $inv->buyer_name,
                    $inv->buyer_email,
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
}
