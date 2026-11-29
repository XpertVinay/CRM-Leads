@extends('layouts.crm')

@section('title', $campaign->name . ' — ' . __('Campaign'))

@section('content')
    <div class="crm-page-header">
        <div>
            <h1 class="crm-page-title">{{ $campaign->name }}</h1>
            <p class="crm-muted">{{ ucfirst($campaign->platform) }} &middot; {{ ucfirst($campaign->type) }} &middot; {{ __('Status') }}: {{ __(ucfirst($campaign->status)) }}</p>
        </div>
        <a href="{{ route('campaigns.index') }}" class="crm-btn crm-btn-secondary">{{ __('Back to Campaigns') }}</a>
    </div>

    <div class="crm-kpi-grid">
        <div class="crm-kpi-card"><div class="crm-kpi-label">{{ __('Clicks') }}</div><div class="crm-kpi-value">{{ $metrics['clicks'] }}</div></div>
        <div class="crm-kpi-card"><div class="crm-kpi-label">{{ __('Unique Visitors') }}</div><div class="crm-kpi-value">{{ $metrics['unique_visitors'] }}</div></div>
        <div class="crm-kpi-card"><div class="crm-kpi-label">{{ __('Captured Leads') }}</div><div class="crm-kpi-value">{{ $metrics['leads'] }}</div></div>
        <div class="crm-kpi-card"><div class="crm-kpi-label">{{ __('Qualified Leads') }}</div><div class="crm-kpi-value">{{ $metrics['qualified_leads'] }}</div></div>
        <div class="crm-kpi-card"><div class="crm-kpi-label">{{ __('Won Deals') }}</div><div class="crm-kpi-value">{{ $metrics['won_deals'] }}</div></div>
        <div class="crm-kpi-card"><div class="crm-kpi-label">{{ __('Conversion Rate') }}</div><div class="crm-kpi-value">{{ $metrics['conversion_rate'] }}%</div></div>
    </div>

    <div class="crm-card">
        <h3>{{ __('Tracking Links') }} ({{ $campaign->trackingLinks->count() }})</h3>
        <div class="crm-table-wrap">
            <table class="crm-table">
                <thead>
                    <tr><th>{{ __('Name') }}</th><th>{{ __('Capture URL (/go/...)') }}</th><th>{{ __('Channel') }}</th><th>{{ __('Status') }}</th></tr>
                </thead>
                <tbody>
                    @forelse($campaign->trackingLinks as $link)
                        <tr>
                            <td>{{ $link->name }}</td>
                            <td><code>{{ $link->captureUrl() }}</code></td>
                            <td>{{ $link->channel }}</td>
                            <td><span class="crm-badge">{{ $link->isUsable() ? __('Active') : __('Inactive') }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="crm-muted">{{ __('No tracking links attached to this campaign yet.') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
