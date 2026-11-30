<?php

namespace App\Modules\Notifications\Notifications;

use App\Modules\Pipeline\Models\Deal;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Queue\SerializesModels;

class DealClosingAssignedNotification extends Notification implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly Deal $deal,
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
        $this->deal->loadMissing(['pipelineStage']);

        return (new MailMessage)
            ->subject('Deal Assigned for Closing: ' . $this->deal->title)
            ->line('A deal has been assigned to you for closing: ' . $this->deal->title)
            ->line('Amount: ' . number_format((float) $this->deal->amount, 2) . ' ' . ($this->deal->currency ?? 'INR'))
            ->line('Stage: ' . ($this->deal->pipelineStage?->name ?? 'Open'))
            ->action('View Deal', url('/deals/' . $this->deal->id));
    }

    /**
     * @return array<string, mixed>
     */
    public function toDatabase(object $notifiable): array
    {
        return [
            'category' => 'scheduler',
            'title' => 'Deal Assigned for Closing',
            'message' => "Deal \"{$this->deal->title}\" was assigned to you for closing.",
            'deal_id' => $this->deal->id,
            'organization_id' => $this->deal->organization_id,
            'url' => '/deals/' . $this->deal->id,
        ];
    }
}
