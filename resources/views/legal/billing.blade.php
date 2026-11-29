@extends('legal.layout')

@section('title', __('Refund & Billing / Top-Up Policy'))
@section('meta_description', __('Subscription billing, tax/GST status, cancellation, top-up, and coupon rules for :brand.', ['brand' => $legal['brand_name']]))

@section('content')
    <div class="lp-eyebrow">{{ __('Transparent Billing') }}</div>
    <h1>{{ __('Refund & Billing / Top-Up Policy') }}</h1>
    <p class="lp-legal-meta">
        {{ __('Operated by :entity (:domain) · Last updated: :date', [
            'entity' => $legal['legal_entity'],
            'domain' => $legal['domain'],
            'date' => '28 Nov 2026',
        ]) }}
    </p>

    <h2>{{ __('1. Monthly Subscriptions & Razorpay Autopay') }}</h2>
    <p>{{ __('All plans bill monthly via Razorpay (UPI Autopay, Cards, or NetBanking). You can cancel your subscription anytime from the Subscription & Billing page; cancellation stops future renewals while keeping workspace access active through the end of the current paid cycle.') }}</p>

    <h2>{{ __('2. GST & Tax Status') }}</h2>
    <p>{{ $legal['tax_summary'] }} {{ __('Any future changes to GST applicability, GSTIN, or tax rate are managed from our back-office billing panel and shown transparently before checkout.') }}</p>

    <h2>{{ __('3. Lead Quota Auto-Pause & Pay-Per-Lead Top-Ups') }}</h2>
    <ul>
        <li>{{ __('New lead capture pauses automatically at 100% of your monthly plan quota—no automatic overage charges are ever billed.') }}</li>
        <li>{{ __('Extra leads and extra seats are billed only when an Organization Admin explicitly approves a top-up or plan upgrade.') }}</li>
        <li>{{ __('Approved lead top-ups and partial-month usage are non-refundable once provisioned, except in verified cases of duplicate payment or gateway processing error.') }}</li>
    </ul>

    <h2>{{ __('4. Third-Party Meta WhatsApp API Fees') }}</h2>
    <p>{{ __('Subscription and top-up fees cover :brand CRM software usage only. If you connect the official Meta WhatsApp Business Cloud API, Meta conversation charges (outside Meta’s free 24-hour customer service window) are billed separately by Meta.', ['brand' => $legal['brand_name']]) }}</p>

    <h2>{{ __('5. Promo Coupons, ₹1 Mandate & B2B Referrals') }}</h2>
    <p>{{ __('Promotional coupons and B2B referral credits apply strictly to Organization Admin accounts (never invited staff seats). Coupons providing a 100% first-cycle discount trigger a ₹1 Razorpay mandate authorization charge, with standard plan rates applying from month 2 unless cancelled. For billing support, invoice clarification, or duplicate-charge refunds, email :email (:hours). Verified duplicate charges are processed back to the original payment method within 5–7 business days.', [
        'email' => $legal['support_email'],
        'hours' => $legal['support_hours'],
    ]) }}</p>
@endsection
