@extends('layouts.crm')

@section('title', __('Tracking Links') . ' — ' . config('app.name', 'RELXCRM'))

@section('content')
    <div class="crm-page-header">
        <div>
            <h1 class="crm-page-title">{{ __('Tracking Links & Capture Forms') }}</h1>
            <p class="crm-muted" style="margin:0;">{{ __('Create trackable ad links and WhatsApp qualification forms to measure real ad-to-revenue ROI.') }}</p>
        </div>
    </div>

    <div class="crm-card crm-mb-2" style="padding:0.95rem 1.15rem; background:var(--crm-surface-low);">
        <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(min(100%, 240px), 1fr)); gap:0.85rem; font-size:0.84rem;">
            <div>
                <strong>{{ __('Short Link (/l/code) vs Capture Form (/go/slug)') }}</strong>
                <div class="crm-muted">{{ __('Use /l/code to count ad clicks before redirecting, or share /go/slug directly to screen buyer budget and details before opening WhatsApp.') }}</div>
            </div>
            <div>
                <strong>{{ __('Zero False Conversions') }}</strong>
                <div class="crm-muted">{{ __('Clicks are logged as Visits only. Leads increment on form submission, and revenue is credited only when a deal is marked Won.') }}</div>
            </div>
            <div>
                <strong>{{ __('Attribution Models') }}</strong>
                <div class="crm-muted">{{ __('First-Touch credits the first ad clicked; Last-Touch credits the latest link before conversion; Linear splits deal value evenly.') }}</div>
            </div>
        </div>
    </div>

    @livewire('tracking.tracking-link-manager')
@endsection