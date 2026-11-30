<?php

namespace App\Modules\Scheduler\Models;

use App\Models\Organization;
use App\Modules\Tenancy\Traits\BelongsToOrganization;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SchedulerConfig extends Model
{
    use BelongsToOrganization;

    public const DEFAULT_ELIGIBLE_ROLES = ['sales_rep', 'sales_manager'];

    protected $fillable = [
        'organization_id',
        'is_enabled',
        'assign_leads',
        'assign_deals',
        'assign_closing_stage_deals',
        'deal_closing_alert_enabled',
        'deal_closing_window_hours',
        'eligible_roles',
        'batch_size',
        'max_assignments_per_run',
        'digest_threshold',
        'mail_rate_limit_per_minute',
        'lead_rr_cursor_user_id',
        'deal_rr_cursor_user_id',
        'last_run_at',
    ];

    protected function casts(): array
    {
        return [
            'is_enabled' => 'boolean',
            'assign_leads' => 'boolean',
            'assign_deals' => 'boolean',
            'assign_closing_stage_deals' => 'boolean',
            'deal_closing_alert_enabled' => 'boolean',
            'deal_closing_window_hours' => 'integer',
            'eligible_roles' => 'array',
            'batch_size' => 'integer',
            'max_assignments_per_run' => 'integer',
            'digest_threshold' => 'integer',
            'mail_rate_limit_per_minute' => 'integer',
            'lead_rr_cursor_user_id' => 'integer',
            'deal_rr_cursor_user_id' => 'integer',
            'last_run_at' => 'datetime',
        ];
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class, 'organization_id');
    }

    /**
     * @return array<int, string>
     */
    public function resolvedEligibleRoles(): array
    {
        $roles = is_array($this->eligible_roles) && $this->eligible_roles !== []
            ? $this->eligible_roles
            : self::DEFAULT_ELIGIBLE_ROLES;

        return array_values(array_diff($roles, ['read_only']));
    }

    public static function forOrganization(Organization|int $organization): self
    {
        $organizationId = $organization instanceof Organization ? (int) $organization->id : $organization;

        return static::withoutGlobalScopes()->firstOrCreate(
            ['organization_id' => $organizationId],
            [
                'is_enabled' => false,
                'assign_leads' => true,
                'assign_deals' => true,
                'assign_closing_stage_deals' => false,
                'deal_closing_alert_enabled' => true,
                'deal_closing_window_hours' => 48,
                'eligible_roles' => self::DEFAULT_ELIGIBLE_ROLES,
                'batch_size' => (int) config('scheduler.default_batch_size', 100),
                'max_assignments_per_run' => (int) config('scheduler.default_max_assignments_per_run', 1000),
                'digest_threshold' => (int) config('scheduler.default_digest_threshold', 3),
                'mail_rate_limit_per_minute' => (int) config('scheduler.rate_limit_per_minute', 60),
            ],
        );
    }
}
