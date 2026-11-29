<div id="crm-pwa-offline-bar" class="crm-pwa-offline-bar" role="status" aria-live="polite" style="display:none;">
    <span class="material-symbols-outlined" style="font-size:18px;" aria-hidden="true">wifi_off</span>
    <span>{{ __('You are currently offline. Live CRM actions require an internet connection.') }}</span>
</div>

<div id="crm-pwa-install-banner" class="crm-pwa-install-banner" role="region" aria-label="{{ __('Install App') }}" style="display:none;">
    <div class="crm-pwa-install-info">
        <img src="{{ asset('icons/icon-192x192.png') }}" alt="{{ config('app.name', 'RELXCRM') }}" width="36" height="36" class="crm-pwa-install-icon">
        <div>
            <strong>{{ __('Install :app', ['app' => config('app.name', 'RELXCRM')]) }}</strong>
            <div id="crm-pwa-install-subtitle" class="crm-pwa-install-sub"
                data-ios-prompt-manual="{{ __('Tap the Share icon and choose "Add to Home Screen" to install.') }}"
                data-ios-prompt-auto="{{ __('Tap Share then "Add to Home Screen" for quick app access.') }}">{{ __('Add to your home screen for fast, app-like access.') }}</div>
        </div>
    </div>
    <div class="crm-pwa-install-actions">
        <button type="button" id="crm-pwa-install-trigger" class="crm-btn crm-btn-primary crm-btn-sm" data-default-label="{{ __('Install App') }}" data-ios-label="{{ __('How to Install') }}">{{ __('Install App') }}</button>
        <button type="button" id="crm-pwa-install-dismiss" class="crm-pwa-close-btn" aria-label="{{ __('Dismiss') }}">&times;</button>
    </div>
</div>

<div id="crm-pwa-ios-modal" class="crm-pwa-modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="crm-pwa-ios-modal-title" style="display:none;">
    <div class="crm-pwa-modal-card">
        <div class="crm-pwa-modal-header">
            <div class="crm-pwa-install-info">
                <img src="{{ asset('icons/icon-192x192.png') }}" alt="{{ config('app.name', 'RELXCRM') }}" width="40" height="40" class="crm-pwa-install-icon">
                <div>
                    <h2 id="crm-pwa-ios-modal-title" class="crm-pwa-modal-title">{{ __('Install :app on iPhone / iPad', ['app' => config('app.name', 'RELXCRM')]) }}</h2>
                    <p class="crm-pwa-install-sub">{{ __('Add to your home screen for fast, full-screen access.') }}</p>
                </div>
            </div>
            <button type="button" id="crm-pwa-ios-modal-close" class="crm-pwa-close-btn" aria-label="{{ __('Close') }}">&times;</button>
        </div>

        <p id="crm-pwa-ios-browser-note"
            class="crm-pwa-modal-note"
            data-note-safari="{{ __('In Safari, tap the Share icon in the browser toolbar, then choose "Add to Home Screen".') }}"
            data-note-chrome="{{ __('In Chrome on iPhone/iPad, tap the Share icon at the top-right of the address bar, then choose "Add to Home Screen".') }}"
            data-note-other="{{ __('Tap the Share or browser menu button, then choose "Add to Home Screen". If you do not see it, open this page in Safari.') }}"
            data-note-inapp="{{ __('In-app browsers cannot install web apps directly. Open this page in Safari, then tap Share and "Add to Home Screen".') }}">
            {{ __('In Safari, tap the Share icon in the browser toolbar, then choose "Add to Home Screen".') }}
        </p>

        <ol class="crm-pwa-modal-steps">
            <li class="crm-pwa-modal-step">
                <span class="crm-pwa-modal-step-icon" aria-hidden="true">
                    <span class="material-symbols-outlined">ios_share</span>
                </span>
                <div>
                    <strong>{{ __('1. Tap the Share icon') }}</strong>
                    <p>{{ __('Find the square-with-arrow icon in Safari (bottom/top bar) or Chrome (top-right address bar).') }}</p>
                </div>
            </li>
            <li class="crm-pwa-modal-step">
                <span class="crm-pwa-modal-step-icon" aria-hidden="true">
                    <span class="material-symbols-outlined">add_box</span>
                </span>
                <div>
                    <strong>{{ __('2. Choose "Add to Home Screen"') }}</strong>
                    <p>{{ __('Scroll down in the Share menu and tap "Add to Home Screen".') }}</p>
                </div>
            </li>
            <li class="crm-pwa-modal-step">
                <span class="crm-pwa-modal-step-icon" aria-hidden="true">
                    <span class="material-symbols-outlined">check_circle</span>
                </span>
                <div>
                    <strong>{{ __('3. Tap "Add"') }}</strong>
                    <p>{{ __('Launch :app right from your Home Screen like a native app.', ['app' => config('app.name', 'RELXCRM')]) }}</p>
                </div>
            </li>
        </ol>

        <div class="crm-pwa-modal-footer">
            <button type="button" id="crm-pwa-ios-modal-done" class="crm-btn crm-btn-primary crm-btn-block">{{ __('Got it') }}</button>
        </div>
    </div>
</div>

<div id="crm-pwa-update-toast" class="crm-pwa-toast" role="status" aria-live="polite" style="display:none;">
    <span>{{ __('A new version of the app is ready.') }}</span>
    <div class="crm-pwa-toast-actions">
        <button type="button" id="crm-pwa-update-reload" class="crm-btn crm-btn-primary crm-btn-sm">{{ __('Refresh') }}</button>
        <button type="button" id="crm-pwa-update-dismiss" class="crm-pwa-close-btn" aria-label="{{ __('Dismiss') }}">&times;</button>
    </div>
</div>
