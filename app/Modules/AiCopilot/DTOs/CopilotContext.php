<?php

declare(strict_types=1);

namespace App\Modules\AiCopilot\DTOs;

use App\Models\User;
use App\Models\Organization;

final class CopilotContext
{
    public function __construct(
        public readonly User $user,
        public readonly ?Organization $organization,
        public readonly string $currentRoute,     // e.g. 'leads.index'
        public readonly string $currentUrl,       // e.g. '/leads'
        public readonly string $locale,           // 'en_IN' | 'hi_Latn' | 'hi'
        public readonly string $sessionId,
        public readonly array $userPermissions,   // from active RBAC
        public readonly bool $isSuperadmin,
    ) {}

    public function hasPermission(string $permission): bool
    {
        return $this->isSuperadmin || in_array($permission, $this->userPermissions, true);
    }

    public function isHindi(): bool
    {
        return $this->locale === 'hi';
    }

    public function isHinglish(): bool
    {
        return in_array($this->locale, ['hi_Latn', 'hinglish'], true);
    }

    public function normalizedLocale(): string
    {
        return match ($this->locale) {
            'hi'                 => 'hi',
            'hi_Latn', 'hinglish' => 'hi_Latn',
            default              => 'en_IN',
        };
    }

    public function languageInstruction(): string
    {
        return match ($this->normalizedLocale()) {
            'hi'      => 'Respond in natural, simple conversational Hindi using Devanagari script (हिन्दी). Keep CRM terms like Lead, Deal, Pipeline clear.',
            'hi_Latn' => 'Respond in friendly, conversational Hinglish (Hindi + English written in Latin/Roman script, WhatsApp style).',
            default   => 'Respond in clear, concise Indian English.',
        };
    }
}
