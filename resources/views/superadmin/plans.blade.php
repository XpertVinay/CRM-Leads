@extends('layouts.crm')

@section('title', __('Subscription Plans') . ' — ' . __('Superadmin'))

@section('content')
    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:1rem; margin-bottom:1.25rem;">
        <div>
            <h1 class="crm-page-title" style="margin-bottom:0.25rem;">{{ __('Subscription Plans (Superadmin CRUD)') }}</h1>
            <p class="crm-muted" style="margin:0;">{{ __('Create, update, reorder, activate/deactivate, or remove subscription plans.') }}</p>
        </div>
        <a href="{{ route('superadmin.menus.index') }}" class="crm-btn crm-btn-secondary">{{ __('Portal Menus') }}</a>
    </div>

    <div class="crm-card crm-mb-2">
        <div class="crm-card-header">
            <h2 class="crm-card-title">{{ __('Create Subscription Plan') }}</h2>
        </div>
        <form method="POST" action="{{ route('superadmin.plans.store') }}">
            @csrf
            <div class="crm-grid crm-grid-3" style="gap:0.75rem;">
                <div class="crm-form-group">
                    <label class="crm-label" for="plan_code">{{ __('Plan Code') }}</label>
                    <input id="plan_code" class="crm-input" type="text" name="code" value="{{ old('code') }}" required placeholder="e.g. growth_pro">
                </div>
                <div class="crm-form-group">
                    <label class="crm-label" for="plan_name">{{ __('Plan Name') }}</label>
                    <input id="plan_name" class="crm-input" type="text" name="name" value="{{ old('name') }}" required placeholder="e.g. Growth Pro">
                </div>
                <div class="crm-form-group">
                    <label class="crm-label" for="plan_badge">{{ __('Badge Text (Optional)') }}</label>
                    <input id="plan_badge" class="crm-input" type="text" name="badge_text" value="{{ old('badge_text') }}" placeholder="e.g. Most Popular">
                </div>
                <div class="crm-form-group">
                    <label class="crm-label" for="plan_price">{{ __('Price (Paise)') }}</label>
                    <input id="plan_price" class="crm-input" type="number" name="price_paise" min="0" value="{{ old('price_paise', 0) }}" required>
                </div>
                <div class="crm-form-group">
                    <label class="crm-label" for="plan_currency">{{ __('Currency') }}</label>
                    <input id="plan_currency" class="crm-input" type="text" name="currency" maxlength="3" value="{{ old('currency', 'INR') }}" required style="text-transform:uppercase;">
                </div>
                <div class="crm-form-group">
                    <label class="crm-label" for="plan_interval">{{ __('Billing Interval') }}</label>
                    <select id="plan_interval" class="crm-select" name="billing_interval" required>
                        <option value="month" {{ old('billing_interval', 'month') === 'month' ? 'selected' : '' }}>{{ __('Monthly') }}</option>
                        <option value="year" {{ old('billing_interval') === 'year' ? 'selected' : '' }}>{{ __('Yearly') }}</option>
                    </select>
                </div>
                <div class="crm-form-group">
                    <label class="crm-label" for="plan_lead_limit">{{ __('Lead Limit') }}</label>
                    <input id="plan_lead_limit" class="crm-input" type="number" name="lead_limit" min="1" value="{{ old('lead_limit', 25) }}" required>
                </div>
                <div class="crm-form-group">
                    <label class="crm-label" for="plan_user_limit">{{ __('User Limit') }}</label>
                    <input id="plan_user_limit" class="crm-input" type="number" name="user_limit" min="1" value="{{ old('user_limit', 2) }}" required>
                </div>
                <div class="crm-form-group">
                    <label class="crm-label" for="plan_extra_user_price">{{ __('Extra User Price (Paise)') }}</label>
                    <input id="plan_extra_user_price" class="crm-input" type="number" name="extra_user_price_paise" min="0" value="{{ old('extra_user_price_paise', 0) }}" required>
                </div>
                <div class="crm-form-group">
                    <label class="crm-label" for="plan_campaign_limit">{{ __('Campaign Limit (Blank = Unlimited)') }}</label>
                    <input id="plan_campaign_limit" class="crm-input" type="number" name="campaign_limit" min="0" value="{{ old('campaign_limit') }}">
                </div>
                <div class="crm-form-group">
                    <label class="crm-label" for="plan_link_limit">{{ __('Tracking Link Limit (Blank = Unlimited)') }}</label>
                    <input id="plan_link_limit" class="crm-input" type="number" name="tracking_link_limit" min="0" value="{{ old('tracking_link_limit') }}">
                </div>
                <div class="crm-form-group">
                    <label class="crm-label" for="plan_razorpay_id">{{ __('Razorpay Plan ID (Optional)') }}</label>
                    <input id="plan_razorpay_id" class="crm-input" type="text" name="razorpay_plan_id" value="{{ old('razorpay_plan_id') }}" placeholder="plan_...">
                </div>
            </div>

            <div class="crm-grid crm-grid-2" style="gap:0.75rem; margin-top:0.25rem;">
                <div class="crm-form-group">
                    <label class="crm-label" for="plan_description">{{ __('Description') }}</label>
                    <textarea id="plan_description" class="crm-textarea" name="description" rows="3" placeholder="{{ __('Short summary of who this plan is for...') }}">{{ old('description') }}</textarea>
                </div>
                <div class="crm-form-group">
                    <label class="crm-label" for="plan_features">{{ __('Features (One per line)') }}</label>
                    <textarea id="plan_features" class="crm-textarea" name="features_text" rows="3" placeholder="{{ __("25 leads / month\n2 team seats\nWhatsApp notifications") }}">{{ old('features_text') }}</textarea>
                </div>
            </div>

            <div style="display:flex; gap:1.25rem; flex-wrap:wrap; align-items:center; margin-top:0.5rem;">
                <div class="crm-form-group" style="margin:0; max-width:120px;">
                    <label class="crm-label" for="plan_sort">{{ __('Sort Order') }}</label>
                    <input id="plan_sort" class="crm-input" type="number" name="sort_order" min="0" value="{{ old('sort_order', 10) }}">
                </div>
                <label style="display:flex; align-items:center; gap:0.4rem; cursor:pointer; margin-top:1rem;">
                    <input type="checkbox" name="allow_csv_export" value="1" {{ old('allow_csv_export', true) ? 'checked' : '' }}>
                    <span>{{ __('Allow CSV Export') }}</span>
                </label>
                <label style="display:flex; align-items:center; gap:0.4rem; cursor:pointer; margin-top:1rem;">
                    <input type="checkbox" name="is_free" value="1" {{ old('is_free') ? 'checked' : '' }}>
                    <span>{{ __('Free Plan') }}</span>
                </label>
                <label style="display:flex; align-items:center; gap:0.4rem; cursor:pointer; margin-top:1rem;">
                    <input type="checkbox" name="is_active" value="1" {{ old('is_active', true) ? 'checked' : '' }}>
                    <span>{{ __('Active') }}</span>
                </label>
                <button type="submit" class="crm-btn crm-btn-primary crm-btn-sm" style="margin-top:1rem;">{{ __('Create Plan') }}</button>
            </div>
        </form>
    </div>

    <div class="crm-card">
        <div class="crm-card-header">
            <h2 class="crm-card-title">{{ __('Configured Subscription Plans') }}</h2>
            <span class="crm-badge">{{ $plans->count() }}</span>
        </div>
        <div class="crm-table-wrap">
            <table class="crm-table">
                <thead>
                    <tr>
                        <th>{{ __('Plan') }}</th>
                        <th>{{ __('Pricing') }}</th>
                        <th>{{ __('Quotas') }}</th>
                        <th>{{ __('Flags') }}</th>
                        <th>{{ __('Subscriptions') }}</th>
                        <th>{{ __('Order') }}</th>
                        <th>{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($plans as $plan)
                        @php
                            $planPayload = [
                                'id' => $plan->id,
                                'code' => $plan->code,
                                'name' => $plan->name,
                                'description' => $plan->description ?? '',
                                'price_paise' => $plan->price_paise,
                                'currency' => $plan->currency,
                                'billing_interval' => $plan->billing_interval,
                                'lead_limit' => $plan->lead_limit,
                                'user_limit' => $plan->user_limit,
                                'campaign_limit' => $plan->campaign_limit,
                                'tracking_link_limit' => $plan->tracking_link_limit,
                                'extra_user_price_paise' => $plan->extra_user_price_paise,
                                'badge_text' => $plan->badge_text ?? '',
                                'razorpay_plan_id' => $plan->razorpay_plan_id ?? '',
                                'features_text' => implode("\n", is_array($plan->features) ? $plan->features : []),
                                'sort_order' => $plan->sort_order,
                                'allow_csv_export' => (bool) $plan->allow_csv_export,
                                'is_free' => (bool) $plan->is_free,
                                'is_active' => (bool) $plan->is_active,
                            ];
                        @endphp
                        <tr>
                            <td>
                                <div style="font-weight:600;">{{ $plan->name }}</div>
                                <div class="crm-muted" style="font-size:0.8rem;"><code>{{ $plan->code }}</code>
                                    @if($plan->badge_text)
                                        &middot; <span class="crm-badge">{{ $plan->badge_text }}</span>
                                    @endif
                                </div>
                            </td>
                            <td>
                                <div>{{ $plan->formattedPrice() }} / {{ $plan->billing_interval }}</div>
                                <div class="crm-muted" style="font-size:0.8rem;">
                                    {{ $plan->price_paise }} {{ __('paise') }}
                                    @if($plan->extra_user_price_paise > 0)
                                        &middot; +{{ $plan->formattedExtraUserPrice() }}/{{ __('seat') }}
                                    @endif
                                </div>
                            </td>
                            <td style="font-size:0.85rem;">
                                <div>{{ __('Leads:') }} {{ $plan->lead_limit }} &middot; {{ __('Users:') }} {{ $plan->user_limit }}</div>
                                <div class="crm-muted">
                                    {{ __('Campaigns:') }} {{ $plan->campaign_limit ?? __('Unlimited') }} &middot;
                                    {{ __('Links:') }} {{ $plan->tracking_link_limit ?? __('Unlimited') }}
                                </div>
                            </td>
                            <td>
                                <span class="crm-badge {{ $plan->is_active ? 'crm-badge-open' : '' }}">
                                    {{ $plan->is_active ? __('Active') : __('Inactive') }}
                                </span>
                                @if($plan->isFree())
                                    <span class="crm-badge">{{ __('Free') }}</span>
                                @endif
                                @if($plan->allow_csv_export)
                                    <span class="crm-badge">{{ __('CSV') }}</span>
                                @endif
                            </td>
                            <td>{{ $plan->subscriptions_count }}</td>
                            <td>{{ $plan->sort_order }}</td>
                            <td>
                                <div style="display:flex; gap:0.4rem; align-items:center;">
                                    <button type="button" class="crm-btn crm-btn-secondary crm-btn-sm js-edit-plan"
                                        data-plan='@json($planPayload)'>{{ __('Edit') }}</button>
                                    <form method="POST" action="{{ route('superadmin.plans.destroy', $plan) }}"
                                        onsubmit="return confirm('{{ __('Delete this subscription plan?') }}')" style="margin:0;">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="crm-btn crm-btn-danger crm-btn-sm">{{ __('Delete') }}</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="crm-muted" style="text-align:center; padding:1.5rem;">
                                {{ __('No subscription plans configured yet.') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div id="superadmin-edit-plan-modal" class="crm-modal-backdrop">
        <div class="crm-modal" style="max-width:720px;">
            <div class="crm-modal-header">
                <h2>{{ __('Edit Subscription Plan') }}</h2>
                <button type="button" class="crm-modal-close"
                    onclick="CRM.closeModal('superadmin-edit-plan-modal')">&times;</button>
            </div>
            <form id="superadmin-edit-plan-form" method="POST" action="">
                @csrf
                @method('PATCH')
                <div class="crm-grid crm-grid-3" style="gap:0.75rem;">
                    <div class="crm-form-group">
                        <label class="crm-label" for="edit-plan-code">{{ __('Plan Code') }}</label>
                        <input id="edit-plan-code" type="text" name="code" class="crm-input" required>
                    </div>
                    <div class="crm-form-group">
                        <label class="crm-label" for="edit-plan-name">{{ __('Plan Name') }}</label>
                        <input id="edit-plan-name" type="text" name="name" class="crm-input" required>
                    </div>
                    <div class="crm-form-group">
                        <label class="crm-label" for="edit-plan-badge">{{ __('Badge Text') }}</label>
                        <input id="edit-plan-badge" type="text" name="badge_text" class="crm-input">
                    </div>
                    <div class="crm-form-group">
                        <label class="crm-label" for="edit-plan-price">{{ __('Price (Paise)') }}</label>
                        <input id="edit-plan-price" type="number" name="price_paise" min="0" class="crm-input" required>
                    </div>
                    <div class="crm-form-group">
                        <label class="crm-label" for="edit-plan-currency">{{ __('Currency') }}</label>
                        <input id="edit-plan-currency" type="text" name="currency" maxlength="3" class="crm-input" required style="text-transform:uppercase;">
                    </div>
                    <div class="crm-form-group">
                        <label class="crm-label" for="edit-plan-interval">{{ __('Billing Interval') }}</label>
                        <select id="edit-plan-interval" name="billing_interval" class="crm-select" required>
                            <option value="month">{{ __('Monthly') }}</option>
                            <option value="year">{{ __('Yearly') }}</option>
                        </select>
                    </div>
                    <div class="crm-form-group">
                        <label class="crm-label" for="edit-plan-lead-limit">{{ __('Lead Limit') }}</label>
                        <input id="edit-plan-lead-limit" type="number" name="lead_limit" min="1" class="crm-input" required>
                    </div>
                    <div class="crm-form-group">
                        <label class="crm-label" for="edit-plan-user-limit">{{ __('User Limit') }}</label>
                        <input id="edit-plan-user-limit" type="number" name="user_limit" min="1" class="crm-input" required>
                    </div>
                    <div class="crm-form-group">
                        <label class="crm-label" for="edit-plan-extra-user">{{ __('Extra User Price (Paise)') }}</label>
                        <input id="edit-plan-extra-user" type="number" name="extra_user_price_paise" min="0" class="crm-input" required>
                    </div>
                    <div class="crm-form-group">
                        <label class="crm-label" for="edit-plan-campaign-limit">{{ __('Campaign Limit') }}</label>
                        <input id="edit-plan-campaign-limit" type="number" name="campaign_limit" min="0" class="crm-input">
                    </div>
                    <div class="crm-form-group">
                        <label class="crm-label" for="edit-plan-link-limit">{{ __('Tracking Link Limit') }}</label>
                        <input id="edit-plan-link-limit" type="number" name="tracking_link_limit" min="0" class="crm-input">
                    </div>
                    <div class="crm-form-group">
                        <label class="crm-label" for="edit-plan-razorpay">{{ __('Razorpay Plan ID') }}</label>
                        <input id="edit-plan-razorpay" type="text" name="razorpay_plan_id" class="crm-input">
                    </div>
                </div>

                <div class="crm-grid crm-grid-2" style="gap:0.75rem;">
                    <div class="crm-form-group">
                        <label class="crm-label" for="edit-plan-description">{{ __('Description') }}</label>
                        <textarea id="edit-plan-description" name="description" rows="3" class="crm-textarea"></textarea>
                    </div>
                    <div class="crm-form-group">
                        <label class="crm-label" for="edit-plan-features">{{ __('Features (One per line)') }}</label>
                        <textarea id="edit-plan-features" name="features_text" rows="3" class="crm-textarea"></textarea>
                    </div>
                </div>

                <div style="display:flex; gap:1.25rem; flex-wrap:wrap; align-items:center; margin-bottom:1rem;">
                    <div class="crm-form-group" style="margin:0; max-width:120px;">
                        <label class="crm-label" for="edit-plan-sort">{{ __('Sort Order') }}</label>
                        <input id="edit-plan-sort" type="number" name="sort_order" min="0" class="crm-input">
                    </div>
                    <label style="display:flex; align-items:center; gap:0.4rem; cursor:pointer; margin-top:1rem;">
                        <input id="edit-plan-csv" type="checkbox" name="allow_csv_export" value="1">
                        <span>{{ __('Allow CSV Export') }}</span>
                    </label>
                    <label style="display:flex; align-items:center; gap:0.4rem; cursor:pointer; margin-top:1rem;">
                        <input id="edit-plan-free" type="checkbox" name="is_free" value="1">
                        <span>{{ __('Free Plan') }}</span>
                    </label>
                    <label style="display:flex; align-items:center; gap:0.4rem; cursor:pointer; margin-top:1rem;">
                        <input id="edit-plan-active" type="checkbox" name="is_active" value="1">
                        <span>{{ __('Active') }}</span>
                    </label>
                </div>

                <div class="crm-modal-footer">
                    <button type="button" class="crm-btn crm-btn-secondary"
                        onclick="CRM.closeModal('superadmin-edit-plan-modal')">{{ __('Cancel') }}</button>
                    <button type="submit" class="crm-btn crm-btn-primary">{{ __('Save Changes') }}</button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        $(function () {
            $('.js-edit-plan').on('click', function () {
                var plan = $(this).data('plan');
                if (!plan) {
                    return;
                }

                document.getElementById('superadmin-edit-plan-form').action = '/superadmin/plans/' + plan.id;
                document.getElementById('edit-plan-code').value = plan.code || '';
                document.getElementById('edit-plan-name').value = plan.name || '';
                document.getElementById('edit-plan-badge').value = plan.badge_text || '';
                document.getElementById('edit-plan-price').value = plan.price_paise ?? 0;
                document.getElementById('edit-plan-currency').value = plan.currency || 'INR';
                document.getElementById('edit-plan-interval').value = plan.billing_interval || 'month';
                document.getElementById('edit-plan-lead-limit').value = plan.lead_limit ?? 1;
                document.getElementById('edit-plan-user-limit').value = plan.user_limit ?? 1;
                document.getElementById('edit-plan-extra-user').value = plan.extra_user_price_paise ?? 0;
                document.getElementById('edit-plan-campaign-limit').value = plan.campaign_limit ?? '';
                document.getElementById('edit-plan-link-limit').value = plan.tracking_link_limit ?? '';
                document.getElementById('edit-plan-razorpay').value = plan.razorpay_plan_id || '';
                document.getElementById('edit-plan-description').value = plan.description || '';
                document.getElementById('edit-plan-features').value = plan.features_text || '';
                document.getElementById('edit-plan-sort').value = plan.sort_order ?? 0;
                document.getElementById('edit-plan-csv').checked = Boolean(plan.allow_csv_export);
                document.getElementById('edit-plan-free').checked = Boolean(plan.is_free);
                document.getElementById('edit-plan-active').checked = Boolean(plan.is_active);

                CRM.modal('superadmin-edit-plan-modal');
            });
        });
    </script>
@endpush
