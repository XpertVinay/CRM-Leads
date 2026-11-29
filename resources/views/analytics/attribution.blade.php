@extends('layouts.crm')

@section('title', __('Attribution & Campaign ROI') . ' — ' . config('app.name', 'RELXCRM'))

@section('content')
<div class="crm-page-header">
    <div>
        <h1 class="crm-page-title">{{ __('Attribution & Campaign ROI') }}</h1>
        <p class="crm-muted" style="margin:0;">{{ __('Compare ad spend, link clicks, captured leads, two-way conversations, and closed-won ROAS per campaign.') }}</p>
    </div>
    <a href="{{ route('analytics.executive') }}" class="crm-btn crm-btn-secondary crm-btn-sm">&larr; {{ __('Executive Analytics') }}</a>
</div>

@livewire('analytics.attribution-report-view')

<div class="crm-card" style="margin-top:1rem; padding:0.9rem 1.1rem; background:var(--crm-surface-low); font-size:0.83rem;">
    <strong>{{ __('Metric Guide:') }}</strong>
    <span class="crm-muted">{{ __('CPA (Cost Per Acquisition) = Ad Spend ÷ Won Deals. ROAS (Return on Ad Spend) = Attributed Won Revenue ÷ Ad Spend. Switch models above to compare First-Touch, Last-Touch, and Linear credit.') }}</span>
</div>
@endsection
