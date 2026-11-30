<?php

declare(strict_types=1);

namespace App\Modules\AiCopilot\DTOs;

final class CopilotMessage
{
    public function __construct(
        public readonly string $role,       // 'user' | 'assistant'
        public readonly string $content,
        public readonly string $type = 'text',
        public readonly ?array $action = null,
        public readonly ?array $quickActions = null,
        public readonly string $agentName = '',
        public readonly string $id = '',
        public readonly string $createdAt = '',
    ) {}

    public static function fromUser(string $content): self
    {
        return new self(
            role: 'user',
            content: $content,
            id: uniqid('msg_', true),
            createdAt: now()->toIso8601String(),
        );
    }

    public static function fromAgent(AgentResponse $response): self
    {
        return new self(
            role: 'assistant',
            content: $response->message,
            type: $response->type,
            action: $response->action,
            quickActions: $response->quickActions,
            agentName: $response->agentName,
            id: uniqid('msg_', true),
            createdAt: now()->toIso8601String(),
        );
    }

    public function toArray(): array
    {
        return [
            'id'           => $this->id,
            'role'         => $this->role,
            'content'      => $this->content,
            'type'         => $this->type,
            'action'       => $this->action,
            'quickActions' => $this->quickActions,
            'agentName'    => $this->agentName,
            'createdAt'    => $this->createdAt,
        ];
    }
}
