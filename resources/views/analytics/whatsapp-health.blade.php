@extends('layouts.crm')

@section('title', __('WhatsApp Channel Health') . ' — ' . config('app.name', 'RELXCRM'))

@section('content')
<div class="crm-page-header">
    <div>
        <h1 class="crm-page-title">{{ __('WhatsApp Channel Health') }}</h1>
        <p class="crm-muted" style="margin:0;">{{ __('Track Meta Cloud API delivery rates, read rates, and active 24-hour customer service reply windows.') }}</p>
    </div>
    <a href="{{ route('analytics.executive') }}" class="crm-btn crm-btn-secondary crm-btn-sm">&larr; {{ __('Executive Analytics') }}</a>
</div>

<div class="crm-grid crm-grid-3">
    <div class="crm-card">
        <div class="crm-muted">{{ __('Delivery Rate') }}</div>
        <h2 style="margin:0.25rem 0;">{{ $health['delivery_rate'] }}%</h2>
        <div class="crm-muted">{{ $health['delivered_count'] }} / {{ $health['outbound_count'] }} {{ __('outbound') }}</div>
    </div>
    <div class="crm-card">
        <div class="crm-muted">{{ __('Read Rate') }}</div>
        <h2 style="margin:0.25rem 0;">{{ $health['read_rate'] }}%</h2>
        <div class="crm-muted">{{ $health['read_count'] }} {{ __('read') }}</div>
    </div>
    <div class="crm-card">
        <div class="crm-muted">{{ __('24h Active Windows') }}</div>
        <h2 style="margin:0.25rem 0;">{{ $health['active_windows_count'] }}</h2>
        <div class="crm-muted">{{ $health['expired_windows_count'] }} {{ __('expired') }}</div>
    </div>
</div>

<div class="crm-card" style="margin-top:1rem; padding:0.9rem 1.1rem; background:var(--crm-surface-low); font-size:0.83rem;">
    <strong>{{ __('About 24-Hour Reply Windows:') }}</strong>
    <span class="crm-muted">{{ __('When a buyer messages your connected WhatsApp Cloud API number, you can send free-form replies for 24 hours. After 24 hours, Meta requires an approved template message.') }}</span>
</div>
@endsection
