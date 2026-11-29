<?php

namespace App\Modules\Invoicing\Models;

use App\Models\User;
use App\Modules\Pipeline\Models\Account;
use App\Modules\Pipeline\Models\Contact;
use App\Modules\Pipeline\Models\Deal;
use App\Modules\Subscriptions\Models\Subscription;
use App\Modules\Tenancy\Traits\BelongsToOrganization;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Invoice extends Model
{
    use BelongsToOrganization, HasFactory;

    public const TYPES = ['subscription', 'client'];

    public const STATUSES = ['draft', 'issued', 'paid', 'overdue', 'void'];

    protected $fillable = [
        'organization_id',
        'subscription_id',
        'deal_id',
        'account_id',
        'contact_id',
        'created_by_user_id',
        'invoice_number',
        'invoice_type',
        'status',
        'issue_date',
        'due_date',
        'paid_at',
        'currency',
        'subtotal_paise',
        'discount_paise',
        'tax_label',
        'tax_rate_percent',
        'tax_amount_paise',
        'total_paise',
        'gst_number',
        'seller_name',
        'seller_email',
        'buyer_name',
        'buyer_email',
        'payment_reference',
        'line_items',
        'notes',
        'metadata',
        'overdue_alert_sent_at',
        'last_notified_at',
    ];

    protected function casts(): array
    {
        return [
            'issue_date' => 'date',
            'due_date' => 'date',
            'paid_at' => 'datetime',
            'subtotal_paise' => 'integer',
            'discount_paise' => 'integer',
            'tax_rate_percent' => 'float',
            'tax_amount_paise' => 'integer',
            'total_paise' => 'integer',
            'line_items' => 'array',
            'metadata' => 'array',
            'overdue_alert_sent_at' => 'datetime',
            'last_notified_at' => 'datetime',
        ];
    }

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class, 'subscription_id');
    }

    public function deal(): BelongsTo
    {
        return $this->belongsTo(Deal::class, 'deal_id');
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'account_id');
    }

    public function contact(): BelongsTo
    {
        return $this->belongsTo(Contact::class, 'contact_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    public function scopePaid(Builder $query): Builder
    {
        return $query->where('status', 'paid');
    }

    public function scopeOutstanding(Builder $query): Builder
    {
        return $query->whereIn('status', ['issued', 'overdue']);
    }

    public function scopeOverdue(Builder $query): Builder
    {
        return $query->where(function (Builder $q): void {
            $q->where('status', 'overdue')
                ->orWhere(function (Builder $sub): void {
                    $sub->where('status', 'issued')
                        ->whereNotNull('due_date')
                        ->whereDate('due_date', '<', now('UTC')->toDateString());
                });
        });
    }

    public function formatAmount(int $paise): string
    {
        $currency = strtoupper((string) ($this->currency ?: 'INR'));
        $symbol = match ($currency) {
            'INR' => '₹',
            'USD' => '$',
            'EUR' => '€',
            'GBP' => '£',
            default => $currency . ' ',
        };

        return $symbol . number_format($paise / 100, $paise % 100 === 0 ? 2 : 2);
    }

    public function formattedTotal(): string
    {
        return $this->formatAmount((int) $this->total_paise);
    }

    public function formattedSubtotal(): string
    {
        return $this->formatAmount((int) $this->subtotal_paise);
    }

    public function formattedDiscount(): string
    {
        return $this->formatAmount((int) $this->discount_paise);
    }

    public function formattedTax(): string
    {
        return $this->formatAmount((int) $this->tax_amount_paise);
    }

    public function isPaid(): bool
    {
        return $this->status === 'paid';
    }

    public function isOverdue(): bool
    {
        if ($this->status === 'overdue') {
            return true;
        }

        return $this->status === 'issued'
            && $this->due_date !== null
            && $this->due_date->isBefore(now('UTC')->startOfDay());
    }
}
