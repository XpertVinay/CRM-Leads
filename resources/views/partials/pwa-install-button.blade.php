<button type="button"
    @if(!empty($id)) id="{{ $id }}" @endif
    data-pwa-install-btn
    @if(!empty($displayMode)) data-pwa-display="{{ $displayMode }}" @endif
    class="{{ $class ?? 'crm-btn crm-btn-secondary crm-btn-sm crm-pwa-install-btn' }}"
    style="display:none;"
    aria-label="{{ __('Install App') }}"
    title="{{ __('Install App') }}">
    <span class="material-symbols-outlined" style="font-size:{{ (int) ($iconSize ?? 16) }}px;" aria-hidden="true">download</span>
    <span>{{ __('Install App') }}</span>
</button>
