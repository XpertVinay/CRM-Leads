@extends('layouts.crm')

@section('title', __('AI & LLM Settings') . ' — ' . __('Superadmin'))

@section('content')
    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:1rem; margin-bottom:1.25rem;">
        <div>
            <h1 class="crm-page-title" style="margin-bottom:0.25rem;">{{ __('AI & LLM Settings (Superadmin)') }}</h1>
            <p class="crm-muted" style="margin:0;">{{ __('Configure Ollama (local/self-hosted) and Remote API keys used by RELX AI Copilot across all agents.') }}</p>
        </div>
        <a href="{{ route('superadmin.rbac.index') }}" class="crm-btn crm-btn-secondary">{{ __('Roles & Permissions') }}</a>
    </div>

    <form method="POST" action="{{ route('superadmin.llm-settings.update') }}" id="llm-settings-form">
        @csrf
        @method('PUT')

        {{-- Routing & General Controls --}}
        <div class="crm-card crm-mb-2">
            <div class="crm-card-header">
                <h2 class="crm-card-title">{{ __('Orchestrator LLM Routing') }}</h2>
            </div>

            <div class="crm-grid crm-grid-3" style="gap:0.85rem;">
                <div class="crm-form-group">
                    <label class="crm-label" for="active_provider">{{ __('Primary LLM Provider') }}</label>
                    <select id="active_provider" class="crm-select" name="active_provider" required>
                        <option value="remote_api" @selected(old('active_provider', $setting->active_provider) === 'remote_api')>
                            {{ __('Remote API (OpenAI / Compatible)') }}
                        </option>
                        <option value="ollama" @selected(old('active_provider', $setting->active_provider) === 'ollama')>
                            {{ __('Ollama (Local / Self-Hosted)') }}
                        </option>
                    </select>
                </div>

                <div class="crm-form-group">
                    <label class="crm-label" for="max_tokens">{{ __('Max Output Tokens') }}</label>
                    <input id="max_tokens" class="crm-input" type="number" name="max_tokens" min="64" max="8192"
                        value="{{ old('max_tokens', $setting->max_tokens) }}" required>
                </div>

                <div class="crm-form-group">
                    <label class="crm-label" for="temperature">{{ __('Temperature (0.0 – 2.0)') }}</label>
                    <input id="temperature" class="crm-input" type="number" step="0.05" min="0" max="2" name="temperature"
                        value="{{ old('temperature', $setting->temperature) }}" required>
                </div>
            </div>

            <div style="display:flex; flex-wrap:wrap; gap:1.5rem; margin-top:0.85rem;">
                <label style="display:flex; align-items:center; gap:0.5rem; cursor:pointer;">
                    <input type="checkbox" name="is_enabled" value="1" @checked(old('is_enabled', $setting->is_enabled))>
                    <span>{{ __('Enable AI Copilot LLM Calls') }}</span>
                </label>

                <label style="display:flex; align-items:center; gap:0.5rem; cursor:pointer;">
                    <input type="checkbox" name="fallback_enabled" value="1" @checked(old('fallback_enabled', $setting->fallback_enabled))>
                    <span>{{ __('Automatic Fallback (if primary provider fails, try the other enabled provider)') }}</span>
                </label>
            </div>
        </div>

        {{-- Ollama Settings --}}
        <div class="crm-card crm-mb-2">
            <div class="crm-card-header" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:0.5rem;">
                <div>
                    <h2 class="crm-card-title" style="margin:0;">{{ __('Ollama (Local / Self-Hosted LLM)') }}</h2>
                </div>
                <button type="button" class="crm-btn crm-btn-secondary crm-btn-sm" id="test-ollama-btn">
                    {{ __('Test Ollama Connection') }}
                </button>
            </div>

            <div style="margin-bottom:0.85rem;">
                <label style="display:flex; align-items:center; gap:0.5rem; cursor:pointer;">
                    <input type="checkbox" name="ollama_enabled" value="1" @checked(old('ollama_enabled', $setting->ollama_enabled))>
                    <span>{{ __('Enable Ollama Provider') }}</span>
                </label>
            </div>

            <div class="crm-grid crm-grid-3" style="gap:0.85rem;">
                <div class="crm-form-group">
                    <label class="crm-label" for="ollama_base_url">{{ __('Ollama Base URL') }}</label>
                    <input id="ollama_base_url" class="crm-input" type="url" name="ollama_base_url"
                        value="{{ old('ollama_base_url', $setting->ollama_base_url) }}"
                        placeholder="http://127.0.0.1:11434" required>
                    <small class="crm-muted" style="display:block; margin-top:0.25rem; font-size:0.75rem;">
                        {{ __('Running in Docker? Use http://host.docker.internal:11434 (or localhost — auto-detected).') }}
                    </small>
                </div>

                <div class="crm-form-group">
                    <label class="crm-label" for="ollama_model">{{ __('Ollama Model') }}</label>
                    <input id="ollama_model" class="crm-input" type="text" name="ollama_model" list="ollama-models-datalist"
                        value="{{ old('ollama_model', $setting->ollama_model) }}"
                        placeholder="llama3.2" required>
                    <datalist id="ollama-models-datalist"></datalist>
                </div>

                <div class="crm-form-group">
                    <label class="crm-label" for="ollama_timeout_seconds">{{ __('Timeout (Seconds)') }}</label>
                    <input id="ollama_timeout_seconds" class="crm-input" type="number" min="5" max="300" name="ollama_timeout_seconds"
                        value="{{ old('ollama_timeout_seconds', $setting->ollama_timeout_seconds) }}" required>
                </div>
            </div>

            <div id="ollama-test-result" class="crm-muted" style="margin-top:0.6rem; font-size:0.875rem;"></div>
        </div>

        {{-- Remote API Settings --}}
        <div class="crm-card crm-mb-2">
            <div class="crm-card-header" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:0.5rem;">
                <div>
                    <h2 class="crm-card-title" style="margin:0;">{{ __('Remote API (OpenAI / OpenRouter / Groq / Compatible)') }}</h2>
                </div>
                <button type="button" class="crm-btn crm-btn-secondary crm-btn-sm" id="test-remote-btn">
                    {{ __('Test Remote API') }}
                </button>
            </div>

            <div style="margin-bottom:0.85rem;">
                <label style="display:flex; align-items:center; gap:0.5rem; cursor:pointer;">
                    <input type="checkbox" name="remote_enabled" value="1" @checked(old('remote_enabled', $setting->remote_enabled))>
                    <span>{{ __('Enable Remote API Provider') }}</span>
                </label>
            </div>

            <div class="crm-grid crm-grid-3" style="gap:0.85rem;">
                <div class="crm-form-group">
                    <label class="crm-label" for="remote_provider_label">{{ __('Provider Preset') }}</label>
                    <select id="remote_provider_label" class="crm-select" name="remote_provider_label" required>
                        <option value="openai" @selected(old('remote_provider_label', $setting->remote_provider_label) === 'openai')>OpenAI</option>
                        <option value="openrouter" @selected(old('remote_provider_label', $setting->remote_provider_label) === 'openrouter')>OpenRouter</option>
                        <option value="groq" @selected(old('remote_provider_label', $setting->remote_provider_label) === 'groq')>Groq</option>
                        <option value="together" @selected(old('remote_provider_label', $setting->remote_provider_label) === 'together')>Together AI</option>
                        <option value="custom" @selected(old('remote_provider_label', $setting->remote_provider_label) === 'custom')>Custom OpenAI-Compatible</option>
                    </select>
                </div>

                <div class="crm-form-group">
                    <label class="crm-label" for="remote_base_url">{{ __('API Base URL') }}</label>
                    <input id="remote_base_url" class="crm-input" type="url" name="remote_base_url"
                        value="{{ old('remote_base_url', $setting->remote_base_url) }}"
                        placeholder="https://api.openai.com/v1" required>
                </div>

                <div class="crm-form-group">
                    <label class="crm-label" for="remote_model">{{ __('Model Name') }}</label>
                    <input id="remote_model" class="crm-input" type="text" name="remote_model" list="remote-models-datalist"
                        value="{{ old('remote_model', $setting->remote_model) }}"
                        placeholder="gpt-4o-mini" required>
                    <datalist id="remote-models-datalist"></datalist>
                </div>

                <div class="crm-form-group">
                    <label class="crm-label" for="remote_api_key">{{ __('API Key (Encrypted at Rest)') }}</label>
                    <input id="remote_api_key" class="crm-input" type="password" name="remote_api_key"
                        autocomplete="new-password"
                        placeholder="{{ $setting->maskedRemoteApiKey() ? __('Saved: ') . $setting->maskedRemoteApiKey() : __('sk-...') }}">
                    @if($setting->maskedRemoteApiKey())
                        <label style="display:flex; align-items:center; gap:0.4rem; margin-top:0.35rem; font-size:0.8rem; cursor:pointer;">
                            <input type="checkbox" name="clear_remote_api_key" value="1">
                            <span>{{ __('Clear stored API key') }}</span>
                        </label>
                    @endif
                </div>

                <div class="crm-form-group">
                    <label class="crm-label" for="remote_timeout_seconds">{{ __('Timeout (Seconds)') }}</label>
                    <input id="remote_timeout_seconds" class="crm-input" type="number" min="5" max="120" name="remote_timeout_seconds"
                        value="{{ old('remote_timeout_seconds', $setting->remote_timeout_seconds) }}" required>
                </div>
            </div>

            <div id="remote-test-result" class="crm-muted" style="margin-top:0.6rem; font-size:0.875rem;"></div>
        </div>

        <div style="display:flex; justify-content:flex-end; gap:0.75rem;">
            <button type="submit" class="crm-btn crm-btn-primary">{{ __('Save LLM Settings') }}</button>
        </div>
    </form>
