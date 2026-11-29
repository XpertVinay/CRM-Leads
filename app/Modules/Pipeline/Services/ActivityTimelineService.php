<?php

namespace App\Modules\Pipeline\Services;

use App\Models\User;
use App\Modules\Leads\Models\Lead;
use App\Modules\Pipeline\Models\Activity;
use App\Modules\Tenancy\Context\TenantContext;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Collection;

class ActivityTimelineService
{
    public function __construct(
        private readonly TenantContext $tenantContext,
    ) {}

    public function log(
        Model $activitable,
        string $action,
        ?User $user = null,
        ?string $description = null,
        ?array $metadata = null,
    ): Activity {
        $organizationId = $activitable->organization_id
            ?? $this->tenantContext->getTenantId();

        return Activity::create([
            'organization_id' => $organizationId,
            'user_id' => $user?->id ?? auth()->id(),
            'activitable_type' => $activitable->getMorphClass(),
            'activitable_id' => $activitable->getKey(),
            'action' => $action,
            'description' => $description,
            'metadata' => $metadata,
        ]);
    }

    public function logLeadMessage(
        Lead $lead,
        string $message,
        ?User $user = null,
        string $channel = 'whatsapp',
        string $briefType = 'lead_progress',
    ): Activity {
        $action = $channel === 'whatsapp' ? 'whatsapp' : 'message';

        $activity = $this->log(
            $lead,
            $action,
            $user,
            trim($message),
            [
                'channel' => $channel,
                'brief_type' => $briefType,
            ],
        );

        return $activity->load('user:id,name,email');
    }

    public function getLeadMessages(Lead $lead, int $limit = 100): Collection
    {
        return Activity::query()
            ->where('activitable_type', $lead->getMorphClass())
            ->where('activitable_id', $lead->getKey())
            ->whereIn('action', Activity::MESSAGE_ACTIONS)
            ->with('user:id,name,email')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit($limit)
            ->get();
    }

    public function deleteLeadMessage(Lead $lead, Activity $activity): void
    {
        $belongsToLead = $activity->activitable_type === $lead->getMorphClass()
            && (int) $activity->activitable_id === (int) $lead->getKey()
            && in_array($activity->action, Activity::MESSAGE_ACTIONS, true);

        if (! $belongsToLead) {
            throw (new ModelNotFoundException)->setModel(Activity::class, [$activity->getKey()]);
        }

        $activity->delete();
    }

    public function getTimeline(Model $activitable, int $limit = 50): Collection
    {
        return Activity::query()
            ->where('activitable_type', $activitable->getMorphClass())
            ->where('activitable_id', $activitable->getKey())
            ->with('user:id,name,email')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit($limit)
            ->get();
    }
}
