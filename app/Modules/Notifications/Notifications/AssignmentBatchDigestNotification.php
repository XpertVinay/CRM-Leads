<?php

namespace App\Modules\Notifications\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AssignmentBatchDigestNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * @param  array<int, int>  $leadIds
     * @param  array<int, int>  $dealIds
     */
    public function __construct(
        public readonly int $organizationId,
        public readonly int $leadCount,
        public readonly int $dealCount,
        public readonly array $leadIds = [],
        public readonly array $dealIds = [],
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
        $parts = [];
        if ($this->leadCount > 0) {
            $parts[] = "{$this->leadCount} lead(s)";
        }
        if ($this->dealCount > 0) {
            $parts[] = "{$this->dealCount} deal(s)";
        }

        $summary = implode(' and ', $parts);

        return (new MailMessage)
            ->subject("Round-Robin Assignment Digest: {$summary} assigned to you")
            ->line("The round-robin scheduler assigned {$summary} to you in the latest batch.")
            ->line('Individual item notifications have been added to your in-app notification center.')
            ->action('Open Leads Inbox', url('/leads'));
    }

    /**
     * @return array<string, mixed>
     */
    public function toDatabase(object $notifiable): array
    {
        $parts = [];
        if ($this->leadCount > 0) {
            $parts[] = "{$this->leadCount} lead(s)";
        }
        if ($this->dealCount > 0) {
            $parts[] = "{$this->dealCount} deal(s)";
        }

        return [
            'category' => 'scheduler',
            'title' => 'Round-Robin Assignment Digest',
            'message' => 'Assigned ' . implode(' and ', $parts) . ' to you in the latest scheduler batch.',
            'lead_count' => $this->leadCount,
            'deal_count' => $this->dealCount,
            'lead_ids' => $this->leadIds,
            'deal_ids' => $this->dealIds,
            'organization_id' => $this->organizationId,
            'url' => $this->leadCount > 0 ? '/leads' : '/deals',
        ];
    }
}
