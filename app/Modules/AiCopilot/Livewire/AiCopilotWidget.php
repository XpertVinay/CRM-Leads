<?php

declare(strict_types=1);

namespace App\Modules\AiCopilot\Livewire;

use App\Models\Organization;
use App\Modules\AiCopilot\DTOs\CopilotMessage;
use App\Modules\AiCopilot\Services\AiOrchestratorService;
use App\Modules\AiCopilot\Services\ContextExtractorService;
use App\Modules\AiCopilot\Services\ConversationMemoryService;
use App\Modules\AiCopilot\Knowledge\CrmKnowledgeBase;
use App\Modules\Subscriptions\Services\PlanQuotaService;
use App\Modules\Tracking\Models\TrackingLink;
use App\Modules\Tracking\Services\LinkShortenerService;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Livewire\Component;

class AiCopilotWidget extends Component
{
    // ─── State ────────────────────────────────────────────────────────────────
    public string  $inputMessage         = '';
    public array   $messages             = [];
    public bool    $isOpen               = false;
    public bool    $isLoading            = false;
    public string  $currentRoute         = '';
    public string  $currentUrl           = '/dashboard';
    public ?int    $organizationId       = null;
    public string  $sessionId            = '';
    public array   $quickActions         = [];
    public int     $unreadCount          = 0;
    public bool    $showWelcome          = true;

    // ─── Lifecycle ────────────────────────────────────────────────────────────
    public function mount(?int $organizationId = null): void
    {
        $this->organizationId = $organizationId;
        $this->sessionId      = $this->resolveSessionId();
        $this->quickActions   = CrmKnowledgeBase::quickActionsForRoute($this->currentRoute, app()->getLocale());

        // Load today's history
        $this->loadHistory();
    }

    // ─── Actions ──────────────────────────────────────────────────────────────

    public function sendMessage(): void
    {
        $message = trim($this->inputMessage);
        if (empty($message) || $this->isLoading) {
            return;
        }

        $this->inputMessage = '';
        $this->isLoading    = true;
        $this->showWelcome  = false;

        // Append user message immediately (optimistic)
        $this->messages[] = CopilotMessage::fromUser($message)->toArray();

        // Dispatch to backend via event (Livewire will re-render)
        $this->dispatch('copilot-process', message: $message);
    }

    public function processMessage(string $message): void
    {
        try {
            $user         = auth()->user();
            $organization = $this->organizationId
                ? Organization::find($this->organizationId)
                : null;

            /** @var ContextExtractorService $extractor */
            $extractor = app(ContextExtractorService::class);
            $context   = $extractor->extract(
                request: request()->merge([
                    'current_route' => $this->currentRoute,
                    'current_url'   => $this->currentUrl,
                ]),
                user: $user,
                organization: $organization,
            );

            /** @var AiOrchestratorService $orchestrator */
            $orchestrator = app(AiOrchestratorService::class);
            $response     = $orchestrator->process($message, $context);

            $aiMessage = CopilotMessage::fromAgent($response)->toArray();
            $this->messages[] = $aiMessage;

            // Update quick actions based on response
            if (! empty($response->quickActions)) {
                $this->quickActions = $response->quickActions;
            }

            // Dispatch client-side action if needed
            if ($response->action) {
                $this->handleClientAction($response->action);
            }

        } catch (\Throwable $e) {
            $this->messages[] = [
                'id'        => uniqid('err_', true),
                'role'      => 'assistant',
                'content'   => 'Something went wrong. Please try again.',
                'type'      => 'error',
                'agentName' => 'System',
                'createdAt' => now()->toIso8601String(),
            ];
        } finally {
            $this->isLoading = false;
        }
    }

    public function quickAction(string $action): void
    {
        $this->inputMessage = $action;
        $this->sendMessage();
    }

    public function executeFormAction(string $formType, array $formData): void
    {
        match ($formType) {
            'tracking_link' => $this->createTrackingLink($formData),
            default         => null,
        };
    }

    public function submitFeedback(int $messageIndex, bool $helpful): void
    {
        /** @var ConversationMemoryService $memory */
        $memory = app(ConversationMemoryService::class);
        $memory->markHelpful($this->sessionId, $messageIndex, $helpful);

        if (isset($this->messages[$messageIndex])) {
            $this->messages[$messageIndex]['feedback'] = $helpful ? 'helpful' : 'not_helpful';
        }
    }

    public function toggleOpen(): void
    {
        $this->isOpen     = ! $this->isOpen;
        $this->unreadCount = 0;

        if ($this->isOpen && empty($this->messages)) {
            $this->showWelcome = true;
        }
    }

