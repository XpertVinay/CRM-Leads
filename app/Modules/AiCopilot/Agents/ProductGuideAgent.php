<?php

declare(strict_types=1);

namespace App\Modules\AiCopilot\Agents;

use App\Modules\AiCopilot\Contracts\AgentInterface;
use App\Modules\AiCopilot\DTOs\AgentResponse;
use App\Modules\AiCopilot\DTOs\CopilotContext;
use App\Modules\AiCopilot\Services\GptClientService;
use App\Modules\AiCopilot\Knowledge\CrmKnowledgeBase;
use App\Modules\AiCopilot\Knowledge\HinglishDictionary;

/**
 * ProductGuideAgent
 *
 * Answers "how do I" and "what is" questions.
 * Uses CrmKnowledgeBase FAQ first (zero LLM cost),
 * falls back to GPT-4o for edge cases.
 */
class ProductGuideAgent implements AgentInterface
{
    public function __construct(
        private readonly GptClientService $gpt,
    ) {}

    public function name(): string
    {
        return 'Product Guide';
    }

    public function handledIntents(): array
    {
        return ['product_guide', 'general_query'];
    }

    public function handle(string $message, CopilotContext $context): AgentResponse
    {
        $normalized = HinglishDictionary::normalize($message);
        $lower = mb_strtolower($normalized);

        $quickActions = CrmKnowledgeBase::quickActionsForRoute($context->currentRoute, $context->normalizedLocale());

        // Step 1: Try FAQ lookup (zero cost for English, or LLM-localized if non-English)
        $faq = CrmKnowledgeBase::faq();
        foreach ($faq as $question => $answer) {
            if ($this->fuzzyMatch($lower, $question)) {
                if ($context->normalizedLocale() === 'en_IN') {
                    return AgentResponse::text($answer, $this->name(), $quickActions);
                }

                // Localize FAQ answer to Hindi / Hinglish when an LLM is configured
                $localized = $this->localizeFaqWithLlm($message, $answer, $context);
                return AgentResponse::text($localized ?? $answer, $this->name(), $quickActions);
            }
        }

        // Step 2: Fall back to LLM with CRM system context + selected language instruction
        $systemPrompt = $this->buildSystemPrompt($context);
        $history = [['role' => 'user', 'content' => $message]];
        $answer  = $this->gpt->chat($history, $systemPrompt);

        return AgentResponse::text(
            $answer,
            $this->name(),
            $quickActions,
        );
    }

    private function localizeFaqWithLlm(string $userMessage, string $englishAnswer, CopilotContext $context): ?string
    {
        $systemPrompt = $this->buildSystemPrompt($context) . "\n\nReference answer to translate/adapt:\n{$englishAnswer}";
        $reply = $this->gpt->chat([['role' => 'user', 'content' => $userMessage]], $systemPrompt);

        if (str_contains($reply, 'not configured') || str_contains($reply, 'disabled by the platform')) {
            return null;
        }

        return $reply;
    }

    private function fuzzyMatch(string $input, string $key): bool
    {
        // Check if most keywords from the key appear in the input
        $keywords = explode(' ', $key);
        $matched  = 0;

        foreach ($keywords as $kw) {
            if (strlen($kw) > 2 && str_contains($input, $kw)) {
                $matched++;
            }
        }

        // 60% keyword match threshold
        return count($keywords) > 0 && ($matched / count($keywords)) >= 0.6;
    }

    private function buildSystemPrompt(CopilotContext $context): string
    {
        $orgName         = $context->organization?->name ?? 'their organization';
        $langInstruction = $context->languageInstruction();

        return <<<PROMPT
        You are RELX AI Copilot, the built-in AI assistant for RELXCRM — a B2B and B2C CRM platform.

        You help users of {$orgName} understand and use RELXCRM features.

        RELXCRM modules include:
        - Leads: B2B/B2C lead inbox with status tracking and conversion workflows
        - Tracking Links: Short campaign URLs with UTM attribution and click analytics  
        - Deals & Pipeline: Kanban-style deal management with custom stages
        - Contacts & Accounts: Contact and company management
        - Analytics: Attribution reports, funnel velocity, ROAS, productivity metrics
        - Follow-Ups: Scheduled reminders linked to leads and deals
        - Campaigns: Campaign management with performance tracking
        - WhatsApp: WhatsApp Cloud API integration with 24-hour window enforcement
        - Custom Fields: Organization-specific data fields

        Rules:
        - Only answer questions about RELXCRM features and CRM best practices.
        - Never make up features that don't exist.
        - Keep answers under 150 words.
        - {$langInstruction}
        - If you don't know the answer, say so and suggest contacting support.
        PROMPT;
    }
}
