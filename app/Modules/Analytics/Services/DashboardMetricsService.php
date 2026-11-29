<?php

namespace App\Modules\Analytics\Services;

use App\Models\Organization;
use App\Models\User;
use App\Modules\Campaigns\Models\Campaign;
use App\Modules\Campaigns\Services\CampaignMetricsService;
use App\Modules\FollowUps\Models\FollowUp;
use App\Modules\Leads\Models\Lead;
use App\Modules\Pipeline\Models\Deal;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class DashboardMetricsService
{
    public function __construct(
        private readonly CampaignMetricsService $campaignMetrics,
    ) {}

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function getMetrics(Organization $organization, array $filters = []): array
    {
        $tz = $organization->timezone ?: 'UTC';
        $nowTz = now($tz);
        $todayStartUtc = $nowTz->copy()->startOfDay()->utc();
        $todayEndUtc = $nowTz->copy()->endOfDay()->utc();
        $monthStartUtc = $nowTz->copy()->startOfMonth()->utc();

        $baseLeads = $this->applyLeadFilters(Lead::query(), $filters);

        $kpiAgg = (clone $baseLeads)
            ->selectRaw(
                'COUNT(*) as total_leads, '
                . "SUM(CASE WHEN status = 'new' THEN 1 ELSE 0 END) as new_leads, "
                . 'SUM(CASE WHEN created_at >= ? AND created_at <= ? THEN 1 ELSE 0 END) as todays_leads, '
                . 'SUM(CASE WHEN created_at >= ? THEN 1 ELSE 0 END) as monthly_leads, '
                . 'SUM(CASE WHEN assigned_user_id IS NULL THEN 1 ELSE 0 END) as unassigned_leads, '
                . "SUM(CASE WHEN status IN ('qualified', 'proposal_sent', 'negotiation') THEN 1 ELSE 0 END) as qualified_leads, "
                . "SUM(CASE WHEN status IN ('won', 'converted') THEN 1 ELSE 0 END) as won_leads, "
                . "SUM(CASE WHEN status IN ('lost', 'unqualified') THEN 1 ELSE 0 END) as lost_leads",
                [$todayStartUtc->toDateTimeString(), $todayEndUtc->toDateTimeString(), $monthStartUtc->toDateTimeString()],
            )
            ->first();

        $totalLeads = (int) ($kpiAgg?->total_leads ?? 0);
        $newLeads = (int) ($kpiAgg?->new_leads ?? 0);
        $todaysLeads = (int) ($kpiAgg?->todays_leads ?? 0);
        $monthlyLeads = (int) ($kpiAgg?->monthly_leads ?? 0);
        $unassignedLeads = (int) ($kpiAgg?->unassigned_leads ?? 0);
        $qualifiedLeads = (int) ($kpiAgg?->qualified_leads ?? 0);
        $wonLeads = (int) ($kpiAgg?->won_leads ?? 0);
        $lostLeads = (int) ($kpiAgg?->lost_leads ?? 0);

        $dealAgg = Deal::query()
            ->join('pipeline_stages', 'deals.pipeline_stage_id', '=', 'pipeline_stages.id')
            ->selectRaw("
                SUM(CASE WHEN pipeline_stages.category = 'won' THEN 1 ELSE 0 END) as won_count,
                SUM(CASE WHEN pipeline_stages.category = 'lost' THEN 1 ELSE 0 END) as lost_count
            ")
            ->first();

        $wonDealsFromPipeline = (int) ($dealAgg?->won_count ?? 0);
        $lostDealsFromPipeline = (int) ($dealAgg?->lost_count ?? 0);

        $wonDeals = max($wonLeads, $wonDealsFromPipeline);
        $lostDeals = max($lostLeads, $lostDealsFromPipeline);
        $conversionRate = $totalLeads > 0 ? round(($wonDeals / $totalLeads) * 100, 2) : 0.0;

        $followUpsDue = FollowUp::query()
            ->where('status', 'pending')
            ->where('due_at', '<=', $todayEndUtc)
            ->count();

        // Leads over time (last 14 days or filtered range)
        $leadsOverTime = (clone $baseLeads)
            ->select(DB::raw('DATE(created_at) as day'), DB::raw('COUNT(*) as total'))
            ->groupBy('day')
            ->orderBy('day')
            ->limit(30)
            ->get()
            ->map(fn ($row) => ['label' => (string) $row->day, 'value' => (int) $row->total])
            ->values()
            ->all();

        $leadsBySource = (clone $baseLeads)
            ->select('source', DB::raw('COUNT(*) as total'))
            ->groupBy('source')
            ->orderByDesc('total')
            ->limit(8)
            ->get()
            ->map(fn ($row) => ['label' => (string) ($row->source ?: 'direct'), 'value' => (int) $row->total])
            ->values()
            ->all();

        $employeeRows = (clone $baseLeads)
            ->select('leads.assigned_user_id', DB::raw('COUNT(leads.id) as total'))
            ->groupBy('leads.assigned_user_id')
            ->orderByDesc('total')
            ->limit(8)
            ->get();

        $employeeIds = $employeeRows->pluck('assigned_user_id')->filter()->map(static fn ($id): int => (int) $id)->unique()->values()->all();
        $employeeNames = $employeeIds !== []
            ? User::query()->whereIn('id', $employeeIds)->get(['id', 'name'])->pluck('name', 'id')
            : collect();

        $leadsByEmployee = $employeeRows
            ->map(fn ($row): array => [
                'label' => $row->assigned_user_id !== null
                    ? (string) ($employeeNames->get((int) $row->assigned_user_id) ?? 'Unknown')
                    : 'Unassigned',
                'value' => (int) $row->total,
            ])
            ->values()
            ->all();

        $funnelStatuses = ['new', 'contacted', 'interested', 'qualified', 'proposal_sent', 'negotiation', 'won', 'lost'];
        $statusCounts = (clone $baseLeads)
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        $conversionFunnel = array_map(
            fn (string $st): array => [
                'label' => ucwords(str_replace('_', ' ', $st)),
                'status' => $st,
                'value' => (int) ($statusCounts[$st] ?? 0),
            ],
            $funnelStatuses,
        );

        $campaigns = Campaign::query()->orderByDesc('id')->limit(10)->get();
        $campaignPerformance = $this->campaignMetrics->attachSummaries($campaigns)
            ->map(fn (Campaign $c): array => [
                'id' => $c->id,
                'name' => $c->name,
                'platform' => $c->platform,
                'status' => $c->status,
                'metrics' => $c->getAttribute('metrics'),
            ])
            ->values()
            ->all();

        return [
            'kpis' => [
                'total_leads' => $totalLeads,
                'new_leads' => $newLeads,
                'todays_leads' => $todaysLeads,
                'monthly_leads' => $monthlyLeads,
                'unassigned_leads' => $unassignedLeads,
                'follow_ups_due' => $followUpsDue,
                'qualified_leads' => $qualifiedLeads,
                'won_deals' => $wonDeals,
                'lost_deals' => $lostDeals,
                'conversion_rate' => $conversionRate,
            ],
            'charts' => [
                'leads_over_time' => $leadsOverTime,
                'leads_by_source' => $leadsBySource,
                'leads_by_employee' => $leadsByEmployee,
                'conversion_funnel' => $conversionFunnel,
                'won_vs_lost' => [
                    ['label' => 'Won', 'value' => $wonDeals],
                    ['label' => 'Lost', 'value' => $lostDeals],
                ],
            ],
            'campaign_performance' => $campaignPerformance,
            'follow_ups' => [
                'overdue' => FollowUp::query()->with(['lead:id,lead_reference,first_name,last_name', 'assignedUser:id,name'])->overdue()->orderBy('due_at')->limit(5)->get(),
                'today' => FollowUp::query()->with(['lead:id,lead_reference,first_name,last_name', 'assignedUser:id,name'])->today($tz)->orderBy('due_at')->limit(5)->get(),
                'upcoming' => FollowUp::query()->with(['lead:id,lead_reference,first_name,last_name', 'assignedUser:id,name'])->upcoming($tz)->orderBy('due_at')->limit(5)->get(),
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function applyLeadFilters(Builder $query, array $filters): Builder
    {
        if (! empty($filters['date_from'])) {
            $query->whereDate('leads.created_at', '>=', Carbon::parse((string) $filters['date_from'])->toDateString());
        }
        if (! empty($filters['date_to'])) {
            $query->whereDate('leads.created_at', '<=', Carbon::parse((string) $filters['date_to'])->toDateString());
        }
        if (! empty($filters['campaign_id']) && ctype_digit((string) $filters['campaign_id'])) {
            $query->where('leads.campaign_id', (int) $filters['campaign_id']);
        }
        if (! empty($filters['source'])) {
            $query->where('leads.source', (string) $filters['source']);
        }
        if (! empty($filters['assigned_user_id']) && ctype_digit((string) $filters['assigned_user_id'])) {
            $query->where('leads.assigned_user_id', (int) $filters['assigned_user_id']);
        }
        if (! empty($filters['status']) && in_array((string) $filters['status'], Lead::STATUSES, true)) {
            $query->where('leads.status', (string) $filters['status']);
        }

        return $query;
    }
}
