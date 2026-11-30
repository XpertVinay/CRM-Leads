<?php

declare(strict_types=1);

namespace App\Modules\AiCopilot\Services;

use App\Modules\AiCopilot\Agents\NavigationAgent;
use App\Modules\AiCopilot\Agents\TrackingLinkAgent;
use App\Modules\AiCopilot\Agents\LeadManagementAgent;
use App\Modules\AiCopilot\Agents\FollowUpAgent;
use App\Modules\AiCopilot\Agents\CampaignAdvisorAgent;
use App\Modules\AiCopilot\Agents\AnalyticsAgent;
use App\Modules\AiCopilot\Agents\SalesConsultantAgent;
use App\Modules\AiCopilot\Agents\OnboardingAgent;
use App\Modules\AiCopilot\Agents\ProductGuideAgent;
use App\Modules\AiCopilot\Contracts\AgentInterface;
use App\Modules\AiCopilot\DTOs\AgentResponse;
use App\Modules\AiCopilot\DTOs\CopilotContext;
use Illuminate\Support\Facades\Log;

/**
 * AiOrchestratorService
 *
 * Central router. Receives user message + context, classifies intent,
 * delegates to the correct specialized agent, returns a typed AgentResponse.
 */
class AiOrchestratorService
{
    /** @var array<string, AgentInterface> */
    private array $agents;

    public function __construct(
        private readonly IntentClassifierService $classifier,
        private readonly ConversationMemoryService $memory,
        NavigationAgent $navigation,
        TrackingLinkAgent $trackingLink,
        LeadManagementAgent $leadManagement,
        FollowUpAgent $followUp,
        CampaignAdvisorAgent $campaignAdvisor,
        AnalyticsAgent $analytics,
        SalesConsultantAgent $salesConsultant,
        OnboardingAgent $onboarding,
        ProductGuideAgent $productGuide,
    ) {
        $this->agents = [
            'navigation'           => $navigation,
            'create_tracking_link' => $trackingLink,
            'lead_query'           => $leadManagement,
            'follow_up_query'      => $followUp,
            'campaign_advice'      => $campaignAdvisor,
            'analytics_query'      => $analytics,
            'sales_advice'         => $salesConsultant,
            'onboarding'           => $onboarding,
            'product_guide'        => $productGuide,
            'general_query'        => $productGuide, // fallback
        ];
    }

    public function process(string $userMessage, CopilotContext $context): AgentResponse
    {
        // Ensure conversation exists in DB
        $this->memory->ensureConversation($context);

        // Save user message
        $this->memory->appendMessage($context->sessionId, 'user', $userMessage);

        try {
            // Classify intent
            $intent = $this->classifier->classify($userMessage);

            Log::debug('[AiCopilot] Intent classified', [
                'intent'  => $intent,
                'user_id' => $context->user->id,
            ]);

            // Route to agent
            $agent = $this->agents[$intent] ?? $this->agents['general_query'];
            $response = $agent->handle($userMessage, $context);

        } catch (\Throwable $e) {
            Log::error('[AiCopilot] Orchestrator error', ['error' => $e->getMessage()]);
            $response = AgentResponse::text(
                'I encountered an unexpected error. Please try again.',
                'System'
            );
        }

        // Save assistant response
        $this->memory->appendMessage(
            sessionId: $context->sessionId,
            role: 'assistant',
            content: $response->message,
            agentUsed: $response->agentName,
            actionTaken: $response->action,
        );

        return $response;
    }
}
