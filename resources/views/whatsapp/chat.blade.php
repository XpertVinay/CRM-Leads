@extends('layouts.crm')

@section('title', __('WhatsApp Inbox') . ' — ' . config('app.name', 'RELXCRM'))

@section('content')
<div class="crm-page-header">
    <div>
        <h1 class="crm-page-title">{{ __('WhatsApp Inbox') }}</h1>
        <p class="crm-muted" style="margin:0;">{{ __('Reply inside the 24-hour customer window or send approved Meta templates when a thread expires.') }}</p>
    </div>
    <a href="{{ route('whatsapp.settings') }}" class="crm-btn crm-btn-secondary crm-btn-sm">{{ __('WhatsApp Settings') }}</a>
</div>

@livewire('whatsapp.chat-widget')
@endsection
