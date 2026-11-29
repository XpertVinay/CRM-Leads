<?php

namespace App\Modules\Pipeline\Models;

use App\Models\User;
use App\Modules\Tenancy\Traits\BelongsToOrganization;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Activity extends Model
{
    use BelongsToOrganization;

    public const ACTIONS = [
        'note', 'call', 'email', 'meeting', 'whatsapp', 'message',
        'status_change', 'stage_change', 'assignment',
    ];

    public const MESSAGE_ACTIONS = [
        'message', 'whatsapp', 'note',
    ];

    /**
     * @var array<string, string>
     */
    public const MESSAGE_CHANNELS = [
        'whatsapp' => 'WhatsApp',
        'call' => 'Phone Call',
        'email' => 'Email',
        'meeting' => 'Meeting',
        'other' => 'Other',
    ];

    /**
     * @var array<string, string>
     */
    public const BRIEF_TYPES = [
        'lead_progress' => 'Lead Progress',
        'deal_closure' => 'Deal Closure',
        'whatsapp_discussion' => 'WhatsApp Discussion',
        'general' => 'General Note',
    ];

    protected $fillable = [
        'organization_id',
        'user_id',
        'activitable_type',
        'activitable_id',
        'action',
        'description',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'metadata' => 'array',
        ];
    }

    public function activitable(): MorphTo
    {
        return $this->morphTo();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
