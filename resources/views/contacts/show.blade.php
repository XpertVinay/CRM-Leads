@extends('layouts.crm')

@section('title', $contact->fullName() . ' — ' . __('Contact'))

@section('content')
<div class="crm-page-header">
    <div>
        <a href="{{ route('contacts.index') }}" class="crm-back-link">&larr; {{ __('Contacts') }}</a>
        <h1>{{ $contact->fullName() }}</h1>
    </div>
</div>

<div class="crm-detail-grid">
    <div class="crm-card">
        <h3>{{ __('Contact Details') }}</h3>
        <dl class="crm-dl">
            <dt>{{ __('Email') }}</dt><dd>{{ $contact->email ?? '—' }}</dd>
            <dt>{{ __('Phone') }}</dt><dd>{{ $contact->phone ?? '—' }}</dd>
            <dt>{{ __('Job Title') }}</dt><dd>{{ $contact->job_title ?? '—' }}</dd>
            <dt>{{ __('Preferred Channel') }}</dt><dd>{{ $contact->preferred_channel ?? 'email' }}</dd>
            <dt>{{ __('Account') }}</dt>
            <dd>
                @if($contact->account)
                    <a href="{{ route('accounts.show', $contact->account) }}">{{ $contact->account->name }}</a>
                @else
                    —
                @endif
            </dd>
            <dt>{{ __('Created') }}</dt><dd>{{ $contact->created_at?->format('M j, Y') }}</dd>
        </dl>
        @if(!empty($contact->custom_fields))
        <h4>{{ __('Custom Fields') }}</h4>
        <dl class="crm-dl">
            @foreach($contact->custom_fields as $key => $val)
                <dt>{{ ucfirst(str_replace('_', ' ', $key)) }}</dt>
                <dd>{{ is_array($val) ? implode(', ', $val) : $val }}</dd>
            @endforeach
        </dl>
        @endif
    </div>

    <div class="crm-card">
        <h3>{{ __('Deals') }} ({{ $contact->deals->count() }})</h3>
        @forelse($contact->deals as $deal)
            <div class="crm-list-item">
                <a href="{{ route('deals.show', $deal) }}">{{ $deal->title }}</a>
                <span class="crm-badge">{{ $deal->pipelineStage?->name ?? __('N/A') }}</span>
                <span>{{ \App\Support\LocaleHelper::formatMoney($deal->amount, $deal->currency) }}</span>
            </div>
        @empty
            <p class="crm-muted">{{ __('No deals yet.') }}</p>
        @endforelse
    </div>
</div>

<div class="crm-card" style="margin-top: 1rem;">
    <h3>{{ __('Activity Timeline') }}</h3>
    <div id="activity-timeline" data-type="contact" data-id="{{ $contact->id }}"></div>
</div>

@push('scripts')
<script>
$(function() { CRM.loadTimeline('#activity-timeline'); });
</script>
@endpush
@endsection
