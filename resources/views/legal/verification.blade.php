@extends('legal.layout')

@section('title', __('Business & Legal Verification'))
@section('meta_description', __('Official legal entity, GST/tax status, Razorpay billing, Meta WhatsApp separation, and data security verification for :brand.', ['brand' => $legal['brand_name']]))

@section('wide_content')
    <nav class="lp-legal-tabs" aria-label="{{ __('Legal & Verification Navigation') }}">
        <a href="{{ route('legal.verification') }}" class="lp-legal-tab is-active">{{ __('Business Verification') }}</a>
        <a href="{{ route('legal.privacy') }}" class="lp-legal-tab">{{ __('Privacy Policy') }}</a>
        <a href="{{ route('legal.terms') }}" class="lp-legal-tab">{{ __('Terms of Service') }}</a>
        <a href="{{ route('legal.billing') }}" class="lp-legal-tab">{{ __('Refund & Billing Policy') }}</a>
    </nav>

    <div class="lp-guide-hero">
        <div class="lp-eyebrow">
            <span class="material-symbols-outlined" style="font-size:16px;">verified_user</span>
            <span>{{ __('Compliance & Legal Validation') }}</span>
        </div>
        <h1>{{ __('Business, Billing & Security Verification') }}</h1>
        <p>{{ __('Formal legal disclosures, GST registration status, Razorpay billing safeguards, and product scope verification for :brand.', ['brand' => $legal['brand_name']]) }}</p>
    </div>

    <div class="lp-verify-grid">
        <section class="lp-verify-card">
            <div class="lp-verify-head">
                <span class="material-symbols-outlined">apartment</span>
                <div>
                    <h2>{{ __('1. Legal Entity & Official Contact') }}</h2>
                    <span class="lp-scope-badge is-included">{{ __('Verified Operator') }}</span>
                </div>
            </div>
            <dl class="lp-verify-dl">
                <div>
                    <dt>{{ __('Product Brand') }}</dt>
                    <dd>{{ $legal['brand_name'] }}</dd>
                </div>
                <div>
                    <dt>{{ __('Operating Entity') }}</dt>
                    <dd>{{ __($legal['legal_entity']) }}</dd>
                </div>
                <div>
                    <dt>{{ __('Official Domain') }}</dt>
                    <dd>{{ $legal['domain'] }}</dd>
                </div>
                <div>
                    <dt>{{ __('Support & Grievance Email') }}</dt>
                    <dd><a href="mailto:{{ $legal['support_email'] }}">{{ $legal['support_email'] }}</a></dd>
                </div>
                <div>
                    <dt>{{ __('Support Hours') }}</dt>
                    <dd>{{ __($legal['support_hours']) }}</dd>
                </div>
            </dl>
        </section>

        <section class="lp-verify-card">
            <div class="lp-verify-head">
                <span class="material-symbols-outlined">receipt_long</span>
                <div>
                    <h2>{{ __('2. GST, Tax & Razorpay Billing') }}</h2>
                    <span class="lp-scope-badge is-optional">{{ __('Transparent Checkout') }}</span>
                </div>
            </div>
            <p class="lp-verify-copy">{{ __($legal['tax_summary']) }}</p>
            <ul class="lp-check-list" style="margin-top:0.85rem;">
                <li><span class="material-symbols-outlined">check_circle</span><span>{{ __('Subscriptions processed via Razorpay (UPI Autopay, Cards, NetBanking).') }}</span></li>
                <li><span class="material-symbols-outlined">check_circle</span><span>{{ __('100% Cycle 1 coupons trigger a ₹1 Razorpay mandate verification charge.') }}</span></li>
                <li><span class="material-symbols-outlined">check_circle</span><span>{{ __('80% & 100% cap alerts via Email, SMS, WhatsApp & Push; capture auto-pauses at 100%.') }}</span></li>
            </ul>
            @if(!empty($legal['gst_number']))
                <div class="lp-verify-pill-note">{{ __('GSTIN:') }} <strong>{{ $legal['gst_number'] }}</strong></div>
            @endif
        </section>

        <section class="lp-verify-card">
            <div class="lp-verify-head">
                <span class="material-symbols-outlined">shield_lock</span>
                <div>
                    <h2>{{ __('3. Data Isolation, Encryption & DPDP / GDPR') }}</h2>
                    <span class="lp-scope-badge is-included">{{ __('Tenant Isolated') }}</span>
                </div>
            </div>
            <ul class="lp-check-list" style="margin-top:0.5rem;">
                <li><span class="material-symbols-outlined">check_circle</span><span>{{ __('Strict multi-tenant row-level isolation per organization workspace.') }}</span></li>
                <li><span class="material-symbols-outlined">check_circle</span><span>{{ __('Encrypted email and phone PII at rest with blind-index search & audit logs.') }}</span></li>
                <li><span class="material-symbols-outlined">check_circle</span><span>{{ __('Org Admin controls for RBAC roles, CSV export, and GDPR contact anonymization.') }}</span></li>
                <li><span class="material-symbols-outlined">check_circle</span><span>{{ __('Card and UPI credentials are handled directly by Razorpay, never stored on :brand.', ['brand' => $legal['brand_name']]) }}</span></li>
            </ul>
        </section>

        <section class="lp-verify-card">
            <div class="lp-verify-head">
                <span class="material-symbols-outlined">forum</span>
                <div>
                    <h2>{{ __('4. WhatsApp & Product Scope Boundaries') }}</h2>
                    <span class="lp-scope-badge is-boundary">{{ __('Clear Scope') }}</span>
                </div>
            </div>
            <ul class="lp-check-list" style="margin-top:0.5rem;">
                <li><span class="material-symbols-outlined">check_circle</span><span>{{ __('Day-1 existing business WhatsApp number handoff at ₹0 extra API fee.') }}</span></li>
                <li><span class="material-symbols-outlined">check_circle</span><span>{{ __('Optional Meta WhatsApp Cloud API & Coexistence; Meta template fees billed separately by Meta.') }}</span></li>
                <li><span class="material-symbols-outlined">check_circle</span><span>{{ __('Click-to-call (tel:) with manual call logging; SIM/cloud auto-dialers omitted.') }}</span></li>
                <li><span class="material-symbols-outlined">check_circle</span><span>{{ __('Buyer GSTIN & deal closure tracking included; statutory GST invoicing stays in Tally or Zoho Books.') }}</span></li>
            </ul>
        </section>
    </div>

    <div class="lp-guide-cta-strip">
        <div>
            <strong>{{ __('Need the full policy documents?') }}</strong>
            <span class="lp-guide-cta-desc">{{ __('Inspect complete legal terms, refund rules, and privacy obligations below.') }}</span>
        </div>
        <div class="lp-guide-cta-actions">
            <a href="{{ route('legal.privacy') }}" class="lp-btn-hero lp-btn-secondary">{{ __('Privacy Policy') }}</a>
            <a href="{{ route('legal.terms') }}" class="lp-btn-hero lp-btn-secondary">{{ __('Terms of Service') }}</a>
            <a href="{{ route('legal.billing') }}" class="lp-btn-hero lp-btn-primary">{{ __('Refund & Billing Policy') }}</a>
        </div>
    </div>
@endsection
