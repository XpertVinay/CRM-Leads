<?php

namespace App\Modules\Subscriptions\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Compliance\Services\AuditService;
use App\Modules\Growth\Services\GrowthEngagementService;
use App\Modules\Subscriptions\Models\Coupon;
use App\Modules\Subscriptions\Models\PaymentGatewayLog;
use App\Modules\Subscriptions\Models\PlatformBillingSetting;
use App\Modules\Subscriptions\Models\Subscription;
use App\Modules\Subscriptions\Models\SubscriptionPlan;
use App\Modules\Subscriptions\Services\BillingTaxService;
use App\Modules\Subscriptions\Services\CouponService;
use App\Modules\Subscriptions\Services\PlanQuotaService;
use App\Modules\Subscriptions\Services\SubscriptionService;
use App\Modules\Tenancy\Context\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Throwable;

class SubscriptionController extends Controller
{
    public function index(
        Request $request,
        TenantContext $tenantContext,
        BillingTaxService $billingTaxService,
        CouponService $couponService,
        PlanQuotaService $quotaService,
        GrowthEngagementService $growthService,
    ): View {
        $organization = $tenantContext->getTenant();
        $user = $request->user();
        $canManageBilling = $user->hasPermissionIn($organization, 'subscription.view');

        $plans = SubscriptionPlan::activeCached();
        $subscription = Subscription::query()
            ->with(['plan', 'coupon'])
            ->where('organization_id', $organization->id)
            ->latest('id')
            ->first();

        $usageSummary = $quotaService->usageSummary($organization);
        $growthSnapshot = $growthService->dashboardSnapshot($organization);
        $leadsThisMonth = (int) ($usageSummary['leads_used'] ?? 0);
        $usersCount = (int) ($usageSummary['users_used'] ?? 0);

        $orgLogs = $canManageBilling
            ? PaymentGatewayLog::query()
                ->where('organization_id', $organization->id)
                ->latest('id')
                ->limit(25)
                ->get()
            : collect();

        $coupons = $user->isSuperadmin()
            ? Coupon::query()->latest('id')->get()
            : collect();

        $globalLogs = $user->isSuperadmin()
            ? PaymentGatewayLog::query()->with('organization')->latest('id')->limit(50)->get()
            : collect();

        $billingSettings = $billingTaxService->settings();
        $featuredCoupon = $couponService->formatPromotionalCoupon(
            $couponService->nextRoundRobinPromotionalCoupon(),
            $plans,
        );

        return view('subscriptions.index', [
            'plans' => $plans,
            'subscription' => $subscription,
            'canManageBilling' => $canManageBilling,
            'isSuperadmin' => $user->isSuperadmin(),
            'leadsThisMonth' => $leadsThisMonth,
            'usersCount' => $usersCount,
            'usageSummary' => $usageSummary,
            'growthSnapshot' => $growthSnapshot,
            'orgLogs' => $orgLogs,
            'coupons' => $coupons,
            'globalLogs' => $globalLogs,
            'autoOpenCheckout' => $request->boolean('checkout'),
            'billingSettings' => $billingSettings,
            'taxSummary' => $billingTaxService->summaryNote($billingSettings),
            'featuredCoupon' => $featuredCoupon,
        ]);
    }

    public function validateCoupon(Request $request, CouponService $couponService, TenantContext $tenantContext): JsonResponse
    {
        $validated = $request->validate([
            'coupon_code' => ['required', 'string', 'max:64'],
            'subscription_plan_id' => ['required', 'integer', 'exists:subscription_plans,id'],
        ]);

        $plan = SubscriptionPlan::query()->where('is_active', true)->findOrFail($validated['subscription_plan_id']);
        $organizationId = $tenantContext->getTenantId();
        if ($organizationId === null && $request->user() !== null) {
            $candidateOrgId = $request->header('X-Organization-ID')
                ?? ($request->hasSession() ? $request->session()->get('active_organization_id') : null);
            if ($candidateOrgId !== null && ctype_digit((string) $candidateOrgId) && (int) $candidateOrgId > 0) {
                $org = \App\Models\Organization::query()->find((int) $candidateOrgId);
                if ($org !== null && ($request->user()->isSuperadmin() || $request->user()->roleIn($org) !== null)) {
                    $organizationId = (int) $org->id;
                }
            }
        }

        $result = $couponService->validateAndCalculate(
            (string) $validated['coupon_code'],
            $plan,
            $organizationId,
        );

        return response()->json([
            'valid' => true,
            'code' => $result['coupon']->code,
            'base_amount_paise' => $result['base_amount_paise'],
            'discount_paise' => $result['discount_paise'],
            'discounted_amount_paise' => $result['discounted_amount_paise'],
            'gst_enabled' => $result['gst_enabled'],
            'gst_number' => $result['gst_number'],
            'tax_label' => $result['tax_label'],
            'tax_rate_percent' => $result['tax_rate_percent'],
            'tax_amount_paise' => $result['tax_amount_paise'],
            'initial_charge_paise' => $result['initial_charge_paise'],
            'is_mandate_only' => $result['is_mandate_only'],
            'tax_note' => $result['tax_note'],
            'message' => $result['message'],
        ]);
    }

