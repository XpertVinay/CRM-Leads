<?php

declare(strict_types=1);

namespace App\Modules\AiCopilot\Agents;

use App\Modules\AiCopilot\Contracts\AgentInterface;
use App\Modules\AiCopilot\DTOs\AgentResponse;
use App\Modules\AiCopilot\DTOs\CopilotContext;
use App\Modules\AiCopilot\Knowledge\CopilotTranslator;
use App\Modules\AiCopilot\Knowledge\CrmKnowledgeBase;
use App\Modules\AiCopilot\Services\GptClientService;
use Illuminate\Support\Facades\DB;

/**
 * SalesConsultantAgent
 *
 * Provides deal coaching: identifies stale deals, recommends next steps,
 * and advises on stage progression using real pipeline data.
 */
class SalesConsultantAgent implements AgentInterface
{
    public function __construct(
        private readonly GptClientService $gpt,
    ) {}

    public function name(): string
    {
        return 'Sales Consultant';
    }

    public function handledIntents(): array
    {
        return ['sales_advice'];
    }

    public function handle(string $message, CopilotContext $context): AgentResponse
    {
        if (! $context->hasPermission('deals.view')) {
            return AgentResponse::forbidden(CopilotTranslator::get('perm_deals_view', $context));
        }

        if (! $context->organization) {
            return AgentResponse::text(CopilotTranslator::get('select_org', $context), $this->name());
        }

        $orgId = $context->organization->id;
        $lower = mb_strtolower($message);

        if (str_contains($lower, 'stale') || str_contains($lower, 'stuck')) {
            return $this->handleStaleDeals($orgId, $context);
        }

        if (str_contains($lower, 'won') || str_contains($lower, 'closed')) {
            return $this->handleWonDeals($orgId, $context);
        }

        // General pipeline overview
        return $this->handlePipelineOverview($orgId, $context);
    }

    private function handleStaleDeals(int $orgId, CopilotContext $context): AgentResponse
    {
        $staleCount = DB::table('deals')
            ->where('organization_id', $orgId)
            ->where('is_stale', true)
            ->whereNull('closed_at')
            ->count();

        $quickActions = CrmKnowledgeBase::quickActionsForRoute('deals.index', $context->normalizedLocale());

        if ($staleCount === 0) {
            return AgentResponse::navigate(
                message: CopilotTranslator::get('deals_no_stale', $context),
                routeName: 'deals.index',
                url: '/deals',
                quickActions: $quickActions,
                agentName: $this->name(),
            );
        }

        return AgentResponse::navigate(
            message: CopilotTranslator::get('deals_stale', $context, ['count' => $staleCount]),
            routeName: 'deals.index',
            url: '/deals?stale=1',
            params: ['stale' => '1'],
            highlightSelector: '.crm-stale-deal-badge',
            quickActions: $quickActions,
            agentName: $this->name(),
        );
    }

    private function handleWonDeals(int $orgId, CopilotContext $context): AgentResponse
    {
        $wonRevenue = DB::table('deals')
            ->join('pipeline_stages', 'deals.pipeline_stage_id', '=', 'pipeline_stages.id')
            ->where('deals.organization_id', $orgId)
            ->where('pipeline_stages.category', 'won')
            ->whereMonth('deals.closed_at', now()->month)
            ->sum('deals.amount') ?? 0;

        $wonCount = DB::table('deals')
            ->join('pipeline_stages', 'deals.pipeline_stage_id', '=', 'pipeline_stages.id')
            ->where('deals.organization_id', $orgId)
            ->where('pipeline_stages.category', 'won')
            ->whereMonth('deals.closed_at', now()->month)
            ->count();

        return AgentResponse::navigate(
            message: CopilotTranslator::get('deals_won', $context, [
                'count'  => $wonCount,
                'amount' => number_format((float) $wonRevenue),
            ]),
            routeName: 'deals.index',
            url: '/deals?category=won',
            quickActions: CrmKnowledgeBase::quickActionsForRoute('deals.index', $context->normalizedLocale()),
            agentName: $this->name(),
        );
    }

    private function handlePipelineOverview(int $orgId, CopilotContext $context): AgentResponse
    {
        $open = DB::table('deals')
            ->join('pipeline_stages', 'deals.pipeline_stage_id', '=', 'pipeline_stages.id')
            ->where('deals.organization_id', $orgId)
            ->where('pipeline_stages.category', 'open')
            ->count();

        $totalValue = DB::table('deals')
            ->join('pipeline_stages', 'deals.pipeline_stage_id', '=', 'pipeline_stages.id')
            ->where('deals.organization_id', $orgId)
            ->where('pipeline_stages.category', 'open')
            ->sum('deals.amount') ?? 0;

        return AgentResponse::navigate(
            message: CopilotTranslator::get('deals_overview', $context, [
                'open'   => $open,
                'amount' => number_format((float) $totalValue),
            ]),
            routeName: 'deals.index',
            url: '/deals',
            highlightSelector: '.crm-kanban-board',
            quickActions: CrmKnowledgeBase::quickActionsForRoute('deals.index', $context->normalizedLocale()),
            agentName: $this->name(),
        );
    }
}
