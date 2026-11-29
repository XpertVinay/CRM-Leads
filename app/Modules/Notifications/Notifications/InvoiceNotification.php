<?php

namespace App\Modules\Notifications\Notifications;

use App\Modules\Invoicing\Models\Invoice;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Queue\SerializesModels;

class InvoiceNotification extends Notification implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly Invoice $invoice,
        public readonly string $eventType = 'invoice_issued',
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
        $this->invoice->loadMissing('organization');
        $orgName = $this->invoice->organization?->name ?? 'Organization';
        $amount = $this->invoice->formattedTotal();
        $dueText = $this->invoice->due_date?->format('d M Y') ?? 'On receipt';

        $subject = match ($this->eventType) {
            'invoice_paid' => "Invoice Paid ({$this->invoice->invoice_number}) — {$amount}",
            'invoice_overdue' => "Overdue Invoice Alert ({$this->invoice->invoice_number}) — {$amount}",
            default => "Invoice Issued ({$this->invoice->invoice_number}) — {$amount}",
        };

        return (new MailMessage)
            ->subject($subject)
            ->line($this->buildMessage($orgName, $amount, $dueText))
            ->line("Invoice Number: {$this->invoice->invoice_number} | Status: " . strtoupper($this->invoice->status))
            ->action('View Invoice', url('/invoices/' . $this->invoice->id));
    }

    /**
     * @return array<string, mixed>
     */
    public function toDatabase(object $notifiable): array
    {
        $this->invoice->loadMissing('organization');
        $orgName = $this->invoice->organization?->name ?? 'Organization';
        $amount = $this->invoice->formattedTotal();
        $dueText = $this->invoice->due_date?->format('d M Y') ?? 'On receipt';

        $title = match ($this->eventType) {
            'invoice_paid' => 'Invoice Paid',
            'invoice_overdue' => 'Overdue Invoice Alert',
            default => 'Invoice Issued',
        };

        return [
            'category' => 'invoice',
            'event' => $this->eventType,
            'title' => $title,
            'message' => $this->buildMessage($orgName, $amount, $dueText),
            'invoice_id' => $this->invoice->id,
            'invoice_number' => $this->invoice->invoice_number,
            'invoice_type' => $this->invoice->invoice_type,
            'status' => $this->invoice->status,
            'total_paise' => $this->invoice->total_paise,
            'currency' => $this->invoice->currency,
            'organization_id' => $this->invoice->organization_id,
            'url' => '/invoices/' . $this->invoice->id,
            'action_url' => '/invoices/' . $this->invoice->id,
        ];
    }

    private function buildMessage(string $orgName, string $amount, string $dueText): string
    {
        return match ($this->eventType) {
            'invoice_paid' => "Invoice {$this->invoice->invoice_number} for {$orgName} ({$amount}) has been marked paid.",
            'invoice_overdue' => "Invoice {$this->invoice->invoice_number} for {$orgName} ({$amount}) is overdue (due {$dueText}).",
            default => "Invoice {$this->invoice->invoice_number} for {$orgName} ({$amount}) has been issued (due {$dueText}).",
        };
    }
}
