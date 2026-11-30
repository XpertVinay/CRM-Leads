<?php

namespace App\Modules\Subscriptions\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Subscriptions\Models\SubscriptionPlan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SuperadminPlanController extends Controller
{
    public function index(): View
    {
        $plans = SubscriptionPlan::query()
            ->withCount('subscriptions')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        return view('superadmin.plans', [
            'plans' => $plans,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validatePlan($request);
        $plan = SubscriptionPlan::create($data);

        return redirect()
            ->route('superadmin.plans.index')
            ->with('status', __('Plan ":name" created.', ['name' => $plan->name]));
    }

    public function update(Request $request, SubscriptionPlan $plan): RedirectResponse
    {
        $data = $this->validatePlan($request, $plan);

        $pricingChanged = (int) $data['price_paise'] !== (int) $plan->price_paise
            || $data['currency'] !== $plan->currency
            || $data['billing_interval'] !== $plan->billing_interval;

        if ($pricingChanged && $data['razorpay_plan_id'] === $plan->razorpay_plan_id) {
            $data['razorpay_plan_id'] = null;
        }

        $plan->update($data);

        return redirect()
            ->route('superadmin.plans.index')
            ->with('status', __('Plan ":name" updated.', ['name' => $plan->name]));
    }

    public function destroy(SubscriptionPlan $plan): RedirectResponse
    {
        if ($plan->subscriptions()->exists()) {
            return redirect()
                ->route('superadmin.plans.index')
                ->with('error', __('Cannot delete a plan that has existing subscriptions. Deactivate it instead.'));
        }

        $name = $plan->name;
        $plan->delete();

        return redirect()
            ->route('superadmin.plans.index')
            ->with('status', __('Plan ":name" deleted.', ['name' => $name]));
    }

    /**
     * @return array<string, mixed>
     */
    private function validatePlan(Request $request, ?SubscriptionPlan $plan = null): array
    {
        $normalizedCode = Str::of((string) $request->input('code'))
            ->trim()
            ->lower()
            ->replace(' ', '_')
            ->toString();

        $request->merge(['code' => $normalizedCode]);

        $validated = $request->validate([
            'code' => [
                'required',
                'string',
                'max:50',
                'regex:/^[a-z0-9_-]+$/',
                Rule::unique('subscription_plans', 'code')->ignore($plan?->id),
            ],
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:2000'],
            'price_paise' => ['required', 'integer', 'min:0'],
            'currency' => ['required', 'string', 'size:3'],
            'billing_interval' => ['required', 'in:month,year'],
            'lead_limit' => ['required', 'integer', 'min:1'],
            'user_limit' => ['required', 'integer', 'min:1'],
            'campaign_limit' => ['nullable', 'integer', 'min:0'],
            'tracking_link_limit' => ['nullable', 'integer', 'min:0'],
            'extra_user_price_paise' => ['required', 'integer', 'min:0'],
            'badge_text' => ['nullable', 'string', 'max:60'],
            'razorpay_plan_id' => ['nullable', 'string', 'max:100'],
            'features_text' => ['nullable', 'string', 'max:5000'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:10000'],
            'allow_csv_export' => ['nullable', 'boolean'],
            'is_free' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $features = collect(preg_split('/\r\n|\r|\n/', (string) ($validated['features_text'] ?? '')) ?: [])
            ->map(static fn (string $line): string => trim($line))
            ->filter(static fn (string $line): bool => $line !== '')
            ->values()
            ->all();

        $pricePaise = (int) $validated['price_paise'];

        return [
            'code' => $validated['code'],
            'name' => trim($validated['name']),
            'description' => isset($validated['description']) && trim($validated['description']) !== ''
                ? trim($validated['description'])
                : null,
            'price_paise' => $pricePaise,
            'currency' => strtoupper(trim($validated['currency'])),
            'billing_interval' => $validated['billing_interval'],
            'lead_limit' => (int) $validated['lead_limit'],
            'user_limit' => (int) $validated['user_limit'],
            'campaign_limit' => isset($validated['campaign_limit']) && $validated['campaign_limit'] !== ''
                ? (int) $validated['campaign_limit']
                : null,
            'tracking_link_limit' => isset($validated['tracking_link_limit']) && $validated['tracking_link_limit'] !== ''
                ? (int) $validated['tracking_link_limit']
                : null,
            'extra_user_price_paise' => (int) $validated['extra_user_price_paise'],
            'badge_text' => isset($validated['badge_text']) && trim($validated['badge_text']) !== ''
                ? trim($validated['badge_text'])
                : null,
            'razorpay_plan_id' => isset($validated['razorpay_plan_id']) && trim($validated['razorpay_plan_id']) !== ''
                ? trim($validated['razorpay_plan_id'])
                : null,
            'features' => $features,
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
            'allow_csv_export' => $request->boolean('allow_csv_export'),
            'is_free' => $request->boolean('is_free') || $pricePaise === 0,
            'is_active' => $request->boolean('is_active'),
        ];
    }
}
