<?php

namespace App\Modules\Subscriptions\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class PlatformBillingSetting extends Model
{
    public const CACHE_KEY_CURRENT = 'platform_billing_settings.current';

    protected $fillable = [
        'brand_name',
        'domain',
        'legal_entity_name',
        'support_email',
        'support_hours',
        'gst_enabled',
        'gst_number',
        'gst_rate_percent',
        'tax_label',
        'tax_note',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'gst_enabled' => 'boolean',
            'gst_rate_percent' => 'float',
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
        Cache::forget(self::CACHE_KEY_CURRENT);
    }

    public static function current(): self
    {
        if (!Schema::hasTable('platform_billing_settings')) {
            return new self(self::defaults());
        }

        $cached = Cache::get(self::CACHE_KEY_CURRENT);
        if ($cached instanceof self) {
            return $cached;
        }

        $record = static::query()->orderBy('id')->first();
        if (!$record instanceof self) {
            $record = static::query()->create(self::defaults());
        }

        Cache::put(self::CACHE_KEY_CURRENT, $record, 3600);

        return $record;
    }

    /**
     * @return array<string, mixed>
     */
    public static function defaults(): array
    {
        return [
            'brand_name' => (string) config('relxcrm.brand.name', 'RELXCRM'),
            'domain' => (string) config('relxcrm.brand.domain', 'relxcrm.com'),
            'legal_entity_name' => (string) config('relxcrm.brand.legal_entity', 'Businzo Technologies (Partnership)'),
            'support_email' => (string) config('relxcrm.support.email', 'support@relxcrm.com'),
            'support_hours' => (string) config('relxcrm.support.hours', 'Mon–Sat, 10:00 AM – 7:00 PM IST'),
            'gst_enabled' => false,
            'gst_number' => null,
            'gst_rate_percent' => 0.0,
            'tax_label' => 'GST',
            'tax_note' => 'No GST charged currently (Businzo Technologies is a GST-unregistered partnership firm below the GST registration threshold).',
        ];
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function effectiveTaxRate(): float
    {
        if (!$this->gst_enabled) {
            return 0.0;
        }

        return max(0.0, (float) $this->gst_rate_percent);
    }
}