    public function clearHistory(): void
    {
        $this->messages    = [];
        $this->showWelcome = true;
        $this->quickActions = CrmKnowledgeBase::quickActionsForRoute($this->currentRoute, app()->getLocale());
    }

    public function updateContext(string $route, string $url): void
    {
        $this->currentRoute = $route;
        $this->currentUrl   = $url;
        $this->quickActions = CrmKnowledgeBase::quickActionsForRoute($route, app()->getLocale());
    }

    // ─── Internal ─────────────────────────────────────────────────────────────

    private function loadHistory(): void
    {
        /** @var ConversationMemoryService $memory */
        $memory  = app(ConversationMemoryService::class);
        $history = $memory->getHistory($this->sessionId);

        if (! empty($history)) {
            $this->showWelcome = false;
        }

        foreach ($history as $item) {
            $this->messages[] = [
                'id'        => uniqid('h_', true),
                'role'      => $item['role'],
                'content'   => $item['content'],
                'type'      => 'text',
                'agentName' => '',
                'createdAt' => '',
            ];
        }
    }

    private function handleClientAction(array $action): void
    {
        match ($action['type'] ?? '') {
            'navigate'   => $this->dispatch('copilot-navigate', url: $action['url'] ?? '/', highlight: $action['highlight'] ?? null),
            'data_table' => null, // Rendered in blade
            default      => null,
        };
    }

    private function createTrackingLink(array $data): void
    {
        try {
            Gate::authorize('create', TrackingLink::class);

            $organization = $this->organizationId
                ? Organization::find($this->organizationId)
                : null;

            if (! $organization) {
                throw new \RuntimeException('No active organization selected.');
            }

            /** @var PlanQuotaService $quotaService */
            $quotaService = app(PlanQuotaService::class);
            if (! $quotaService->canCreateTrackingLink($organization)) {
                $this->messages[] = [
                    'id'        => uniqid('err_', true),
                    'role'      => 'assistant',
                    'content'   => '⚠️ ' . $quotaService->trackingLinkLimitMessage($organization),
                    'type'      => 'error',
                    'agentName' => 'Tracking Link Agent',
                    'createdAt' => now()->toIso8601String(),
                ];
                return;
            }

            $validated = Validator::make($data, [
                'name'            => ['required', 'string', 'max:191'],
                'destination_url' => ['nullable', 'url', 'max:2048'],
                'channel'         => ['required', 'string', Rule::in(TrackingLink::CHANNELS)],
                'slug'            => ['nullable', 'string', 'max:100', 'regex:/^[A-Za-z0-9_-]+$/', 'unique:tracking_links,slug'],
                'utm_source'      => ['nullable', 'string', 'max:100'],
                'utm_campaign'    => ['nullable', 'string', 'max:100'],
            ])->validate();

            /** @var LinkShortenerService $shortener */
            $shortener = app(LinkShortenerService::class);
            $link      = $shortener->create($organization, $validated);
            $shortUrl  = $link->shortUrl();

            $this->messages[] = [
                'id'        => uniqid('act_', true),
                'role'      => 'assistant',
                'content'   => "✅ **Tracking link created!**\n`{$shortUrl}`",
                'type'      => 'text',
                'action'    => ['type' => 'copy', 'text' => $shortUrl],
                'agentName' => 'Tracking Link Agent',
                'createdAt' => now()->toIso8601String(),
            ];
        } catch (\Illuminate\Validation\ValidationException $e) {
            $firstError = collect($e->errors())->flatten()->first() ?? 'Validation failed.';
            $this->messages[] = [
                'id'        => uniqid('err_', true),
                'role'      => 'assistant',
                'content'   => "❌ {$firstError}",
                'type'      => 'error',
                'agentName' => 'Tracking Link Agent',
                'createdAt' => now()->toIso8601String(),
            ];
        } catch (\Throwable $e) {
            $this->messages[] = [
                'id'        => uniqid('err_', true),
                'role'      => 'assistant',
                'content'   => 'Failed to create the link: ' . $e->getMessage(),
                'type'      => 'error',
                'agentName' => 'Tracking Link Agent',
                'createdAt' => now()->toIso8601String(),
            ];
        }
    }

    private function resolveSessionId(): string
    {
        $userId  = auth()->id() ?? 'guest';
        $dateKey = now()->toDateString();
        return md5("copilot_{$userId}_{$dateKey}");
    }

    // ─── Listeners ────────────────────────────────────────────────────────────

    protected function getListeners(): array
    {
        return [
            'copilot-process' => 'processMessage',
        ];
    }

    // ─── Render ───────────────────────────────────────────────────────────────

    public function render()
    {
        return view('livewire.ai-copilot.widget');
    }
}
