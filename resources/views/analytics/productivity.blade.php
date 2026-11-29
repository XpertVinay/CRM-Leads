@extends('layouts.crm')

@section('title', __('Sales Rep Productivity') . ' — ' . config('app.name', 'RELXCRM'))

@section('content')
<div class="crm-page-header">
    <div>
        <h1 class="crm-page-title">{{ __('Sales Rep Productivity') }}</h1>
        <p class="crm-muted" style="margin:0;">{{ __('Compare assigned leads, active pipeline load, and closed-won revenue per team member.') }}</p>
    </div>
    <a href="{{ route('analytics.executive') }}" class="crm-btn crm-btn-secondary crm-btn-sm">&larr; {{ __('Executive Analytics') }}</a>
</div>

<div class="crm-card">
    <div class="crm-table-wrap">
        <table class="crm-table">
            <thead>
                <tr>
                    <th>{{ __('Rep') }}</th>
                    <th>{{ __('Assigned Leads') }}</th>
                    <th>{{ __('Open Deals') }}</th>
                    <th>{{ __('Won Deals') }}</th>
                    <th>{{ __('Won Revenue') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse($reps as $rep)
                    <tr>
                        <td>{{ $rep['name'] }} <span class="crm-muted">{{ $rep['email'] }}</span></td>
                        <td>{{ $rep['leads_count'] }}</td>
                        <td>{{ $rep['open_deals_count'] }}</td>
                        <td>{{ $rep['won_deals_count'] }}</td>
                        <td>{{ \App\Support\LocaleHelper::formatMoney($rep['won_revenue']) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="crm-muted">{{ __('No team members found.') }} <a href="{{ route('settings.team') }}">{{ __('Invite your sales team') }}</a></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
