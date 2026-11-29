<?php

namespace App\Modules\Subscriptions\Services;

use App\Modules\Subscriptions\Models\Coupon;
use App\Modules\Subscriptions\Models\CouponRedemption;
use App\Modules\Subscriptions\Models\SubscriptionPlan;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CouponService
{
    public function __construct(
        private readonly BillingTaxService $billingTaxService,
    ) {}

    /**
     * Validate a coupon code against a plan and compute the first-cycle charge.
     *
     * @return array{
     *     coupon: Coupon,
     *     base_amount_paise: int,
     *     discount_paise: int,
     *     discounted_amount_paise: int,
     *     gst_enabled: bool,
     *     gst_number: ?string,
     *     tax_label: string,
     *     tax_rate_percent: float,
     *     tax_amount_paise: int,
     *     initial_charge_paise: int,
     *     is_mandate_only: bool,
     *     tax_note: string,
     *     message: string
     * }
     */
    public function validateAndCalculate(string $rawCode, SubscriptionPlan $plan, ?int $organizationId = null): array
    {
        if ($plan->isFree()) {
            throw ValidationException::withMessages([
                'coupon_code' => ['Promo coupons apply to Starter and Gold plans—Freemium is already ₹0/month.'],
            ]);
        }

        $code = Str::upper(trim($rawCode));
        if ($code === '') {
            throw ValidationException::withMessages([
                'coupon_code' => ['Please enter a coupon code.'],
            ]);
        }

        $coupon = Coupon::query()->where('code', $code)->first();
        if (! $coupon instanceof Coupon || ! $coupon->is_active) {
            throw ValidationException::withMessages([
                'coupon_code' => ['The coupon code is invalid or inactive.'],
            ]);
        }

        $now = now();
        if ($coupon->valid_from !== null && $now->lt($coupon->valid_from)) {
            throw ValidationException::withMessages([
                'coupon_code' => ['This coupon is not active yet.'],
            ]);
        }

        if ($coupon->valid_until !== null && $now->gt($coupon->valid_until)) {
            throw ValidationException::withMessages([
                'coupon_code' => ['This coupon has expired.'],
            ]);
        }

        if ($coupon->max_redemptions !== null && $coupon->redemptions_count >= $coupon->max_redemptions) {
            throw ValidationException::withMessages([
                'coupon_code' => ['This coupon has reached its maximum redemption limit.'],
            ]);
        }

        $applicablePlans = $coupon->applicable_plan_codes;
        if (is_array($applicablePlans) && $applicablePlans !== [] && ! in_array($plan->code, $applicablePlans, true)) {
            throw ValidationException::withMessages([
                'coupon_code' => ["Coupon {$coupon->code} is not valid for the {$plan->name}."],
            ]);
        }

        if ($organizationId !== null) {
            $alreadyRedeemed = CouponRedemption::query()
                ->where('coupon_id', $coupon->id)
                ->where('organization_id', $organizationId)
                ->exists();

            if ($alreadyRedeemed) {
                throw ValidationException::withMessages([
                    'coupon_code' => ["Coupon {$coupon->code} has already been used by this organization."],
                ]);
            }
        }

        $baseAmountPaise = (int) $plan->price_paise;
        if ($coupon->discount_type === 'percentage') {
            $percent = min(100, max(0, (int) $coupon->discount_value));
            $discountPaise = (int) floor(($baseAmountPaise * $percent) / 100);
        } else {
            $discountPaise = (int) $coupon->discount_value;
        }

        if ($coupon->max_discount_paise !== null) {
            $discountPaise = min($discountPaise, (int) $coupon->max_discount_paise);
        }

        $discountPaise = min($baseAmountPaise, max(0, $discountPaise));
        $discountedAmountPaise = max(0, $baseAmountPaise - $discountPaise);

        // If coupon reduces first-cycle total to Rs 0, charge Rs 1 (100 paise) to authorize recurring mandate.
        $isMandateOnly = $discountedAmountPaise === 0;
        $taxBreakdown = $this->billingTaxService->calculateFromSubtotal($discountedAmountPaise, $isMandateOnly);
        $initialChargePaise = $taxBreakdown['total_paise'];

        $message = $isMandateOnly
            ? '100% discount applied! ₹1 will be charged to authorize your recurring mandate; future cycles will renew at the plan rate. You can cancel anytime.'
            : 'Coupon applied successfully.';

        return [
            'coupon' => $coupon,
            'base_amount_paise' => $baseAmountPaise,
            'discount_paise' => $discountPaise,
            'discounted_amount_paise' => $discountedAmountPaise,
            'gst_enabled' => $taxBreakdown['gst_enabled'],
            'gst_number' => $taxBreakdown['gst_number'],
            'tax_label' => $taxBreakdown['tax_label'],
            'tax_rate_percent' => $taxBreakdown['tax_rate_percent'],
            'tax_amount_paise' => $taxBreakdown['tax_amount_paise'],
            'initial_charge_paise' => $initialChargePaise,
            'is_mandate_only' => $isMandateOnly,
            'tax_note' => $taxBreakdown['tax_note'],
            'message' => $message,
        ];
    }

    /**
     * Return active, currently valid, non-exhausted coupons from the database.
     *
     * @return Collection<int, Coupon>
     */
    public function activeEligibleCoupons(): Collection
    {
        if (! Schema::hasTable('coupons')) {
            return new Collection();
        }

        $now = now();

        return Coupon::query()
            ->where('is_active', true)
            ->where(function ($query) use ($now): void {
                $query->whereNull('valid_from')->orWhere('valid_from', '<=', $now);
            })
            ->where(function ($query) use ($now): void {
                $query->whereNull('valid_until')->orWhere('valid_until', '>=', $now);
            })
            ->where(function ($query): void {
                $query->whereNull('max_redemptions')
                    ->orWhereColumn('redemptions_count', '<', 'max_redemptions');
            })
            ->orderBy('id')
            ->get();
    }

    /**
     * Select a promotional coupon from the database using round-robin over a randomized cycle order.
     */
    public function nextRoundRobinPromotionalCoupon(): ?Coupon
    {
        $coupons = $this->activeEligibleCoupons();
        if ($coupons->isEmpty()) {
            return null;
        }

        if ($coupons->count() === 1) {
            return $coupons->first();
        }

        $ids = $coupons->pluck('id')->map(static fn ($id): int => (int) $id)->values()->all();
        $signature = sha1(implode(',', $ids));
        $cacheKey = 'coupons.round_robin_state';

        $state = Cache::get($cacheKey);
        $validState = is_array($state)
            && ($state['signature'] ?? null) === $signature
            && is_array($state['order'] ?? null)
            && count($state['order']) === count($ids);

        if (! $validState) {
            $order = $ids;
            shuffle($order);
            $cursor = 0;
        } else {
            $order = array_values(array_map('intval', $state['order']));
            $cursor = (int) ($state['cursor'] ?? 0);

            if ($cursor >= count($order)) {
                shuffle($order);
                $cursor = 0;
            }
        }

        $selectedId = $order[$cursor] ?? $ids[0];
        $nextCursor = $cursor + 1;

        if ($nextCursor >= count($order)) {
            shuffle($order);
            $nextCursor = 0;
        }

        Cache::put($cacheKey, [
            'signature' => $signature,
            'order' => $order,
            'cursor' => $nextCursor,
        ], 3600);

        return $coupons->firstWhere('id', $selectedId) ?? $coupons->first();
    }

    /**
     * Build structured display metadata for a DB-backed promotional coupon.
     *
     * @param  Collection<int, SubscriptionPlan>  $plans
     * @return array<string, mixed>|null
     */
    public function formatPromotionalCoupon(?Coupon $coupon, Collection $plans): ?array
    {
        if (! $coupon instanceof Coupon) {
            return null;
        }

        $applicableCodes = is_array($coupon->applicable_plan_codes) && $coupon->applicable_plan_codes !== []
            ? array_values($coupon->applicable_plan_codes)
            : $plans->pluck('code')->values()->all();

        $discountLabel = $coupon->discount_type === 'percentage'
            ? __(':value% off', ['value' => $coupon->discount_value])
            : __('₹:amount off', ['amount' => number_format((int) round($coupon->discount_value / 100))]);

        $maxCapNote = null;
        if ($coupon->max_discount_paise !== null) {
            $maxCapNote = __('up to ₹:amount', ['amount' => number_format((int) round($coupon->max_discount_paise / 100))]);
        }

        $planPreviews = [];
        foreach ($plans as $plan) {
            if ($plan->isFree() || ! in_array($plan->code, $applicableCodes, true)) {
                continue;
            }

            $basePaise = (int) $plan->price_paise;
            $discountPaise = $coupon->discount_type === 'percentage'
                ? (int) floor(($basePaise * min(100, max(0, (int) $coupon->discount_value))) / 100)
                : (int) $coupon->discount_value;

            if ($coupon->max_discount_paise !== null) {
                $discountPaise = min($discountPaise, (int) $coupon->max_discount_paise);
            }
            $discountPaise = min($basePaise, max(0, $discountPaise));
            $discountedPaise = max(0, $basePaise - $discountPaise);
            $isMandateOnly = $discountedPaise === 0;
            $taxBreakdown = $this->billingTaxService->calculateFromSubtotal($discountedPaise, $isMandateOnly);

            $planPreviews[] = [
                'code' => $plan->code,
                'name' => $plan->name,
                'base_formatted' => '₹' . number_format((int) round($basePaise / 100)),
                'discounted_formatted' => '₹' . number_format((int) round($taxBreakdown['total_paise'] / 100)),
                'savings_formatted' => '₹' . number_format((int) round($discountPaise / 100)),
                'is_mandate_only' => $isMandateOnly,
            ];
        }

        return [
            'code' => $coupon->code,
            'description' => $coupon->description ? __($coupon->description) : __(':discount your first billing cycle.', ['discount' => $discountLabel]),
            'discount_type' => $coupon->discount_type,
            'discount_value' => (int) $coupon->discount_value,
            'discount_label' => $discountLabel,
            'max_cap_note' => $maxCapNote,
            'applicable_plan_codes' => $applicableCodes,
            'valid_until_formatted' => $coupon->valid_until?->format('d M Y'),
            'plan_previews' => $planPreviews,
        ];
    }
}
