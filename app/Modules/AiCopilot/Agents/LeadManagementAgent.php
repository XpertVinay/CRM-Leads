<?php

declare(strict_types=1);

namespace App\Modules\AiCopilot\Agents;

use App\Modules\AiCopilot\Contracts\AgentInterface;
use App\Modules\AiCopilot\DTOs\AgentResponse;
use App\Modules\AiCopilot\DTOs\CopilotContext;
use App\Modules\AiCopilot\Knowledge\CopilotTranslator;
use App\Modules\AiCopilot\Knowledge\CrmKnowledgeBase;
use App\Modules\AiCopilot\Services\GptClientService;
use App\Modules\AiCopilot\Knowledge\HinglishDictionary;
use App\Modules\Leads\Models\Lead;
use Illuminate\Support\Facades\DB;

/**
 * LeadManagementAgent
 *
 * Answers lead queries and can summarize lead counts by status,
 * source, and campaign. All queries are tenant-scoped.
 */
class LeadManagementAgent implements AgentInterface
{
    public function __construct(
        private readonly GptClientService $gpt,
    ) {}

    public function name(): string
    {
        return 'Lead Management Agent';
    }

    public function handledIntents(): array
    {
        return ['lead_query'];
    }

    public function handle(string $message, CopilotContext $context): AgentResponse
    {
        if (! $context->hasPermission('leads.view')) {
            return AgentResponse::forbidden(
                CopilotTranslator::get('perm_leads_view', $context)
            );
        }

        if (! $context->organization) {
            return AgentResponse::text(CopilotTranslator::get('select_org', $context), $this->name());
        }

        $orgId  = $context->organization->id;
        $lower  = mb_strtolower(HinglishDictionary::normalize($message));

        // Detect status filter from message
        $status = $this->detectStatus($lower);

        // Fetch lead summary from DB
        $summary = $this->buildSummary($orgId, $status);

        // Build a natural-language response
        $response = $this->buildNarrativeResponse($summary, $status, $lower, $context);

        $url = '/leads' . ($status ? '?status=' . urlencode($status) : '');

        return AgentResponse::navigate(
            message: $response,
            routeName: 'leads.index',
            url: $url,
            params: $status ? ['status' => $status] : [],
            highlightSelector: '.crm-leads-table',
            quickActions: CrmKnowledgeBase::quickActionsForRoute('leads.index', $context->normalizedLocale()),
            agentName: $this->name(),
        );
    }

    private function detectStatus(string $lower): ?string
    {
        return match (true) {
            str_contains($lower, 'pending')   => 'pending',
            str_contains($lower, 'new')       => 'new',
            str_contains($lower, 'converted') => 'converted',
            str_contains($lower, 'qualified') => 'qualified',
            str_contains($lower, 'lost')      => 'lost',
            str_contains($lower, 'payment')   => 'payment_pending',
            default                           => null,
        };
    }

    private function buildSummary(int $orgId, ?string $status): array
    {
        $query = DB::table('leads')->where('organization_id', $orgId);

        if ($status) {
            $query->where('status', $status);
        }

        $total   = $query->count();
        $today   = (clone $query)->whereDate('created_at', today())->count();
        $overdue = (clone $query)->where('status', 'pending')->where('created_at', '<', now()->subDays(3))->count();

        // Status breakdown
        $byStatus = DB::table('leads')
            ->where('organization_id', $orgId)
            ->select('status', DB::raw('count(*) as count'))
            ->groupBy('status')
            ->get()
            ->pluck('count', 'status')
            ->toArray();

        return compact('total', 'today', 'overdue', 'byStatus');
    }

    private function buildNarrativeResponse(array $summary, ?string $status, string $lower, CopilotContext $context): string
    {
        $locale = $context->isHinglish() || HinglishDictionary::detectsHinglish($lower)
            ? ($context->isHindi() ? 'hi' : 'hi_Latn')
            : $context->normalizedLocale();

        $total      = $summary['total'];
        $today      = $summary['today'];
        $overdue    = $summary['overdue'];

        $todayPart = $today > 0
            ? CopilotTranslator::get('leads_today_suffix', $locale, ['today' => $today])
            : '.';

        if ($status) {
            $label = ucfirst(str_replace('_', ' ', $status));
            return CopilotTranslator::get('leads_status_summary', $locale, [
                'total'      => $total,
                'label'      => $label,
                'today_part' => $todayPart,
            ]);
        }

        $overduePart = $overdue > 0
            ? CopilotTranslator::get('leads_overdue_suffix', $locale, ['overdue' => $overdue])
            : '';

        return CopilotTranslator::get('leads_total_summary', $locale, [
            'total'        => $total,
            'today_part'   => $today > 0 ? $todayPart : '',
            'overdue_part' => $overduePart,
        ]);
    }
}
