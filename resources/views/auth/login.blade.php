@extends('layouts.crm')

@section('title', __('Sign In') . ' — ' . config('app.name', 'RELXCRM'))
@section('meta_description', __('Access your organization CRM workspace.'))

@section('content')
    <div style="margin-bottom: 1.5rem;">
        <h1 class="crm-page-title" style="font-size: 1.5rem;">{{ __('Welcome back') }}</h1>
        <p class="crm-muted" style="margin: 0;">{{ __('Access your organization CRM workspace.') }}</p>
    </div>

    <form method="POST" action="{{ route('login') }}">
        @csrf
        <div class="crm-form-group">
            <label class="crm-label" for="email">{{ __('Email') }}</label>
            <div class="crm-input-wrap">
                <span class="material-symbols-outlined crm-input-icon">mail</span>
                <input id="email" class="crm-input" type="email" name="email" value="{{ old('email') }}" placeholder="rahul@company.in" required autofocus>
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

        <div class="crm-between crm-mb-2" style="padding-top: 0.2rem;">
            <label class="crm-flex" style="cursor: pointer;">
                <input type="checkbox" name="remember" value="1" style="accent-color: var(--crm-primary-container); width: 16px; height: 16px;">
                <span class="crm-muted" style="font-size: 0.82rem;">{{ __('Remember me') }}</span>
            </label>
            <span class="crm-ssl-pill">
                <span class="material-symbols-outlined" style="font-size: 14px; color: var(--crm-primary); font-variation-settings: 'FILL' 1;">verified_user</span>
                {{ __('256-bit SSL') }}
            </span>
        </div>

        <button type="submit" class="crm-btn crm-btn-primary crm-btn-lg crm-btn-block">
            <span>{{ __('Sign In') }}</span>
            <span class="material-symbols-outlined" style="font-size: 19px;">arrow_forward</span>
        </button>
    </form>

    <div style="margin-top: 1.15rem; padding: 0.75rem 0.9rem; border-radius: 10px; background: var(--crm-surface-low, #eff4ff); font-size: 0.82rem; color: var(--crm-muted); line-height: 1.45;">
        <strong style="color: var(--crm-text);">{{ __('Need help signing in?') }}</strong>
        {{ __('Forgot your password or locked out? Ask your Organization Admin or email') }}
        <a href="mailto:{{ config('relxcrm.support.email', 'support@relxcrm.com') }}" style="font-weight: 600;">{{ config('relxcrm.support.email', 'support@relxcrm.com') }}</a>.
    </div>

    <div style="margin-top: 1.25rem; text-align: center;">
        <span class="crm-muted">{{ __("Don't have an account?") }}</span>
        <a href="{{ route('register') }}" style="font-weight: 600; margin-left: 0.25rem;">{{ __('Create Organization') }}</a>
    </div>
@endsection
