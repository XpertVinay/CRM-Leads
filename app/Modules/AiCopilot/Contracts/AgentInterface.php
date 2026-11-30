<?php

declare(strict_types=1);

namespace App\Modules\AiCopilot\Contracts;

use App\Modules\AiCopilot\DTOs\AgentResponse;
use App\Modules\AiCopilot\DTOs\CopilotContext;

interface AgentInterface
{
    /**
     * The intent keywords this agent handles.
     * Used by the IntentClassifierService for fast keyword routing.
     *
     * @return string[]
     */
    public function handledIntents(): array;

    /**
     * Process the user's message and return a structured response.
     */
    public function handle(string $message, CopilotContext $context): AgentResponse;

    /**
     * Agent display name (used in UI "Answered by X" label).
     */
    public function name(): string;
}
