<?php

namespace App\Modules\FollowUps\Services;

use App\Models\Organization;
use App\Models\User;
use App\Modules\FollowUps\Models\FollowUp;
use App\Modules\Leads\Models\Lead;
use App\Modules\Notifications\Notifications\FollowUpAlertNotification;
use App\Modules\Pipeline\Models\Activity;
use App\Modules\Tenancy\Scopes\OrganizationScope;
use App\Modules\Tracking\Models\BackgroundJobRun;
use Illuminate\Support\Collection;

class FollowUpAlertService
{
    /**
     * Scan pending follow-ups for due-soon and overdue reminders and notify assignees idempotently.
     *
     * @return array{processed: int, due_alerts: int, overdue_alerts: int, alerts_sent: int}
     */
    public function processAlerts(
        ?int $organizationId = null,
        int $dueWindowMinutes = 60,
        ?BackgroundJobRun $jobRun = null,
    ): array {
        $processedIds = [];
        $dueAlerts = 0;
        $overdueAlerts = 0;
        $alertsSent = 0;

        $dueQuery = FollowUp::withoutGlobalScope(OrganizationScope::class)
            ->with(['lead', 'assignedUser', 'organization'])
            ->needsDueAlert($dueWindowMinutes);

        if ($organizationId !== null) {
            $dueQuery->where('organization_id', $organizationId);
        }

        $dueQuery->chunkById(100, function (Collection $items) use (&$processedIds, &$dueAlerts, &$alertsSent, $jobRun): void {
            foreach ($items as $followUp) {
                $processedIds[$followUp->id] = true;
                $sent = $this->dispatchAlert($followUp, 'due_soon', $jobRun);
                if ($sent > 0) {
                    $dueAlerts++;
                    $alertsSent += $sent;
                }
            }
        });

        $overdueQuery = FollowUp::withoutGlobalScope(OrganizationScope::class)
            ->with(['lead', 'assignedUser', 'organization'])
            ->needsOverdueAlert();

        if ($organizationId !== null) {
            $overdueQuery->where('organization_id', $organizationId);
        }

        $overdueQuery->chunkById(100, function (Collection $items) use (&$processedIds, &$overdueAlerts, &$alertsSent, $jobRun): void {
            foreach ($items as $followUp) {
                $processedIds[$followUp->id] = true;
                $sent = $this->dispatchAlert($followUp, 'overdue', $jobRun);
                if ($sent > 0) {
                    $overdueAlerts++;
                    $alertsSent += $sent;
                }
            }
        });

        return [
            'processed' => count($processedIds),
            'due_alerts' => $dueAlerts,
            'overdue_alerts' => $overdueAlerts,
            'alerts_sent' => $alertsSent,
        ];
    }

    public function sendReminderForFollowUp(
        FollowUp $followUp,
        string $alertKind = 'manual',
        ?BackgroundJobRun $jobRun = null,
    ): int {
        $followUp->loadMissing(['lead', 'assignedUser', 'organization']);

        if ($followUp->status !== 'pending') {
            return 0;
        }

        return $this->dispatchAlert($followUp, $alertKind, $jobRun);
    }

    private function dispatchAlert(
        FollowUp $followUp,
        string $alertKind,
        ?BackgroundJobRun $jobRun = null,
    ): int {
        $recipients = $this->resolveRecipients($followUp);

        if ($recipients->isEmpty()) {
            return 0;
        }

        foreach ($recipients as $recipient) {
            $recipient->notify(new FollowUpAlertNotification($followUp, $alertKind));
        }

        $now = now('UTC');
        $updates = [
            'last_alerted_at' => $now,
            'alert_count' => (int) $followUp->alert_count + 1,
        ];

        if ($jobRun instanceof BackgroundJobRun) {
            $updates['last_job_run_id'] = $jobRun->id;
        }

        if ($alertKind === 'due_soon' && $followUp->due_alert_sent_at === null) {
            $updates['due_alert_sent_at'] = $now;
        }

        if ($alertKind === 'overdue' && $followUp->overdue_alert_sent_at === null) {
            $updates['overdue_alert_sent_at'] = $now;
        }

        FollowUp::withoutGlobalScope(OrganizationScope::class)
            ->whereKey($followUp->id)
            ->update($updates);

        $leadName = $followUp->lead?->fullName() ?: ('Lead #' . $followUp->lead_id);
        Activity::create([
            'organization_id' => (int) $followUp->organization_id,
            'user_id' => $followUp->assigned_user_id ?? $followUp->created_by_user_id,
            'activitable_type' => Lead::class,
            'activitable_id' => (int) $followUp->lead_id,
            'action' => 'follow_up_alert_sent',
            'description' => sprintf(
                'Dispatched %s alert for %s follow-up (%s) to %d recipient(s).',
                $alertKind,
                $followUp->type,
                $leadName,
                $recipients->count(),
            ),
            'metadata' => [
                'follow_up_id' => $followUp->id,
                'alert_kind' => $alertKind,
                'job_run_id' => $jobRun?->id,
                'recipients' => $recipients->pluck('id')->all(),
            ],
        ]);

        return $recipients->count();
    }

    /**
     * @return Collection<int, User>
     */
    private function resolveRecipients(FollowUp $followUp): Collection
    {
        if ($followUp->assignedUser instanceof User) {
            return collect([$followUp->assignedUser]);
        }

        $org = $followUp->organization ?? Organization::query()->find($followUp->organization_id);
        if (! $org instanceof Organization) {
            return collect();
        }

        return $org->users()
            ->wherePivot('role', 'org_admin')
            ->get();
    }
}
