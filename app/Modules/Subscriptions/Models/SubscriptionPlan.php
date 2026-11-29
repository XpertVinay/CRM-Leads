<?php

namespace App\Modules\Subscriptions\Models;

use Database\Seeders\SubscriptionPlanSeeder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class SubscriptionPlan extends Model
{
    public const CACHE_KEY_ACTIVE = 'subscription_plans.active.v2';

    protected $fillable = [
        'code',
        'name',
        'description',
        'price_paise',
        'currency',
        'billing_interval',
        'lead_limit',
        'user_limit',
        'campaign_limit',
        'tracking_link_limit',
        'allow_csv_export',
        'is_free',
        'badge_text',
        'extra_user_price_paise',
        'features',
        'razorpay_plan_id',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'price_paise' => 'integer',
            'lead_limit' => 'integer',
            'user_limit' => 'integer',
            'campaign_limit' => 'integer',
            'tracking_link_limit' => 'integer',
            'allow_csv_export' => 'boolean',
            'is_free' => 'boolean',
            'extra_user_price_paise' => 'integer',
            'features' => 'array',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saved(function (): void {
            static::flushCache();
        });

        static::deleted(function (): void {
            static::flushCache();
        });
    }

    public static function flushCache(): void
    {
        Cache::forget('subscription_plans.active');
        Cache::forget(self::CACHE_KEY_ACTIVE);
    }

    /**
     * @return Collection<int, self>
     */
    public static function activeCached(): Collection
    {
        if (! Schema::hasTable('subscription_plans')) {
            return new Collection();
        }

        $cached = Cache::get(self::CACHE_KEY_ACTIVE);
        if ($cached instanceof Collection && $cached->isNotEmpty()) {
            return $cached;
        }

        $plans = static::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        if (! app()->runningUnitTests()) {
            $seeded = false;
            if ($plans->isEmpty()) {
                (new SubscriptionPlanSeeder())->run();
                $seeded = true;
            } elseif (static::query()->where('code', 'freemium')->doesntExist()) {
                SubscriptionPlanSeeder::ensureFreemiumPlanExists();
                $seeded = true;
            }

            if ($seeded) {
                $plans = static::query()
                    ->where('is_active', true)
                    ->orderBy('sort_order')
                    ->orderBy('id')
                    ->get();
            }
        }

        if ($plans->isNotEmpty()) {
            Cache::put(self::CACHE_KEY_ACTIVE, $plans, 3600);
        }

        return $plans;
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class, 'subscription_plan_id');
    }

    public function priceInRupees(): float
    {
        return $this->price_paise / 100;
    }

    public function isFree(): bool
    {
        return (bool) $this->is_free || (int) $this->price_paise === 0;
    }

    public function formattedPrice(): string
    {
        if ((int) $this->price_paise === 0) {
            $symbol = $this->currency === 'INR' ? '₹' : $this->currency . ' ';

            return $symbol . '0';
        }

        $symbol = $this->currency === 'INR' ? '₹' : $this->currency . ' ';

        return $symbol . number_format((int) round($this->price_paise / 100));
    }

    public function formattedExtraUserPrice(): string
    {
        $symbol = $this->currency === 'INR' ? '₹' : $this->currency . ' ';

        return $symbol . number_format((int) round($this->extra_user_price_paise / 100));
    }
}
