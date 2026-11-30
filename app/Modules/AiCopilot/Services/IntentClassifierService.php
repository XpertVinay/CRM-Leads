<?php

declare(strict_types=1);

namespace App\Modules\AiCopilot\Services;

use App\Modules\AiCopilot\Knowledge\CrmKnowledgeBase;
use App\Modules\AiCopilot\Knowledge\HinglishDictionary;

/**
 * IntentClassifierService
 *
 * Phase 1: Keyword matching against CrmKnowledgeBase (zero LLM cost).
 * Phase 2: GPT-4o classification for ambiguous inputs.
 *
 * Returns one of the registered intent keys:
 *   navigation | create_tracking_link | lead_query | follow_up_query |
 *   campaign_advice | analytics_query | sales_advice | onboarding |
 *   product_guide | general_query
 */
class IntentClassifierService
{
    private const INTENTS = [
        'navigation',
        'create_tracking_link',
        'lead_query',
        'follow_up_query',
        'campaign_advice',
        'analytics_query',
        'sales_advice',
        'onboarding',
        'product_guide',
        'general_query',
    ];

    // Keyword → intent map (checked before LLM)
    private const KEYWORD_MAP = [
        // Navigation
        'take me to'             => 'navigation',
        'go to'                  => 'navigation',
        'open'                   => 'navigation',
        'navigate to'            => 'navigation',
        'show me the'            => 'navigation',
        'where is'               => 'navigation',

        // Tracking links
        'create a tracking link' => 'create_tracking_link',
        'make a tracking link'   => 'create_tracking_link',
        'generate a link'        => 'create_tracking_link',
        'new tracking link'      => 'create_tracking_link',
        'tracking link for'      => 'create_tracking_link',
        'link banao'             => 'create_tracking_link',
        'link for my'            => 'create_tracking_link',

        // Lead queries
        'pending leads'          => 'lead_query',
        'how many leads'         => 'lead_query',
        'show leads'             => 'lead_query',
        'my leads'               => 'lead_query',
        'assign lead'            => 'lead_query',
        'lead status'            => 'lead_query',
        'new leads'              => 'lead_query',
        'today\'s leads'         => 'lead_query',

        // Follow-ups
        'follow-up'              => 'follow_up_query',
        'follow up'              => 'follow_up_query',
        'overdue'                => 'follow_up_query',
        'reminder'               => 'follow_up_query',
        'pending follow'         => 'follow_up_query',

        // Campaign advice
        'campaign'               => 'campaign_advice',
        'best campaign'          => 'campaign_advice',
        'campaign performance'   => 'campaign_advice',
        'which campaign'         => 'campaign_advice',
        'pause campaign'         => 'campaign_advice',

        // Analytics
        'analytics'              => 'analytics_query',
        'conversion rate'        => 'analytics_query',
        'roas'                   => 'analytics_query',
        'revenue'                => 'analytics_query',
        'report'                 => 'analytics_query',
        'performance'            => 'analytics_query',
        'funnel'                 => 'analytics_query',
        'attribution'            => 'analytics_query',

        // Sales advice
        'stale deal'             => 'sales_advice',
        'deal stuck'             => 'sales_advice',
        'move deal'              => 'sales_advice',
        'close deal'             => 'sales_advice',
        'pipeline advice'        => 'sales_advice',
        'win probability'        => 'sales_advice',

        // Onboarding
        'get started'            => 'onboarding',
        'how do i start'         => 'onboarding',
        'setup guide'            => 'onboarding',
        'quick tour'             => 'onboarding',
        'onboarding'             => 'onboarding',
        'first time'             => 'onboarding',

        // Product guide
        'how to'                 => 'product_guide',
        'what is'                => 'product_guide',
        'explain'                => 'product_guide',
        'help me understand'     => 'product_guide',
        'difference between'     => 'product_guide',
        'how does'               => 'product_guide',
    ];

    public function __construct(
        private readonly GptClientService $gpt,
    ) {}

    public function classify(string $userMessage): string
    {
        // Step 1: Normalize Hinglish
        $normalized = HinglishDictionary::normalize($userMessage);
        $lower = mb_strtolower($normalized);

        // Step 2: Keyword match
        foreach (self::KEYWORD_MAP as $keyword => $intent) {
            if (str_contains($lower, $keyword)) {
                return $intent;
            }
        }

        // Step 3: Check navigation intents from knowledge base
        $navIntents = CrmKnowledgeBase::navigationIntents();
        foreach (array_keys($navIntents) as $navKeyword) {
            if (str_contains($lower, $navKeyword)) {
                return 'navigation';
            }
        }

        // Step 4: Fall back to GPT classification
        return $this->gpt->classifyIntent($userMessage, self::INTENTS);
    }
}