@endsection

@push('scripts')
<script>
(function () {
    const presetUrls = {
        openai: 'https://api.openai.com/v1',
        openrouter: 'https://openrouter.ai/api/v1',
        groq: 'https://api.groq.com/openai/v1',
        together: 'https://api.together.xyz/v1'
    };

    const presetSelect = document.getElementById('remote_provider_label');
    const remoteUrlInput = document.getElementById('remote_base_url');
    if (presetSelect && remoteUrlInput) {
        presetSelect.addEventListener('change', function () {
            if (presetUrls[this.value]) {
                remoteUrlInput.value = presetUrls[this.value];
            }
        });
    }

    async function testProvider(provider, resultEl, datalistEl) {
        resultEl.textContent = '{{ __("Testing connection…") }}';
        resultEl.style.color = 'inherit';

        const payload = {
            provider: provider,
            ollama_base_url: document.getElementById('ollama_base_url')?.value || '',
            remote_base_url: document.getElementById('remote_base_url')?.value || '',
            remote_api_key: document.getElementById('remote_api_key')?.value || ''
        };

        try {
            const res = await fetch('{{ route("ajax.superadmin.llm-settings.test") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                },
                body: JSON.stringify(payload)
            });

            const data = await res.json();
            resultEl.textContent = data.message || (res.ok ? 'OK' : 'Failed');
            resultEl.style.color = data.ok ? '#16a34a' : '#dc2626';

            if (Array.isArray(data.models) && datalistEl) {
                datalistEl.innerHTML = '';
                data.models.forEach(function (name) {
                    const opt = document.createElement('option');
                    opt.value = name;
                    datalistEl.appendChild(opt);
                });
            }
        } catch (err) {
            resultEl.textContent = '{{ __("Connection test failed.") }}';
            resultEl.style.color = '#dc2626';
        }
    }

    document.getElementById('test-ollama-btn')?.addEventListener('click', function () {
        testProvider('ollama', document.getElementById('ollama-test-result'), document.getElementById('ollama-models-datalist'));
    });

    document.getElementById('test-remote-btn')?.addEventListener('click', function () {
        testProvider('remote_api', document.getElementById('remote-test-result'), document.getElementById('remote-models-datalist'));
    });
})();
</script>
@endpush
