<?php

namespace App\Modules\Analytics\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Analytics\Services\DashboardMetricsService;
use App\Modules\Analytics\Services\ProductivityMetricsService;
use App\Modules\Campaigns\Models\Campaign;
use App\Modules\Campaigns\Services\CampaignMetricsService;
use App\Modules\FollowUps\Models\FollowUp;
use App\Modules\Invoicing\Models\Invoice;
use App\Modules\Invoicing\Services\InvoiceService;
use App\Modules\Subscriptions\Services\PlanQuotaService;
use App\Modules\Tenancy\Context\TenantContext;
use App\Modules\Tracking\Services\JobTrackingService;
use App\Support\Security\CsvSanitizer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(Request $request, TenantContext $tenantContext): View
    {
        Gate::authorize('reports.view');

        $tenant = $tenantContext->getTenant();
        $user = $request->user();

        return view('reports.index', [
            'campaigns' => Campaign::query()->orderBy('name')->get(['id', 'name']),
            'members' => $tenant->users()->get(['users.id', 'users.name'])->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)->values(),
            'canViewInvoicingReports' => $user->isSuperadmin() || $user->hasPermissionIn($tenant, 'invoices.view'),
            'isSuperadmin' => $user->isSuperadmin(),
        ]);
    }

    public function data(
        Request $request,
        TenantContext $tenantContext,
        DashboardMetricsService $dashboardMetrics,
        CampaignMetricsService $campaignMetrics,
        ProductivityMetricsService $productivity,
        InvoiceService $invoiceService,
        JobTrackingService $jobTracking,
    ): JsonResponse {
        Gate::authorize('reports.view');

        $tenant = $tenantContext->getTenant();
        $user = $request->user();
        $type = (string) $request->query('type', 'acquisition');
        $filters = $request->only(['date_from', 'date_to', 'campaign_id', 'source', 'assigned_user_id', 'status', 'invoice_type']);

        if ($type === 'invoicing') {
            abort_unless($user->isSuperadmin() || $user->hasPermissionIn($tenant, 'invoices.view'), 403);
        }

        $payload = match ($type) {
            'campaigns' => $campaignMetrics->attachSummaries(Campaign::query()->orderByDesc('id')->get())->map(fn (Campaign $c) => [
                'id' => $c->id,
                'name' => $c->name,
                'platform' => $c->platform,
                'status' => $c->status,
                'budget' => $c->budget,
                'metrics' => $c->getAttribute('metrics'),
            ])->values()->all(),
            'employees' => $productivity->perRepMetrics(),
            'follow_ups' => [
                'overdue' => FollowUp::query()->overdue()->count(),
                'today' => FollowUp::query()->today($tenant->timezone ?? 'UTC')->count(),
                'upcoming' => FollowUp::query()->upcoming($tenant->timezone ?? 'UTC')->count(),
                'completed' => FollowUp::query()->where('status', 'completed')->count(),
                'alerted' => FollowUp::query()->whereNotNull('last_alerted_at')->count(),
                'total_alerts_dispatched' => (int) FollowUp::query()->sum('alert_count'),
            ],
            'invoicing' => $invoiceService->buildReportSummary((int) $tenant->id, $filters),
            'job_tracking' => [
                'metrics' => $jobTracking->metrics((int) $tenant->id),
                'runs' => $jobTracking->recentRuns((int) $tenant->id, 25),
            ],
            default => $dashboardMetrics->getMetrics($tenant, $filters),
        };

        return response()->json([
            'type' => $type,
            'data' => $payload,
        ]);
    }

    public function exportCsv(
        Request $request,
        TenantContext $tenantContext,
        CampaignMetricsService $campaignMetrics,
        ProductivityMetricsService $productivity,
        PlanQuotaService $quotaService,
        JobTrackingService $jobTracking,
    ): StreamedResponse|JsonResponse {
        Gate::authorize('reports.view');

        $organization = $tenantContext->getTenant();
        $user = $request->user();

        if (! $quotaService->canExportCsv($organization)) {
            return response()->json([
                'message' => 'CSV exports are available on Starter and Gold plans. Upgrade to unlock bulk exports.',
                'upgrade_url' => route('subscription.index'),
            ], 402);
        }

        $requestedType = (string) $request->query('type', 'campaigns');
        $type = in_array($requestedType, ['campaigns', 'employees', 'invoices', 'job_runs'], true)
            ? $requestedType
            : 'campaigns';

        if ($type === 'invoices') {
            abort_unless($user->isSuperadmin() || $user->hasPermissionIn($organization, 'invoices.view'), 403);
        }

        $filename = 'crm-report-' . $type . '-' . now()->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($type, $campaignMetrics, $productivity, $organization, $jobTracking): void {
            $handle = fopen('php://output', 'w');

            if ($type === 'employees') {
                fputcsv($handle, ['Employee', 'Assigned Leads', 'Won Deals', 'Revenue', 'Activities']);
                foreach ($productivity->perRepMetrics() as $rep) {
                    fputcsv($handle, CsvSanitizer::sanitizeRow([
                        $rep['user_name'] ?? $rep['name'] ?? 'Unknown',
                        $rep['leads_count'] ?? 0,
                        $rep['won_deals_count'] ?? $rep['won_deals'] ?? 0,
                        $rep['won_revenue'] ?? 0,
                        $rep['activities_count'] ?? 0,
                    ]));
                }
            } elseif ($type === 'invoices') {
                fputcsv($handle, ['Invoice Number', 'Type', 'Status', 'Buyer', 'Issue Date', 'Due Date', 'Currency', 'Subtotal', 'Discount', 'Tax', 'Total']);
                $invoices = Invoice::query()
                    ->where('organization_id', $organization->id)
                    ->orderByDesc('issue_date')
                    ->orderByDesc('id')
                    ->get();
                foreach ($invoices as $inv) {
                    fputcsv($handle, CsvSanitizer::sanitizeRow([
                        $inv->invoice_number,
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
                    ]));
                }
            } elseif ($type === 'job_runs') {
                fputcsv($handle, ['Run ID', 'Job Name', 'Status', 'Records Processed', 'Alerts Sent', 'Invoices Generated', 'Duration (ms)', 'Finished At']);
                foreach ($jobTracking->recentRuns((int) $organization->id, 100) as $run) {
                    fputcsv($handle, CsvSanitizer::sanitizeRow([
                        $run->id,
                        $run->job_name,
                        $run->status,
                        $run->records_processed,
                        $run->alerts_sent,
                        $run->invoices_generated,
                        $run->duration_ms ?? 0,
                        $run->finished_at?->toDateTimeString() ?? '',
                    ]));
                }
            } else {
                fputcsv($handle, ['Campaign', 'Platform', 'Status', 'Clicks', 'Unique Visitors', 'Leads', 'Qualified', 'Won Deals', 'Conversion %', 'Revenue']);
                $campaigns = $campaignMetrics->attachSummaries(Campaign::query()->orderByDesc('id')->get());
                foreach ($campaigns as $c) {
                    $m = $c->getAttribute('metrics');
                    fputcsv($handle, CsvSanitizer::sanitizeRow([
                        $c->name,
                        $c->platform,
                        $c->status,
                        $m['clicks'] ?? 0,
                        $m['unique_visitors'] ?? 0,
                        $m['leads'] ?? 0,
                        $m['qualified_leads'] ?? 0,
                        $m['won_deals'] ?? 0,
                        $m['conversion_rate'] ?? 0,
                        $m['revenue'] ?? 0,
                    ]));
                }
            }

            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
