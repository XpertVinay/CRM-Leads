<?php

namespace App\Modules\Tracking\Models;

use App\Models\Organization;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BackgroundJobRun extends Model
{
    use HasFactory;

    public const STATUSES = ['queued', 'running', 'completed', 'failed'];

    protected $fillable = [
        'organization_id',
        'triggered_by_user_id',
        'job_name',
        'job_class',
        'queue',
        'status',
        'records_processed',
        'alerts_sent',
        'invoices_generated',
        'summary',
        'error_message',
        'started_at',
        'finished_at',
        'duration_ms',
    ];

    protected function casts(): array
    {
        return [
            'records_processed' => 'integer',
            'alerts_sent' => 'integer',
            'invoices_generated' => 'integer',
            'summary' => 'array',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
            'duration_ms' => 'integer',
        ];
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class, 'organization_id');
    }

    public function triggeredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'triggered_by_user_id');
    }

    public function scopeForOrganization(Builder $query, int $organizationId): Builder
    {
        return $query->where('organization_id', $organizationId);
    }
}
