@extends('layouts.crm')

@section('title', $deal->title . ' — ' . __('Deal'))

@section('content')
<div class="crm-page-header">
    <div>
        <a href="{{ route('deals.index') }}" class="crm-back-link">&larr; {{ __('Deals') }}</a>
        <h1>{{ $deal->title }}</h1>
        @if($deal->is_stale)
            <span class="crm-badge crm-badge-warning">⚠ {{ __('Stale') }}</span>
        @endif
    </div>
</div>

<div class="crm-detail-grid">
    <div class="crm-card">
        <h3>{{ __('Deal Details') }}</h3>
        <dl class="crm-dl">
            <dt>{{ __('Amount') }}</dt><dd>{{ \App\Support\LocaleHelper::formatMoney($deal->amount, $deal->currency) }}</dd>
            <dt>{{ __('Pipeline') }}</dt><dd>{{ $deal->pipeline?->name ?? '—' }}</dd>
            <dt>{{ __('Stage') }}</dt>
            <dd>
                <span class="crm-badge crm-badge-{{ $deal->pipelineStage?->category ?? 'open' }}">
                    {{ $deal->pipelineStage?->name ?? __('N/A') }}
                </span>
            </dd>
            <dt>{{ __('Stage Entered') }}</dt><dd>{{ $deal->stage_entered_at?->format('M j, Y H:i') ?? '—' }}</dd>
            <dt>{{ __('Expected Close') }}</dt><dd>{{ $deal->expected_close_date?->format('M j, Y') ?? '—' }}</dd>
            <dt>{{ __('Closed At') }}</dt><dd>{{ $deal->closed_at?->format('M j, Y H:i') ?? '—' }}</dd>
            @if($deal->lost_reason)
                <dt>{{ __('Lost Reason') }}</dt><dd>{{ $deal->lost_reason }}</dd>
            @endif
            <dt>{{ __('Assigned To') }}</dt><dd>{{ $deal->assignedUser?->name ?? __('Unassigned') }}</dd>
        </dl>
    </div>

    <div class="crm-card">
        <h3>{{ __('Contact') }}</h3>
        @if($deal->contact)
            <p><a href="{{ route('contacts.show', $deal->contact) }}">{{ $deal->contact->fullName() }}</a></p>
            <p class="crm-muted">{{ $deal->contact->email }}</p>
        @else
            <p class="crm-muted">{{ __('No contact linked.') }}</p>
        @endif

        <h3 style="margin-top:1rem;">{{ __('Account') }}</h3>
        @if($deal->account)
            <p><a href="{{ route('accounts.show', $deal->account) }}">{{ $deal->account->name }}</a></p>
        @else
            <p class="crm-muted">{{ __('No account linked.') }}</p>
        @endif
    </div>

    @if(!empty($deal->custom_fields))
    <div class="crm-card">
        <h3>{{ __('Custom Fields') }}</h3>
        <dl class="crm-dl">
            @foreach($deal->custom_fields as $key => $val)
                <dt>{{ ucfirst(str_replace('_', ' ', $key)) }}</dt>
                <dd>{{ is_array($val) ? implode(', ', $val) : $val }}</dd>
            @endforeach
        </dl>
    </div>
    @endif
</div>

<div class="crm-card" style="margin-top: 1rem;">
    <h3>{{ __('Activity Timeline') }}</h3>
    <div id="activity-timeline" data-type="deal" data-id="{{ $deal->id }}"></div>
</div>

@push('scripts')
<script>
$(function() { CRM.loadTimeline('#activity-timeline'); });
</script>
@endpush
@endsection
