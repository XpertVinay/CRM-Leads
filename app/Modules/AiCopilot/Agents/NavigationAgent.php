<?php

declare(strict_types=1);

namespace App\Modules\AiCopilot\Agents;

use App\Modules\AiCopilot\Contracts\AgentInterface;
use App\Modules\AiCopilot\DTOs\AgentResponse;
use App\Modules\AiCopilot\DTOs\CopilotContext;
use App\Modules\AiCopilot\Knowledge\CopilotTranslator;
use App\Modules\AiCopilot\Knowledge\CrmKnowledgeBase;
use App\Modules\AiCopilot\Knowledge\HinglishDictionary;
use Illuminate\Support\Facades\Route;

/**
 * NavigationAgent
 *
 * Maps user intent to actual CRM routes (from routes/web.php).
 * Never invents routes — only uses CrmKnowledgeBase::navigationIntents().
 */
class NavigationAgent implements AgentInterface
{
    public function name(): string
    {
        return 'Navigation Agent';
    }

    public function handledIntents(): array
    {
        return ['navigation'];
    }

    public function handle(string $message, CopilotContext $context): AgentResponse
    {
        $normalized = HinglishDictionary::normalize($message);
        $lower = mb_strtolower($normalized);

        $navIntents = CrmKnowledgeBase::navigationIntents();
        $routes = CrmKnowledgeBase::routes();

        $matched = null;
        $matchedParams = [];

        // Find the most specific matching intent (longer keyword wins)
        $bestLen = 0;
        foreach ($navIntents as $keyword => $navData) {
            if (str_contains($lower, $keyword) && strlen($keyword) > $bestLen) {
                $matched = $navData;
                $bestLen = strlen($keyword);
            }
        }

        if (! $matched) {
            return AgentResponse::text(
                CopilotTranslator::get('nav_unknown', $context),
                $this->name(),
                CrmKnowledgeBase::quickActionsForRoute($context->currentRoute, $context->normalizedLocale()),
            );
        }

        $routeName = $matched['route'];
        $params    = $matched['params'] ?? [];

        // Verify the route actually exists in the application
        if (! Route::has($routeName)) {
            return AgentResponse::text(
                CopilotTranslator::get('nav_unavailable', $context),
                $this->name(),
            );
        }

        $routeInfo = $routes[$routeName] ?? ['url' => '/', 'label' => 'Page'];
        $url       = $routeInfo['url'];
        $label     = $routeInfo['label'];

        // Build query string for params
        if (! empty($params)) {
            $url .= '?' . http_build_query($params);
        }

        $highlightSelector = $this->resolveHighlight($routeName, $params);

        $quickActions = CrmKnowledgeBase::quickActionsForRoute($routeName, $context->normalizedLocale());

        return AgentResponse::navigate(
            message: CopilotTranslator::get('nav_taking_you', $context, ['label' => $label]),
            routeName: $routeName,
            url: $url,
            params: $params,
            highlightSelector: $highlightSelector,
            quickActions: $quickActions,
            agentName: $this->name(),
        );
    }

    private function resolveHighlight(string $routeName, array $params): ?string
    {
        return match (true) {
            $routeName === 'leads.index' && isset($params['status'])    => '.crm-lead-status-filter',
            $routeName === 'leads.index'                                => '.crm-leads-table',
            $routeName === 'follow-ups.index'                           => '.crm-follow-ups-list',
            $routeName === 'deals.index'                                => '.crm-kanban-board',
            $routeName === 'tracking-links.index'                       => '.crm-tracking-links-list',
            $routeName === 'analytics.executive'                        => '.crm-analytics-cards',
            $routeName === 'analytics.attribution'                      => '.crm-attribution-table',
            $routeName === 'campaigns.index'                            => '.crm-campaigns-table',
            $routeName === 'settings.team'                              => '.crm-team-list',
            default                                                     => null,
        };
    }
}
