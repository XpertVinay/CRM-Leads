<?php

declare(strict_types=1);

namespace App\Modules\AiCopilot\Agents;

use App\Modules\AiCopilot\Contracts\AgentInterface;
use App\Modules\AiCopilot\DTOs\AgentResponse;
use App\Modules\AiCopilot\DTOs\CopilotContext;
use App\Modules\AiCopilot\Knowledge\CopilotTranslator;
use App\Modules\AiCopilot\Knowledge\CrmKnowledgeBase;
use App\Modules\AiCopilot\Services\GptClientService;
use App\Modules\Analytics\Services\DashboardMetricsService;
use App\Modules\Analytics\Services\FunnelMetricsCalculator;

/**
 * AnalyticsAgent
 *
 * Answers natural-language BI questions using existing metric services.
 */
class AnalyticsAgent implements AgentInterface
{
    public function __construct(
        private readonly GptClientService $gpt,
        private readonly DashboardMetricsService $dashboardMetrics,
        private readonly FunnelMetricsCalculator $funnelMetrics,
    ) {}

    public function name(): string
    {
        return 'Analytics & BI Agent';
    }

    public function handledIntents(): array
    {
        return ['analytics_query'];
    }

    public function handle(string $message, CopilotContext $context): AgentResponse
    {
        if (! $context->organization) {
            return AgentResponse::text(CopilotTranslator::get('select_org', $context), $this->name());
        }

        $lower = mb_strtolower($message);
        $orgId = $context->organization->id;

        // Route to specific analytics sub-page based on query type
        [$url, $routeName, $highlight] = match (true) {
            str_contains($lower, 'attribution') || str_contains($lower, 'campaign') => [
                '/analytics/attribution', 'analytics.attribution', '.crm-attribution-table',
            ],
            str_contains($lower, 'productivity') || str_contains($lower, 'team') => [
                '/analytics/productivity', 'analytics.productivity', '.crm-productivity-chart',
            ],
            str_contains($lower, 'executive') || str_contains($lower, 'summary') || str_contains($lower, 'revenue') => [
                '/analytics/executive', 'analytics.executive', '.crm-executive-cards',
            ],
            str_contains($lower, 'whatsapp') => [
                '/analytics/whatsapp-health', 'analytics.whatsapp-health', '.crm-whatsapp-health',
            ],
            default => [
                '/analytics/executive', 'analytics.executive', '.crm-analytics-cards',
            ],
        };

        // Try to get a quick metric to include in the response
        $metricSnippet = $this->getQuickMetric($lower, $orgId, $context);

        $msg = CopilotTranslator::get('analytics_summary', $context);
        if ($metricSnippet) {
            $msg .= " — {$metricSnippet}";
        }

        return AgentResponse::navigate(
            message: $msg,
            routeName: $routeName,
            url: $url,
            params: [],
            highlightSelector: $highlight,
            quickActions: CrmKnowledgeBase::quickActionsForRoute('analytics', $context->normalizedLocale()),
            agentName: $this->name(),
        );
    }

    private function getQuickMetric(string $lower, int $orgId, CopilotContext $context): ?string
    {
        try {
            if (str_contains($lower, 'conversion')) {
                $funnel = $this->funnelMetrics->calculate();
                $wonRate = $funnel['win_rate'] ?? ($funnel['lead_to_deal_rate'] ?? null);
                return $wonRate !== null
                    ? CopilotTranslator::get('analytics_win_rate', $context, ['rate' => $wonRate])
                    : null;
            }
        } catch (\Throwable) {
            // Silently skip if metrics unavailable
        }

        return null;
    }
}