    public function checkout(Request $request, TenantContext $tenantContext, SubscriptionService $subscriptionService): JsonResponse
    {
        $organization = $tenantContext->getTenant();
        $user = $request->user();
        $this->authorizeBillingManager($user, $organization);

        $validated = $request->validate([
            'subscription_plan_id' => ['required', 'integer', 'exists:subscription_plans,id'],
            'coupon_code' => ['nullable', 'string', 'max:64'],
        ]);

        $plan = SubscriptionPlan::query()->where('is_active', true)->findOrFail($validated['subscription_plan_id']);

        if ($plan->isFree()) {
            $activePaid = Subscription::query()
                ->where('organization_id', $organization->id)
                ->whereIn('status', ['active', 'authenticated'])
                ->where('base_amount_paise', '>', 0)
                ->where('cancel_at_period_end', false)
                ->whereNull('cancelled_at')
                ->latest('id')
                ->first();

            if ($activePaid instanceof Subscription) {
                return response()->json([
                    'message' => 'Cancel your active paid subscription before switching to the Freemium plan.',
                ], 422);
            }

            $subscriptionService->activateFreeSubscription($organization, $plan, $user);

            return response()->json([
                'free_activated' => true,
                'message' => 'Freemium Plan activated! No payment or mandate required.',
                'redirect_url' => route('dashboard'),
            ]);
        }

        $couponCode = isset($validated['coupon_code']) && trim((string) $validated['coupon_code']) !== ''
            ? trim((string) $validated['coupon_code'])
            : null;

        $existingPending = Subscription::query()
            ->where('organization_id', $organization->id)
            ->where('status', 'pending_payment')
            ->latest('id')
            ->first();

        $canReuseExisting = $existingPending instanceof Subscription
            && (int) $existingPending->subscription_plan_id === (int) $plan->id
            && (
                ($couponCode === null && $existingPending->coupon_id === null)
                || ($couponCode !== null && Str::upper($couponCode) === $existingPending->coupon?->code)
            );

        $subscription = $canReuseExisting
            ? $existingPending
            : $subscriptionService->createPendingSubscription($organization, $plan, $couponCode, $user);

        try {
            $checkoutPayload = $subscriptionService->initiateCheckout($subscription, $user);

            return response()->json($checkoutPayload);
        } catch (Throwable $e) {
            return response()->json([
                'message' => 'Unable to initialize Razorpay subscription checkout: ' . $e->getMessage(),
            ], 502);
        }
    }

    public function verify(Request $request, TenantContext $tenantContext, SubscriptionService $subscriptionService): JsonResponse
    {
        $organization = $tenantContext->getTenant();
        $user = $request->user();
        $this->authorizeBillingManager($user, $organization);

        $validated = $request->validate([
            'local_subscription_id' => ['required', 'integer'],
            'razorpay_payment_id' => ['required', 'string', 'max:100'],
            'razorpay_subscription_id' => ['required', 'string', 'max:100'],
            'razorpay_signature' => ['required', 'string', 'max:255'],
        ]);

        $subscription = Subscription::query()
            ->where('organization_id', $organization->id)
            ->findOrFail($validated['local_subscription_id']);

        $updated = $subscriptionService->verifyCheckoutCallback($subscription, $validated, $user);

        return response()->json([
            'message' => 'Subscription activated successfully.',
            'status' => $updated->status,
            'redirect_url' => route('dashboard'),
        ]);
    }

    public function cancel(Request $request, TenantContext $tenantContext, SubscriptionService $subscriptionService): JsonResponse
    {
        $organization = $tenantContext->getTenant();
        $user = $request->user();
        $this->authorizeBillingManager($user, $organization);

        $subscription = Subscription::query()
            ->where('organization_id', $organization->id)
            ->whereIn('status', ['active', 'authenticated', 'pending_payment'])
            ->latest('id')
            ->firstOrFail();

        $cancelAtCycleEnd = $request->boolean('cancel_at_cycle_end', true);
        $updated = $subscriptionService->cancelSubscription($subscription, $user, $cancelAtCycleEnd);

        return response()->json([
            'message' => 'Subscription cancellation processed.',
            'status' => $updated->status,
            'cancel_at_period_end' => $updated->cancel_at_period_end,
        ]);
    }

