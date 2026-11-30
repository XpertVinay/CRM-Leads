<?php

declare(strict_types=1);

namespace App\Modules\AiCopilot\Agents;

use App\Modules\AiCopilot\Contracts\AgentInterface;
use App\Modules\AiCopilot\DTOs\AgentResponse;
use App\Modules\AiCopilot\DTOs\CopilotContext;
use App\Modules\AiCopilot\Knowledge\CopilotTranslator;
use App\Modules\AiCopilot\Knowledge\CrmKnowledgeBase;
use App\Modules\AiCopilot\Services\GptClientService;
use App\Modules\Analytics\Services\ROASAggregator;
use Illuminate\Support\Facades\DB;

/**
 * CampaignAdvisorAgent
 *
 * Analyzes campaign performance and answers strategic questions
 * using real data from the CRM database via ROASAggregator.
 */
class CampaignAdvisorAgent implements AgentInterface
{
    public function __construct(
        private readonly GptClientService $gpt,
        private readonly ROASAggregator $roasAggregator,
    ) {}

    public function name(): string
    {
        return 'Campaign Advisor';
    }

    public function handledIntents(): array
    {
        return ['campaign_advice'];
    }

    public function handle(string $message, CopilotContext $context): AgentResponse
    {
        if (! $context->organization) {
            return AgentResponse::text(CopilotTranslator::get('select_org', $context), $this->name());
        }

        $orgId = $context->organization->id;
        $lower = mb_strtolower($message);

        // Fetch top campaigns
        $campaigns = DB::table('campaigns')
            ->where('organization_id', $orgId)
            ->select('id', 'name', 'platform', 'created_at')
            ->orderByDesc('created_at')
            ->limit(5)
            ->get();

        if ($campaigns->isEmpty()) {
            return AgentResponse::navigate(
                message: CopilotTranslator::get('campaigns_empty', $context),
                routeName: 'tracking-links.index',
                url: '/tracking-links',
                quickActions: CrmKnowledgeBase::quickActionsForRoute('campaigns.index', $context->normalizedLocale()),
                agentName: $this->name(),
            );
        }

        // Build ROAS data for each campaign
        $rows = [];
        foreach ($campaigns as $campaign) {
            $roasData = $this->getRoasForCampaign($orgId, $campaign->id);
            $rows[] = [
                $campaign->name,
                ucfirst(str_replace('_', ' ', $campaign->platform ?? 'N/A')),
                $roasData['leads'],
                $roasData['conversion_rate'] . '%',
                '₹' . number_format($roasData['revenue']),
            ];
        }

        $bestCampaign = $campaigns->first();

        return AgentResponse::dataTable(
            message: CopilotTranslator::get('campaigns_summary', $context, ['name' => $bestCampaign->name]),
            columns: ['Campaign', 'Channel', 'Leads', 'Conversion', 'Revenue'],
            rows: $rows,
            viewAction: ['label' => 'View Full Attribution Report →', 'url' => '/analytics/attribution'],
            agentName: $this->name(),
        );
    }

    private function getRoasForCampaign(int $orgId, int $campaignId): array
    {
        $leads = DB::table('leads')
            ->join('touchpoints', 'leads.id', '=', 'touchpoints.lead_id')
            ->join('tracking_links', 'touchpoints.tracking_link_id', '=', 'tracking_links.id')
            ->where('tracking_links.campaign_id', $campaignId)
            ->where('leads.organization_id', $orgId)
            ->count();

        $convertedDeals = DB::table('deals')
            ->join('touchpoints', 'deals.contact_id', '=', 'touchpoints.contact_id')
            ->join('tracking_links', 'touchpoints.tracking_link_id', '=', 'tracking_links.id')
            ->join('pipeline_stages', 'deals.pipeline_stage_id', '=', 'pipeline_stages.id')
            ->where('tracking_links.campaign_id', $campaignId)
            ->where('pipeline_stages.category', 'won')
            ->sum('deals.amount') ?? 0;

        $convRate = $leads > 0 ? round(($convertedDeals > 0 ? 1 : 0) / $leads * 100, 1) : 0;

        return [
            'leads'           => $leads,
            'revenue'         => (int) $convertedDeals,
            'conversion_rate' => $convRate,
        ];
    }
}
