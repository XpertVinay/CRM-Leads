@extends('layouts.crm')

@section('title', __('Custom Fields') . ' — ' . config('app.name', 'RELXCRM'))

@section('content')
    <div class="crm-page-header">
        <div>
            <h1 class="crm-page-title">{{ __('Custom Fields') }}</h1>
            <p class="crm-muted" style="margin:0;">{{ __('Add industry-specific fields (such as Budget Band, Property Type, Treatment, or GSTIN) to your Leads, Contacts, Accounts, and Deals.') }}</p>
        </div>
    </div>

    @livewire('custom-fields.custom-field-manager')
@endsection
