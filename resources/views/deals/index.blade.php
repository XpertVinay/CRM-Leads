@extends('layouts.crm')

@section('title', __('Deals') . ' — ' . config('app.name', 'RELXCRM'))

@section('content')
<div class="crm-page-header">
    <div>
        <h1 class="crm-page-title">{{ __('Deals Pipeline') }}</h1>
        <p class="crm-muted" style="margin:0;">{{ __('Track active opportunities across stages, spot stale deals early, and record closure outcomes.') }}</p>
    </div>
    <button type="button" class="crm-btn crm-btn-primary" onclick="CRM.modal('create-deal-modal')">+ {{ __('New Deal') }}</button>
</div>

@livewire('pipeline.deal-kanban-board')

<!-- Create Deal Modal -->
<div id="create-deal-modal" class="crm-modal-backdrop">
    <div class="crm-modal">
        <div class="crm-modal-header">
            <h2>{{ __('New Deal') }}</h2>
            <button type="button" class="crm-modal-close" onclick="CRM.closeModal('create-deal-modal')">&times;</button>
        </div>
        <form id="create-deal-form" onsubmit="return CRM.submitDealForm(event)">
            <div class="crm-form-group">
                <label class="crm-label" for="deal-title">{{ __('Deal Title') }} *</label>
                <input type="text" id="deal-title" name="title" required class="crm-input" placeholder="{{ __('e.g. Annual Software Retainer') }}">
            </div>
            <div class="crm-form-group">
                <label class="crm-label" for="deal-contact">{{ __('Contact') }} *</label>
                <select id="deal-contact" name="contact_id" required class="crm-select">
                    <option value="">{{ __('-- Select Contact --') }}</option>
                    @foreach(($contacts ?? collect()) as $contact)
                        <option value="{{ $contact->id }}">
                            {{ $contact->fullName() }}@if($contact->phone || $contact->email) ({{ $contact->phone ?: $contact->email }})@endif
                        </option>
                    @endforeach
                </select>
                @if(($contacts ?? collect())->isEmpty())
                    <small class="crm-muted" style="display:block; margin-top:0.25rem;">
                        {{ __('No contacts yet.') }} <a href="{{ route('contacts.index') }}">{{ __('Create a contact first') }}</a> {{ __('or convert a lead from the Lead Inbox.') }}
                    </small>
                @endif
            </div>
            <div class="crm-form-group">
                <label class="crm-label" for="deal-account">{{ __('Company / Account (Optional for B2C)') }}</label>
                <select id="deal-account" name="account_id" class="crm-select">
                    <option value="">{{ __('-- None / Individual Buyer --') }}</option>
                    @foreach(($accounts ?? collect()) as $account)
                        <option value="{{ $account->id }}">{{ $account->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="crm-form-row">
                <div class="crm-form-group">
                    <label class="crm-label" for="deal-amount">{{ __('Deal Value') }}</label>
                    <input type="number" id="deal-amount" name="amount" class="crm-input" step="0.01" min="0" value="0">
                </div>
                <div class="crm-form-group">
                    <label class="crm-label" for="deal-currency">{{ __('Currency') }}</label>
                    <input type="text" id="deal-currency" name="currency" class="crm-input" value="{{ $orgCurrency ?? 'INR' }}" maxlength="3" style="text-transform:uppercase;">
                </div>
            </div>
            <div class="crm-form-group">
                <label class="crm-label" for="deal-close-date">{{ __('Expected Close Date') }}</label>
                <input type="date" id="deal-close-date" name="expected_close_date" class="crm-input">
            </div>
            <div class="crm-modal-footer">
                <button type="button" class="crm-btn crm-btn-secondary" onclick="CRM.closeModal('create-deal-modal')">{{ __('Cancel') }}</button>
                <button type="submit" class="crm-btn crm-btn-primary">{{ __('Create Deal') }}</button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
CRM.submitDealForm = function(e) {
    e.preventDefault();
    var form = document.getElementById('create-deal-form');
    var data = {
        title: form.querySelector('[name=title]').value,
        contact_id: parseInt(form.querySelector('[name=contact_id]').value, 10),
        account_id: form.querySelector('[name=account_id]').value || null,
        amount: parseFloat(form.querySelector('[name=amount]').value) || 0,
        currency: (form.querySelector('[name=currency]').value || '{{ $orgCurrency ?? 'INR' }}').toUpperCase(),
        expected_close_date: form.querySelector('[name=expected_close_date]').value || null
    };
    $.ajax({
        url: '{{ route("ajax.deals.store") }}',
        method: 'POST',
        data: JSON.stringify(data),
        contentType: 'application/json',
        headers: { 'X-CSRF-TOKEN': $('meta[name=csrf-token]').attr('content') },
        success: function() {
            CRM.closeModal('create-deal-modal');
            form.reset();
            CRM.flash(CRM.t('Deal created.'), 'success');
            if (typeof Livewire !== 'undefined') Livewire.dispatch('deal-created');
            else location.reload();
        },
        error: function(xhr) { CRM.flash(xhr.responseJSON?.message || CRM.t('Request failed.'), 'error'); }
    });
    return false;
};
</script>
@endpush
@endsection
