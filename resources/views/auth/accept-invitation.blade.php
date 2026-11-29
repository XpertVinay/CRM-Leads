@extends('layouts.crm')

@section('title', __('Accept Invitation') . ' — ' . config('app.name', 'RELXCRM'))
@section('meta_description', __('Join :organization', ['organization' => $invitation->organization->name]))

@section('content')
    <div style="margin-bottom: 1.5rem;">
        <div class="crm-pill-badge">
            <span class="material-symbols-outlined" style="font-size: 16px;">mail</span>
            <span>{{ __('Team Invitation') }}</span>
        </div>
        <h1 class="crm-page-title" style="font-size: 1.5rem;">{{ __('Join :organization', ['organization' => $invitation->organization->name]) }}</h1>
        <p class="crm-muted" style="margin: 0;">
            {{ __('Invited email') }}: <strong>{{ $invitation->email }}</strong> &middot;
            {{ __('Role') }}: <x-role-badge :role="$invitation->role" />
        </p>
        <p class="crm-muted" style="margin: 0.45rem 0 0; font-size: 0.84rem;">
            {{ __('New to :brand? Enter your name and choose a password below. Already have an account with this email? Just enter your existing password to join this workspace.', ['brand' => config('app.name', 'RELXCRM')]) }}
        </p>
    </div>

    @if($invitation->isAccepted())
        <div class="crm-alert crm-alert-warning">{{ __('This invitation has already been accepted.') }}</div>
    @elseif($invitation->isExpired())
        <div class="crm-alert crm-alert-error">{{ __('This invitation has expired.') }}</div>
    @else
        <form method="POST" action="{{ route('invitations.accept', ['token' => $invitation->token]) }}">
            @csrf
            @guest
                <div class="crm-form-group">
                    <label class="crm-label" for="name">{{ __('Full Name (new accounts)') }}</label>
                    <div class="crm-input-wrap">
                        <span class="material-symbols-outlined crm-input-icon">person</span>
                        <input id="name" class="crm-input" type="text" name="name" value="{{ old('name') }}" placeholder="{{ __('e.g. Priya Verma') }}">
                    </div>
                </div>
                <div class="crm-form-group">
                    <label class="crm-label" for="password">{{ __('Password') }}</label>
                    <div class="crm-input-wrap">
                        <span class="material-symbols-outlined crm-input-icon">lock</span>
                        <input id="password" class="crm-input" type="password" name="password" placeholder="{{ __('Enter your password') }}" required>
                        <button type="button" class="crm-input-action" data-toggle-password="#password" aria-label="{{ __('Toggle password visibility') }}">
                            <span class="material-symbols-outlined" style="font-size: 20px;">visibility</span>
                        </button>
                    </div>
                </div>
                <div class="crm-form-group">
                    <label class="crm-label" for="password_confirmation">{{ __('Confirm Password (new accounts)') }}</label>
                    <div class="crm-input-wrap">
                        <span class="material-symbols-outlined crm-input-icon">lock_reset</span>
                        <input id="password_confirmation" class="crm-input" type="password" name="password_confirmation" placeholder="{{ __('Confirm your password') }}">
                    </div>
                </div>
            @endguest

            <button type="submit" class="crm-btn crm-btn-primary crm-btn-lg crm-btn-block">
                <span>{{ __('Accept Invitation') }}</span>
                <span class="material-symbols-outlined" style="font-size: 19px;">arrow_forward</span>
            </button>
        </form>
    @endif
@endsection
