<?php

declare(strict_types=1);

namespace App\Modules\AiCopilot\Agents;

use App\Modules\AiCopilot\Contracts\AgentInterface;
use App\Modules\AiCopilot\DTOs\AgentResponse;
use App\Modules\AiCopilot\DTOs\CopilotContext;
use App\Modules\AiCopilot\Knowledge\CopilotTranslator;

/**
 * OnboardingAgent
 *
 * Guides new users through RELXCRM setup with a step-by-step checklist.
 */
class OnboardingAgent implements AgentInterface
{
    public function name(): string
    {
        return 'Onboarding Agent';
    }

    public function handledIntents(): array
    {
        return ['onboarding'];
    }

    public function handle(string $message, CopilotContext $context): AgentResponse
    {
        $steps = [
            [
                'title'       => '1. Set up your Organization',
                'description' => 'Add your company name, logo, and timezone.',
                'action'      => ['label' => 'Go to Settings →', 'url' => '/settings/organization'],
                'done'        => $context->organization !== null,
            ],
            [
                'title'       => '2. Invite your Team',
                'description' => 'Add sales reps and managers so they can start working leads.',
                'action'      => ['label' => 'Invite Team Members →', 'url' => '/settings/team'],
                'done'        => false,
            ],
            [
                'title'       => '3. Create your first Tracking Link',
                'description' => 'Generate a link for your top campaign (Instagram, Google Ads, WhatsApp).',
                'action'      => ['label' => 'Create Tracking Link →', 'url' => '/tracking-links'],
                'done'        => false,
            ],
            [
                'title'       => '4. Set up your Pipeline',
                'description' => 'Customize your deal stages (e.g., New → Qualified → Payment Pending → Won).',
                'action'      => ['label' => 'Configure Pipeline →', 'url' => '/pipelines'],
                'done'        => false,
            ],
            [
                'title'       => '5. Add your first Lead',
                'description' => 'Manually enter a lead or share your tracking link to capture leads automatically.',
                'action'      => ['label' => 'Go to Leads →', 'url' => '/leads'],
                'done'        => false,
            ],
            [
                'title'       => '6. Connect WhatsApp (Optional)',
                'description' => 'Link your WhatsApp Business account to respond to leads directly in RELXCRM.',
                'action'      => ['label' => 'WhatsApp Settings →', 'url' => '/whatsapp/settings'],
                'done'        => false,
            ],
        ];

        return AgentResponse::checklist(
            message: CopilotTranslator::get('onboarding_welcome', $context),
            steps: $steps,
            agentName: $this->name(),
        );
    }
}
