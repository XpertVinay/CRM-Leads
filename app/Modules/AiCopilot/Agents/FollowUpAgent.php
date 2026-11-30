<?php

declare(strict_types=1);

namespace App\Modules\AiCopilot\Agents;

use App\Modules\AiCopilot\Contracts\AgentInterface;
use App\Modules\AiCopilot\DTOs\AgentResponse;
use App\Modules\AiCopilot\DTOs\CopilotContext;
use App\Modules\AiCopilot\Knowledge\CopilotTranslator;
use App\Modules\AiCopilot\Knowledge\CrmKnowledgeBase;
use Illuminate\Support\Facades\DB;

/**
 * FollowUpAgent
 *
 * Surfaces today's, overdue, and upcoming follow-ups for the authenticated user.
 */
class FollowUpAgent implements AgentInterface
{
    public function name(): string
    {
        return 'Follow-Up Agent';
    }

    public function handledIntents(): array
    {
        return ['follow_up_query'];
    }

    public function handle(string $message, CopilotContext $context): AgentResponse
    {
        if (! $context->hasPermission('follow_ups.view')) {
            return AgentResponse::forbidden(CopilotTranslator::get('perm_follow_ups_view', $context));
        }

        if (! $context->organization) {
            return AgentResponse::text(CopilotTranslator::get('select_org', $context), $this->name());
        }

        $lower = mb_strtolower($message);
        $orgId = $context->organization->id;
        $userId = $context->user->id;

        $filter = $this->detectFilter($lower);

        $query = DB::table('follow_ups')
            ->where('organization_id', $orgId)
            ->where('assigned_user_id', $userId)
            ->where('status', '!=', 'completed');

        $url = '/follow-ups';

        switch ($filter) {
            case 'today':
                $count = (clone $query)->whereDate('due_at', today())->count();
                $url   .= '?due=today';
                $msg   = CopilotTranslator::get('follow_ups_today', $context, ['count' => $count]);
                break;

            case 'overdue':
                $count = (clone $query)->where('due_at', '<', now())->count();
                $url   .= '?due=overdue';
                $msg   = CopilotTranslator::get('follow_ups_overdue', $context, ['count' => $count]);
                break;

            default:
                $today   = (clone $query)->whereDate('due_at', today())->count();
                $overdue = (clone $query)->where('due_at', '<', now())->count();
                $total   = $query->count();
                $detail  = '';
                if ($overdue > 0) {
                    $detail = " — ⚠️ **{$overdue} overdue**, {$today} today.";
                } elseif ($today > 0) {
                    $detail = " — **{$today} today**.";
                }
                $msg = CopilotTranslator::get('follow_ups_all', $context, [
                    'total'  => $total,
                    'detail' => $detail,
                ]);
                break;
        }

        return AgentResponse::navigate(
            message: $msg,
            routeName: 'follow-ups.index',
            url: $url,
            params: [],
            highlightSelector: '.crm-follow-ups-list',
            quickActions: CrmKnowledgeBase::quickActionsForRoute('follow-ups.index', $context->normalizedLocale()),
            agentName: $this->name(),
        );
    }

    private function detectFilter(string $lower): string
    {
        if (str_contains($lower, 'today') || str_contains($lower, 'aaj')) {
            return 'today';
        }
        if (str_contains($lower, 'overdue') || str_contains($lower, 'late')) {
            return 'overdue';
        }
        return 'all';
    }
}
