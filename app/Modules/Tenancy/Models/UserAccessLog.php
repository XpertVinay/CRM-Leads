<?php

namespace App\Modules\Tenancy\Models;

use App\Models\Organization;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserAccessLog extends Model
{
    public $timestamps = false;

    public const EVENT_TYPES = [
        'login',
        'login_failed',
        'logout',
        'api_access',
        'session_activity',
    ];

    public const STATUSES = [
        'success',
        'failed',
        'blocked',
    ];

    public const DEVICE_TYPES = [
        'Desktop',
        'Mobile',
        'Tablet',
        'API Client',
        'Bot',
    ];

    public const IDENTIFIER_TYPES = [
        'email',
        'session_id',
        'api_token',
        'device_fingerprint',
        'ip_hash',
        'user_id',
    ];

    protected $table = 'user_access_logs';

    protected $fillable = [
        'user_id',
        'organization_id',
        'user_name',
        'user_email',
        'user_role',
        'event_type',
        'auth_method',
        'status',
        'request_path',
        'ip_address',
        'country',
        'country_code',
        'region',
        'city',
        'latitude',
        'longitude',
        'timezone',
        'device_type',
        'os',
        'browser',
        'user_agent',
        'identifier_type',
        'identifier_value',
        'session_id',
        'device_fingerprint',
        'ip_hash',
        'metadata',
        'accessed_at',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
            'metadata' => 'array',
            'accessed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class, 'organization_id');
    }
}
