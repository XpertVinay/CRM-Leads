<?php

namespace App\Modules\Notifications\Notifications;

use App\Modules\Pipeline\Models\Deal;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Queue\SerializesModels;

class DealClosingReminderNotification extends Notification implements ShouldQueue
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
        $closeDate = $this->deal->expected_close_date?->format('d M Y') ?? 'Upcoming';

        return (new MailMessage)
            ->subject('Deal Closing Reminder: ' . $this->deal->title)
            ->line("Deal \"{$this->deal->title}\" is approaching its expected close date ({$closeDate}).")
            ->line('Amount: ' . number_format((float) $this->deal->amount, 2) . ' ' . ($this->deal->currency ?? 'INR'))
            ->action('Open Deal', url('/deals/' . $this->deal->id));
    }

    /**
     * @return array<string, mixed>
     */
    public function toDatabase(object $notifiable): array
    {
        $closeDate = $this->deal->expected_close_date?->format('d M Y') ?? 'soon';

        return [
            'category' => 'scheduler',
            'title' => 'Deal Closing Soon',
            'message' => "Deal \"{$this->deal->title}\" is expected to close on {$closeDate}.",
            'deal_id' => $this->deal->id,
            'organization_id' => $this->deal->organization_id,
            'url' => '/deals/' . $this->deal->id,
        ];
    }
}
