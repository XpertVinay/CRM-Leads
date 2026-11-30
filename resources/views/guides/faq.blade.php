@extends('legal.layout')

@section('title', __('Complete FAQ, WhatsApp & Billing Guide'))
@section('meta_description', __('Complete answers on Freemium caps, 80%/100% auto-pause, Razorpay billing, GST status, WhatsApp API separation, and referral rules for :brand.', ['brand' => $legal['brand_name']]))

@section('wide_content')
    @php
        $brandName = $catalog['brand']['name'] ?? 'RELXCRM';
        $faqs = $catalog['faqs'] ?? [];
        $tax = $catalog['tax'] ?? [];
    @endphp

    <div class="lp-guide-hero">
        <div class="lp-eyebrow">
            <span class="material-symbols-outlined" style="font-size:16px;">quiz</span>
            <span>{{ __('Owner Knowledge Base & Billing Rules') }}</span>
        </div>
        <h1>{{ __('Questions Business Owners Ask Us Most') }}</h1>
        <p>{{ __('Complete policy answers covering monthly lead caps, Razorpay UPI Autopay, GST status, Day-1 WhatsApp vs Meta Cloud API, and Org Admin coupons.') }}</p>
    </div>

    <section class="lp-guide-section">
        <div class="lp-wa-clarity-card" style="max-width:100%;margin-top:0;">
            <div class="lp-wa-clarity-head">
                <h2>{{ __('Start With Your Existing WhatsApp Number or Connect Official Meta API') }}</h2>
                <p class="crm-muted">
                    {{ __('RELXCRM subscription & top-up fees cover your CRM workspace only. Third-party Meta WhatsApp Business API charges are separate.') }}
                </p>
            </div>
            <div class="lp-wa-clarity-grid">
                <div class="lp-wa-option">
                    <strong>1. {{ __('Start Immediately (Existing WhatsApp Number)') }}</strong>
                    <p>{{ __('Zero Meta API approval needed on Day 1. Capture leads from ads/forms, get instant alerts, and open one-tap WhatsApp replies from your existing business number.') }}</p>
                    <span class="lp-wa-fee-tag">{{ __('₹0 extra API fee') }}</span>
                </div>
                <div class="lp-wa-option">
                    <strong>2. {{ __('Official Meta WhatsApp Cloud API & Coexistence') }}</strong>
                    <p>{{ __('Connect your WABA ID & Phone Number ID anytime for a shared team inbox, approved templates, and Coexistence echo sync. Free 24-hour customer reply window; Meta template fees (if used) are billed directly by Meta.') }}</p>
                    <span class="lp-wa-fee-tag is-meta">{{ __('Meta charges billed separately by Meta') }}</span>
                </div>
            </div>
        </div>
    </section>

    <section class="lp-guide-section">
        <div class="lp-faq-list" style="max-width:100%;">
            @foreach($faqs as $idx => $item)
                <div class="lp-faq-item is-open">
                    <button type="button" class="lp-faq-btn" data-lp-faq-btn aria-expanded="true">
                        <span>{{ __($item['q']) }}</span>
                        <span class="material-symbols-outlined">expand_more</span>
                    </button>
                    <div class="lp-faq-body">
                        {{ __($item['a']) }}
                    </div>
                </div>
            @endforeach
        </div>
    </section>

    <div class="lp-tax-notice" role="note" style="max-width:100%;">
        <span class="material-symbols-outlined">info</span>
        <div>
            <strong>{{ __('Flat Pricing & Zero Hidden Tax:') }}</strong>
            <span>{{ !empty($tax['gst_enabled']) ? __($tax['summary_note']) : __('No GST charged currently — flat listed pricing with zero hidden tax added at checkout.') }}</span>
            <span>{{ __('Pay securely via Razorpay UPI Autopay, Cards, or NetBanking · Cancel anytime · New Org Admin company registrations can apply Cycle 1 promo codes like FESTIVE500 at checkout.') }}</span>
        </div>
    </div>

    <div class="lp-guide-cta-strip">
        <div>
            <strong>{{ __('Want formal legal & tax documentation?') }}</strong>
            <span class="lp-guide-cta-desc">{{ __('Review our Business Verification page or Refund & Billing Policy.') }}</span>
        </div>
        <div class="lp-guide-cta-actions">
            <a href="{{ route('legal.verification') }}" class="lp-btn-hero lp-btn-secondary">{{ __('Business Verification') }}</a>
            <a href="{{ route('legal.billing') }}" class="lp-btn-hero lp-btn-secondary">{{ __('Refund & Billing Policy') }}</a>
            <a href="{{ route('guide.workflow') }}" class="lp-btn-hero lp-btn-primary">{{ __('How It Works Guide') }}</a>
        </div>
    </div>
@endsection