    public function storeCoupon(Request $request): JsonResponse
    {
        abort_unless($request->user()->isSuperadmin(), 403);

        if (is_string($request->input('code'))) {
            $request->merge([
                'code' => Str::upper(trim($request->input('code'))),
            ]);
        }

        $discountValueRules = ['required', 'integer', 'min:1'];
        if ($request->input('discount_type') === 'percentage') {
            $discountValueRules[] = 'max:100';
        }

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:64', 'unique:coupons,code'],
            'description' => ['nullable', 'string', 'max:255'],
            'discount_type' => ['required', 'in:percentage,fixed'],
            'discount_value' => $discountValueRules,
            'max_discount_paise' => ['nullable', 'integer', 'min:100'],
            'valid_from' => ['nullable', 'date'],
            'valid_until' => ['nullable', 'date', 'after_or_equal:valid_from'],
            'max_redemptions' => ['nullable', 'integer', 'min:1'],
            'applicable_plan_codes' => ['nullable', 'array'],
            'applicable_plan_codes.*' => ['string', 'exists:subscription_plans,code'],
        ]);

        $coupon = Coupon::query()->create(array_merge($validated, [
            'is_active' => true,
            'created_by' => $request->user()->id,
        ]));

        return response()->json([
            'message' => 'Coupon created successfully.',
            'coupon' => $coupon,
        ], 201);
    }

    public function updatePlan(Request $request, SubscriptionPlan $plan): JsonResponse
    {
        abort_unless($request->user()->isSuperadmin(), 403);

        $validated = $request->validate([
            'name' => ['sometimes', 'string', 'max:120'],
            'price_paise' => ['sometimes', 'integer', 'min:0'],
            'lead_limit' => ['sometimes', 'integer', 'min:1'],
            'user_limit' => ['sometimes', 'integer', 'min:1'],
            'extra_user_price_paise' => ['sometimes', 'integer', 'min:0'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        if (isset($validated['price_paise']) && (int) $validated['price_paise'] !== (int) $plan->price_paise) {
            // Force Razorpay plan re-creation on next checkout if price changed.
            $validated['razorpay_plan_id'] = null;
        }

        $plan->update($validated);

        return response()->json([
            'message' => 'Plan updated and cache refreshed.',
            'plan' => $plan->fresh(),
        ]);
    }

    public function updateTaxSettings(
        Request $request,
        BillingTaxService $billingTaxService,
        AuditService $auditService,
    ): JsonResponse {
        abort_unless($request->user()->isSuperadmin(), 403);

        $validated = $request->validate([
            'gst_enabled' => ['required', 'boolean'],
            'gst_number' => ['nullable', 'string', 'max:32', 'regex:/^[A-Za-z0-9-]*$/'],
            'gst_rate_percent' => ['required', 'numeric', 'min:0', 'max:100'],
            'tax_label' => ['required', 'string', 'max:30'],
            'tax_note' => ['nullable', 'string', 'max:255'],
            'legal_entity_name' => ['nullable', 'string', 'max:191'],
            'support_email' => ['nullable', 'email', 'max:191'],
            'support_hours' => ['nullable', 'string', 'max:120'],
        ]);

        $settings = PlatformBillingSetting::current();
        $oldValues = $settings->only([
            'gst_enabled',
            'gst_number',
            'gst_rate_percent',
            'tax_label',
            'tax_note',
            'legal_entity_name',
            'support_email',
            'support_hours',
        ]);

        $gstEnabled = (bool) $validated['gst_enabled'];
        $gstNumber = isset($validated['gst_number']) && trim((string) $validated['gst_number']) !== ''
            ? Str::upper(trim((string) $validated['gst_number']))
            : null;
        $gstRate = $gstEnabled ? round((float) $validated['gst_rate_percent'], 2) : 0.0;

        $settings->fill([
            'gst_enabled' => $gstEnabled,
            'gst_number' => $gstNumber,
            'gst_rate_percent' => $gstRate,
            'tax_label' => trim((string) $validated['tax_label']) ?: 'GST',
            'tax_note' => isset($validated['tax_note']) && trim((string) $validated['tax_note']) !== ''
                ? trim((string) $validated['tax_note'])
                : null,
            'legal_entity_name' => isset($validated['legal_entity_name']) && trim((string) $validated['legal_entity_name']) !== ''
                ? trim((string) $validated['legal_entity_name'])
                : $settings->legal_entity_name,
            'support_email' => isset($validated['support_email']) && trim((string) $validated['support_email']) !== ''
                ? trim((string) $validated['support_email'])
                : $settings->support_email,
            'support_hours' => isset($validated['support_hours']) && trim((string) $validated['support_hours']) !== ''
                ? trim((string) $validated['support_hours'])
                : $settings->support_hours,
            'updated_by' => $request->user()->id,
        ]);
        $settings->save();

        $auditService->record(
            action: 'platform_billing_settings.updated',
            auditable: $settings,
            oldValues: $oldValues,
            newValues: $settings->only(array_keys($oldValues)),
            userId: $request->user()->id,
        );

        return response()->json([
            'message' => 'Back-office GST & billing settings updated.',
            'settings' => $settings->fresh(),
            'tax_summary' => $billingTaxService->summaryNote($settings->fresh()),
        ]);
    }

    private function authorizeBillingManager(mixed $user, mixed $organization): void
    {
        if ($user->isSuperadmin()) {
            return;
        }

        abort_unless($user->hasPermissionIn($organization, 'subscription.view'), 403, 'Insufficient permissions to manage subscription billing.');
    }
}
