<?php

declare(strict_types=1);

namespace App\Modules\AiCopilot\Services;

use App\Modules\AiCopilot\DTOs\CopilotContext;
use Illuminate\Support\Facades\DB;

/**
 * ConversationMemoryService
 *
 * Stores and retrieves per-user conversation history.
 * Uses the database driver by default; switch to Redis via config.
 */
class ConversationMemoryService
{
    private int $maxMessages;

    public function __construct()
    {
        $this->maxMessages = (int) config('ai-copilot.memory.max_messages', 20);
    }

    public function getHistory(string $sessionId): array
    {
        $rows = DB::table('ai_copilot_messages')
            ->join('ai_copilot_conversations', 'ai_copilot_conversations.id', '=', 'ai_copilot_messages.conversation_id')
            ->where('ai_copilot_conversations.session_id', $sessionId)
            ->orderBy('ai_copilot_messages.created_at', 'desc')
            ->limit($this->maxMessages)
            ->select('ai_copilot_messages.role', 'ai_copilot_messages.content')
            ->get()
            ->reverse()
            ->values()
            ->toArray();

        return array_map(fn($row) => ['role' => $row->role, 'content' => $row->content], $rows);
    }

    public function appendMessage(string $sessionId, string $role, string $content, ?string $agentUsed = null, ?array $actionTaken = null): void
    {
        $conversationId = $this->resolveConversationId($sessionId);

        DB::table('ai_copilot_messages')->insert([
            'conversation_id' => $conversationId,
            'role'            => $role,
            'content'         => $content,
            'agent_used'      => $agentUsed,
            'action_taken'    => $actionTaken ? json_encode($actionTaken) : null,
            'created_at'      => now(),
        ]);
    }

    public function ensureConversation(CopilotContext $context): void
    {
        $exists = DB::table('ai_copilot_conversations')
            ->where('session_id', $context->sessionId)
            ->exists();

        if (! $exists) {
            DB::table('ai_copilot_conversations')->insert([
                'organization_id' => $context->organization?->id,
                'user_id'         => $context->user->id,
                'session_id'      => $context->sessionId,
                'created_at'      => now(),
            ]);
        }
    }

    public function markHelpful(string $sessionId, int $messageIndex, bool $helpful): void
    {
        $conversationId = $this->resolveConversationId($sessionId);
        if (! $conversationId) {
            return;
        }

        DB::table('ai_copilot_messages')
            ->where('conversation_id', $conversationId)
            ->orderBy('id')
            ->skip($messageIndex)
            ->limit(1)
            ->update(['helpful' => $helpful ? 1 : 0]);
    }

    private function resolveConversationId(string $sessionId): ?int
    {
        return DB::table('ai_copilot_conversations')
            ->where('session_id', $sessionId)
            ->value('id');
    }
}
