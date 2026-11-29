<?php

namespace App\Modules\Analytics\Services;

use App\Modules\Pipeline\Models\Deal;
use App\Modules\Pipeline\Models\Pipeline;

class FunnelMetricsCalculator
{
    /**
     * @return array<string, mixed>
     */
    public function calculate(?int $pipelineId = null): array
    {
        $pipeline = $pipelineId
            ? Pipeline::with('stages')->find($pipelineId)
            : (Pipeline::with('stages')->where('is_default', true)->first() ?? Pipeline::with('stages')->first());

        $dealsQuery = Deal::query()
            ->leftJoin('pipeline_stages', 'deals.pipeline_stage_id', '=', 'pipeline_stages.id');
        if ($pipeline) {
            $dealsQuery->where('deals.pipeline_id', $pipeline->id);
        }

        $stageAggs = (clone $dealsQuery)
            ->groupBy('deals.pipeline_stage_id')
            ->selectRaw("
                deals.pipeline_stage_id,
                COUNT(*) as deal_count,
                COALESCE(SUM(deals.amount), 0) as total_amount,
                COALESCE(SUM(deals.amount * (COALESCE(pipeline_stages.win_probability, 0) / 100.0)), 0) as weighted_amount,
                MAX(COALESCE(pipeline_stages.category, 'open')) as stage_category
            ")
            ->get()
            ->keyBy('pipeline_stage_id');

        $totalPipelineValue = 0.0;
        $weightedPipelineValue = 0.0;
        $wonCount = 0;
        $lostCount = 0;
        $openCount = 0;
        $wonRevenue = 0.0;

        foreach ($stageAggs as $row) {
            $cnt = (int) $row->deal_count;
            $amt = (float) $row->total_amount;
            $cat = (string) $row->stage_category;

            if ($cat === 'won') {
                $wonCount += $cnt;
                $wonRevenue += $amt;
            } elseif ($cat === 'lost') {
                $lostCount += $cnt;
            } else {
                $openCount += $cnt;
                $totalPipelineValue += $amt;
                $weightedPipelineValue += (float) $row->weighted_amount;
            }
        }

        $cycleDaysSum = 0.0;
        if ($wonCount > 0) {
            $wonTimestamps = (clone $dealsQuery)
                ->where('pipeline_stages.category', 'won')
                ->whereNotNull('deals.closed_at')
                ->whereNotNull('deals.created_at')
                ->get(['deals.created_at', 'deals.closed_at']);

            foreach ($wonTimestamps as $row) {
                $cycleDaysSum += max(0.0, $row->created_at->diffInHours($row->closed_at) / 24.0);
            }
        }

        $closedCount = $wonCount + $lostCount;
        $winRate = $closedCount > 0 ? round(($wonCount / $closedCount) * 100, 2) : 0.0;
        $avgSalesCycleDays = $wonCount > 0 ? round($cycleDaysSum / $wonCount, 2) : 0.0;

        $stageFunnel = [];
        if ($pipeline) {
            foreach ($pipeline->stages as $stage) {
                $stageAgg = $stageAggs->get($stage->id);
                $stageFunnel[] = [
                    'stage_id' => $stage->id,
                    'stage_name' => $stage->name,
                    'category' => $stage->category,
                    'deal_count' => (int) ($stageAgg?->deal_count ?? 0),
                    'total_amount' => round((float) ($stageAgg?->total_amount ?? 0), 2),
                ];
            }
        }

        return [
            'total_pipeline_value' => round($totalPipelineValue, 2),
            'weighted_pipeline_value' => round($weightedPipelineValue, 2),
            'won_revenue' => round($wonRevenue, 2),
            'win_rate' => $winRate,
            'open_count' => $openCount,
            'won_count' => $wonCount,
            'lost_count' => $lostCount,
            'avg_sales_cycle_days' => $avgSalesCycleDays,
            'stage_funnel' => $stageFunnel,
        ];
    }
}
