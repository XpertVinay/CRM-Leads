@extends('layouts.crm')

@section('title', __('Executive Pipeline Analytics') . ' — ' . config('app.name', 'RELXCRM'))

@section('content')
<div class="crm-page-header">
    <div>
        <h1 class="crm-page-title">{{ __('Executive Pipeline Dashboard') }}</h1>
        <p class="crm-muted" style="margin:0;">{{ __('Monitor open pipeline value, probability-weighted forecast, win rate, and average sales cycle length.') }}</p>
    </div>
    <div class="crm-flex">
        <a href="{{ route('analytics.attribution') }}" class="crm-btn crm-btn-secondary crm-btn-sm">{{ __('Attribution ROI') }}</a>
        <a href="{{ route('analytics.productivity') }}" class="crm-btn crm-btn-secondary crm-btn-sm">{{ __('Sales Productivity') }}</a>
        <a href="{{ route('analytics.whatsapp-health') }}" class="crm-btn crm-btn-secondary crm-btn-sm">{{ __('WhatsApp Health') }}</a>
    </div>
</div>

@livewire('analytics.funnel-velocity-dashboard')

<div class="crm-card" style="margin-top:1rem; padding:0.9rem 1.1rem; background:var(--crm-surface-low); font-size:0.83rem;">
    <strong>{{ __('How these metrics work:') }}</strong>
    <span class="crm-muted">{{ __('Weighted Pipeline multiplies each open deal amount by its stage win probability. Average sales cycle measures days from deal creation to Closed-Won.') }}</span>
</div>
@endsection
