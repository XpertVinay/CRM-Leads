<?php

namespace App\Modules\Notifications\Notifications;

use App\Modules\FollowUps\Models\FollowUp;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Queue\SerializesModels;

class FollowUpAlertNotification extends Notification implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly FollowUp $followUp,
        public readonly string $alertKind = 'due_soon',
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $this->followUp->loadMissing(['lead', 'organization']);

        $leadName = $this->followUp->lead?->fullName() ?: ('Lead #' . $this->followUp->lead_id);
        $timezone = $this->followUp->organization?->timezone ?? 'UTC';
        $dueText = $this->followUp->due_at
            ? $this->followUp->due_at->copy()->timezone($timezone)->format('d M Y, h:i A T')
            : 'N/A';

        $subjectPrefix = match ($this->alertKind) {
            'overdue' => 'Overdue Follow-up Alert',
            'manual' => 'Follow-up Reminder',
            default => 'Upcoming Follow-up Alert',
        };

        $mail = (new MailMessage)
            ->subject("{$subjectPrefix}: {$leadName} ({$this->followUp->type})")
            ->line($this->buildMessage($leadName, $dueText))
            ->line('Type: ' . ucfirst((string) $this->followUp->type) . ' | Due: ' . $dueText);

        if (! empty($this->followUp->notes)) {
            $mail->line('Notes: ' . $this->followUp->notes);
        }

        return $mail->action('Open Follow-ups', url('/follow-ups'));
    }

    /**
     * @return array<string, mixed>
     */
    public function toDatabase(object $notifiable): array
    {
        $this->followUp->loadMissing(['lead', 'organization']);

        $leadName = $this->followUp->lead?->fullName() ?: ('Lead #' . $this->followUp->lead_id);
        $timezone = $this->followUp->organization?->timezone ?? 'UTC';
        $dueText = $this->followUp->due_at
            ? $this->followUp->due_at->copy()->timezone($timezone)->format('d M Y, h:i A')
            : 'N/A';

        $title = match ($this->alertKind) {
            'overdue' => 'Overdue Follow-up Alert',
            'manual' => 'Follow-up Reminder',
            default => 'Follow-up Due Soon',
        };

        return [
            'category' => 'follow_up',
            'alert_kind' => $this->alertKind,
            'title' => $title,
            'message' => $this->buildMessage($leadName, $dueText),
            'follow_up_id' => $this->followUp->id,
            'lead_id' => $this->followUp->lead_id,
            'organization_id' => $this->followUp->organization_id,
            'due_at' => $this->followUp->due_at?->toIso8601String(),
            'url' => '/follow-ups',
            'action_url' => '/follow-ups',
        ];
    }

    private function buildMessage(string $leadName, string $dueText): string
    {
        return match ($this->alertKind) {
            'overdue' => "Follow-up ({$this->followUp->type}) for {$leadName} is overdue (was due {$dueText}).",
            'manual' => "Reminder: {$this->followUp->type} follow-up for {$leadName} is scheduled for {$dueText}.",
            default => "Upcoming {$this->followUp->type} follow-up for {$leadName} is due at {$dueText}.",
        };
    }
}
