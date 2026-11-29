<?php

namespace App\Modules\Subscriptions\Models;

use App\Models\Organization;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrganizationQuotaAlert extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'organization_id',
        'period_key',
        'threshold_percent',
        'leads_count',
        'lead_limit',
        'sent_at',
    ];

    protected function casts(): array
    {
        return [
            'threshold_percent' => 'integer',
            'leads_count' => 'integer',
            'lead_limit' => 'integer',
            'sent_at' => 'datetime',
        ];
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class, 'organization_id');
    }
}
