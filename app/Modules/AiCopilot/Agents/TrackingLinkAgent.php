<?php

declare(strict_types=1);

namespace App\Modules\AiCopilot\Agents;

use App\Modules\AiCopilot\Contracts\AgentInterface;
use App\Modules\AiCopilot\DTOs\AgentResponse;
use App\Modules\AiCopilot\DTOs\CopilotContext;
use App\Modules\AiCopilot\Knowledge\CopilotTranslator;
use App\Modules\AiCopilot\Knowledge\CrmKnowledgeBase;

/**
 * TrackingLinkAgent
 *
 * Guides users through tracking link creation via conversational form.
 * When context has enough information, provides an inline form to create directly.
 */
class TrackingLinkAgent implements AgentInterface
{
    public function name(): string
    {
        return 'Tracking Link Agent';
    }

    public function handledIntents(): array
    {
        return ['create_tracking_link'];
    }

    public function handle(string $message, CopilotContext $context): AgentResponse
    {
        if (! $context->hasPermission('tracking_links.create')) {
            return AgentResponse::forbidden(
                CopilotTranslator::get('perm_tracking_create', $context)
            );
        }

        // Detect channel & source from message
        [$channel, $source, $label] = $this->detectChannel($message);

        $messageText = $label
            ? CopilotTranslator::get('tracking_form_channel', $context, ['channel' => $label])
            : CopilotTranslator::get('tracking_form_generic', $context);

        return AgentResponse::createForm(
            message: $messageText,
            formType: 'tracking_link',
            fields: [
                [
                    'name'        => 'name',
                    'label'       => 'Campaign Name',
                    'type'        => 'text',
                    'placeholder' => 'e.g. Diwali Sale 2026',
                    'required'    => true,
                ],
                [
                    'name'        => 'destination_url',
                    'label'       => 'Destination URL',
                    'type'        => 'url',
                    'placeholder' => 'https://wa.me/919999999999 or your landing page',
                    'required'    => true,
                ],
                [
                    'name'     => 'channel',
                    'label'    => 'Channel',
                    'type'     => 'select',
                    'value'    => $channel ?? 'social',
                    'required' => true,
                    'options'  => [
                        ['value' => 'social',   'label' => 'Social (Instagram / Facebook)'],
                        ['value' => 'ad',       'label' => 'Paid Ads (Google / Meta)'],
                        ['value' => 'whatsapp', 'label' => 'WhatsApp'],
                        ['value' => 'email',    'label' => 'Email'],
                        ['value' => 'qr',       'label' => 'Offline / QR Code'],
                        ['value' => 'organic',  'label' => 'Organic'],
                    ],
                ],
                [
                    'name'        => 'utm_source',
                    'label'       => 'UTM Source (optional)',
                    'type'        => 'text',
                    'value'       => $source ?? '',
                    'placeholder' => 'e.g. instagram, google, whatsapp',
                    'required'    => false,
                ],
                [
                    'name'        => 'slug',
                    'label'       => 'Custom Slug (optional)',
                    'type'        => 'text',
                    'placeholder' => 'e.g. diwali26 → /l/diwali26',
                    'required'    => false,
                ],
                [
                    'name'        => 'utm_campaign',
                    'label'       => 'UTM Campaign (optional)',
                    'type'        => 'text',
                    'placeholder' => 'Auto-filled from campaign name',
                    'required'    => false,
                ],
            ],
            submitLabel: 'Create Tracking Link',
            agentName: $this->name(),
        );
    }

    private function detectChannel(string $message): array
    {
        $lower = mb_strtolower($message);
        return match (true) {
            str_contains($lower, 'instagram')  => ['social', 'instagram', 'Instagram'],
            str_contains($lower, 'google')     => ['ad', 'google', 'Google Ads'],
            str_contains($lower, 'facebook')   => ['social', 'facebook', 'Facebook'],
            str_contains($lower, 'whatsapp')   => ['whatsapp', 'whatsapp', 'WhatsApp'],
            str_contains($lower, 'email')      => ['email', 'email', 'Email'],
            str_contains($lower, 'qr')         => ['qr', 'qr', 'Offline / QR'],
            default                            => [null, null, null],
        };
    }
}
