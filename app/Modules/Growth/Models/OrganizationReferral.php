<?php

namespace App\Modules\Growth\Models;

use App\Models\Organization;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrganizationReferral extends Model
{
    public const STATUS_REGISTERED = 'registered';
    public const STATUS_QUALIFIED_PAID = 'qualified_paid';
    public const STATUS_REWARDED = 'rewarded';

    protected $fillable = [
        'referrer_organization_id',
        'referred_organization_id',
        'referrer_user_id',
        'referral_code_used',
        'status',
        'bonus_leads_awarded',
        'credit_paise_awarded',
        'qualified_at',
        'rewarded_at',
    ];

    protected function casts(): array
    {
        return [
            'bonus_leads_awarded' => 'integer',
            'credit_paise_awarded' => 'integer',
            'qualified_at' => 'datetime',
            'rewarded_at' => 'datetime',
        ];
    }

    public function referrerOrganization(): BelongsTo
    {
        return $this->belongsTo(Organization::class, 'referrer_organization_id');
    }

    public function referredOrganization(): BelongsTo
    {
        return $this->belongsTo(Organization::class, 'referred_organization_id');
    }

    public function referrerUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'referrer_user_id');
    }
}
