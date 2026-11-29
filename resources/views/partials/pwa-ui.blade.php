<div id="crm-pwa-offline-bar" class="crm-pwa-offline-bar" role="status" aria-live="polite" style="display:none;">
    <span class="material-symbols-outlined" style="font-size:18px;" aria-hidden="true">wifi_off</span>
    <span>{{ __('You are currently offline. Live CRM actions require an internet connection.') }}</span>
</div>

<div id="crm-pwa-install-banner" class="crm-pwa-install-banner" role="region" aria-label="{{ __('Install App') }}" style="display:none;">
    <div class="crm-pwa-install-info">
        <img src="{{ asset('icons/icon-192x192.png') }}" alt="{{ config('app.name', 'RELXCRM') }}" width="36" height="36" class="crm-pwa-install-icon">
        <div>
            <strong>{{ __('Install :app', ['app' => config('app.name', 'RELXCRM')]) }}</strong>
            <div id="crm-pwa-install-subtitle" class="crm-pwa-install-sub">{{ __('Add to your home screen for fast, app-like access.') }}</div>
        </div>
    </div>
    <div class="crm-pwa-install-actions">
        <button type="button" id="crm-pwa-install-trigger" class="crm-btn crm-btn-primary crm-btn-sm">{{ __('Install App') }}</button>
        <button type="button" id="crm-pwa-install-dismiss" class="crm-pwa-close-btn" aria-label="{{ __('Dismiss') }}">&times;</button>
    </div>
</div>

<div id="crm-pwa-update-toast" class="crm-pwa-toast" role="status" aria-live="polite" style="display:none;">
    <span>{{ __('A new version of the app is ready.') }}</span>
    <div class="crm-pwa-toast-actions">
        <button type="button" id="crm-pwa-update-reload" class="crm-btn crm-btn-primary crm-btn-sm">{{ __('Refresh') }}</button>
        <button type="button" id="crm-pwa-update-dismiss" class="crm-pwa-close-btn" aria-label="{{ __('Dismiss') }}">&times;</button>
    </div>
</div>
