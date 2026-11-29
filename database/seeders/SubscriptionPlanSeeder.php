<?php

namespace Database\Seeders;

use App\Modules\Subscriptions\Models\Coupon;
use App\Modules\Subscriptions\Models\SubscriptionPlan;
use Illuminate\Database\Seeder;

class SubscriptionPlanSeeder extends Seeder
{
    /**
     * @return array<string, mixed>
     */
    public static function freemiumDefinition(): array
    {
        return [
            'code' => 'freemium',
            'name' => 'Freemium Plan',
            'description' => 'Start free with zero card required—qualify leads, run your pipeline, and see ad-to-WhatsApp ROI before upgrading.',
            'price_paise' => 0,
            'currency' => 'INR',
            'billing_interval' => 'month',
            'lead_limit' => 10,
            'user_limit' => 1,
            'campaign_limit' => 1,
            'tracking_link_limit' => 2,
            'allow_csv_export' => false,
            'is_free' => true,
            'badge_text' => 'Free Forever',
            'extra_user_price_paise' => 0,
            'features' => [
                'Up to 10 qualified leads/mo (+ earn bonus leads via onboarding & B2B referrals)',
                '1 Org Admin seat · 1 active campaign · 2 ad tracking links',
                'Full B2B & B2C pipeline, follow-ups & Day-1 WhatsApp handoff (₹0 API fee)',
                '80% & 100% owner quota alerts with automatic pause protection',
                '₹0 forever · No payment card or Razorpay mandate needed to start',
            ],
            'is_active' => true,
            'sort_order' => 0,
        ];
    }

    public static function ensureFreemiumPlanExists(): void
    {
        if (SubscriptionPlan::query()->where('code', 'freemium')->exists()) {
            return;
        }

        SubscriptionPlan::query()->create(self::freemiumDefinition());
        SubscriptionPlan::flushCache();
    }

    public function run(): void
    {
        $plans = [
            self::freemiumDefinition(),
            [
                'code' => 'starter',
                'name' => 'Starter Plan',
                'description' => 'For founder-led or 2-person teams closing high-intent, consultative B2B & B2C enquiries.',
                'price_paise' => 249900,
                'currency' => 'INR',
                'billing_interval' => 'month',
                'lead_limit' => 25,
                'user_limit' => 2,
                'campaign_limit' => null,
                'tracking_link_limit' => null,
                'allow_csv_export' => true,
                'is_free' => false,
                'badge_text' => null,
                'extra_user_price_paise' => 90000,
                'features' => [
                    'Full B2B & B2C pipeline, unlimited campaigns/links & CSV exports',
                    'Ad tracking links & qualification forms (Instagram, Google, Justdial, IndiaMART)',
                    'Day-1 WhatsApp lead handoff (₹0 API fee), Email & Click-to-Call logs',
                    '80% & 100% owner alerts with auto-pause at 25-lead cap',
                    'Admin-approved top-ups (₹200–₹450/lead by vertical) or upgrade anytime',
                ],
                'is_active' => true,
                'sort_order' => 1,
            ],
            [
                'code' => 'gold',
                'name' => 'Gold Plan',
                'description' => 'For active 3–5 person sales teams handling steadier qualified enquiries with ~25% lower top-up rates.',
                'price_paise' => 499900,
                'currency' => 'INR',
                'billing_interval' => 'month',
                'lead_limit' => 75,
                'user_limit' => 5,
                'campaign_limit' => null,
                'tracking_link_limit' => null,
                'allow_csv_export' => true,
                'is_free' => false,
                'badge_text' => 'Best Value',
                'extra_user_price_paise' => 70000,
                'features' => [
                    'Everything in Starter with 75 qualified leads/mo & 5 seats',
                    '~25% lower extra-lead & extra-seat rates across all industries',
                    'Shared WhatsApp templates & team conversion reports',
                    'Priority 80%/100% quota alerts & instant top-up controls',
                    'Priority onboarding & dedicated support',
                ],
                'is_active' => true,
                'sort_order' => 2,
            ],
        ];

        foreach ($plans as $plan) {
            SubscriptionPlan::query()->updateOrCreate(
                ['code' => $plan['code']],
                $plan,
            );
        }

        SubscriptionPlan::flushCache();

        Coupon::query()->updateOrCreate(
            ['code' => 'WELCOME20'],
            [
                'description' => '20% off your first billing cycle on Starter or Gold.',
                'discount_type' => 'percentage',
                'discount_value' => 20,
                'max_discount_paise' => null,
                'valid_from' => now()->subDay(),
                'valid_until' => now()->addYear(),
                'max_redemptions' => null,
                'applicable_plan_codes' => ['starter', 'gold'],
                'is_active' => true,
            ],
        );
    }
}
