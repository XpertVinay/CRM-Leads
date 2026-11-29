<?php

namespace App\Modules\Subscriptions\Notifications;

use App\Models\Organization;
use App\Modules\Subscriptions\Models\SubscriptionPlan;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class QuotaAlertNotification extends Notification
{
    use Queueable;

    public function __construct(
        private readonly Organization $organization,
        private readonly SubscriptionPlan $plan,
        private readonly int $thresholdPercent,
        private readonly int $leadsUsed,
        private readonly int $leadLimit,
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
        $isFull = $this->thresholdPercent >= 100;
        $subject = $isFull
            ? "[{$this->organization->name}] Monthly Lead Cap Reached (100%) — Lead Capture Paused"
            : "[{$this->organization->name}] 80% Monthly Lead Quota Used ({$this->leadsUsed}/{$this->leadLimit})";

        $line1 = $isFull
            ? "Your organization ({$this->organization->name}) has reached 100% of its monthly lead quota ({$this->leadsUsed}/{$this->leadLimit}) on the {$this->plan->name}."
            : "Your organization ({$this->organization->name}) has used {$this->leadsUsed} of {$this->leadLimit} monthly leads ({$this->thresholdPercent}%) on the {$this->plan->name}.";

        $line2 = $isFull
            ? 'New lead capture has paused automatically to protect you from surprise bills. Upgrade your plan or earn bonus lead credits to resume immediately.'
            : 'Consider upgrading to Starter or Gold (or earning bonus referral/profile credits) before new lead capture pauses at 100%.';

        return (new MailMessage)
            ->subject($subject)
            ->line($line1)
            ->line($line2)
            ->action('Manage Plan & Quota', url('/subscription'));
    }

    /**
     * @return array<string, mixed>
     */
    public function toDatabase(object $notifiable): array
    {
        $isFull = $this->thresholdPercent >= 100;

        return [
            'event' => $isFull ? 'quota_100_reached' : 'quota_80_warning',
            'title' => $isFull
                ? '100% Lead Quota Reached — Capture Paused'
                : '80% Monthly Lead Quota Used',
            'message' => $isFull
                ? "You have reached {$this->leadsUsed}/{$this->leadLimit} leads this month on {$this->plan->name}. Upgrade to continue capturing leads."
                : "You have used {$this->leadsUsed}/{$this->leadLimit} leads this month on {$this->plan->name}.",
            'organization_id' => $this->organization->id,
            'plan_code' => $this->plan->code,
            'threshold_percent' => $this->thresholdPercent,
            'leads_used' => $this->leadsUsed,
            'lead_limit' => $this->leadLimit,
            'action_url' => route('subscription.index'),
        ];
    }
}
