<?php

namespace App\Modules\Growth\Models;

use App\Models\Organization;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductFeedback extends Model
{
    public const CATEGORIES = [
        'feature_request',
        'integration',
        'workflow',
        'ux',
    ];

    protected $table = 'product_feedback';

    protected $fillable = [
        'organization_id',
        'user_id',
        'category',
        'requested_channel',
        'rating',
        'message',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'rating' => 'integer',
        ];
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class, 'organization_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
