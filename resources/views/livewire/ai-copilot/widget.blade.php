{{-- ============================================================
     RELX AI Copilot Widget
     Livewire 3 component — works inside layouts/crm.blade.php
     ============================================================ --}}
<div
    id="relx-copilot-root"
    wire:ignore.self
    x-data="relxCopilot()"
    x-init="init()"
    @copilot-navigate.window="navigateTo($event.detail)"
    @copilot-process.window="$wire.processMessage($event.detail.message)"
>

    {{-- ── Floating Action Button ───────────────────────────────────────── --}}
    <button
        id="relx-copilot-fab"
        class="relx-copilot-fab"
        @click="$wire.toggleOpen()"
        :class="{ 'relx-copilot-fab--open': $wire.isOpen }"
        :aria-expanded="$wire.isOpen"
        aria-label="{{ __('Open RELX AI Copilot') }}"
        title="{{ __('RELX AI Copilot') }}"
    >
        <span class="material-symbols-outlined relx-copilot-fab-icon" aria-hidden="true">
            smart_toy
        </span>
        @if($unreadCount > 0)
            <span class="relx-copilot-badge">{{ $unreadCount }}</span>
        @endif
    </button>

    {{-- ── Copilot Panel ────────────────────────────────────────────────── --}}
    <div
        id="relx-copilot-panel"
        class="relx-copilot-panel"
        :class="{ 'relx-copilot-panel--open': $wire.isOpen, 'relx-copilot-panel--minimized': minimized }"
        role="dialog"
        aria-modal="false"
        aria-label="{{ __('RELX AI Copilot') }}"
        x-show="$wire.isOpen"
        x-cloak
        style="display: none;"
        x-transition:enter="relx-copilot-enter"
        x-transition:enter-start="relx-copilot-enter-start"
        x-transition:enter-end="relx-copilot-enter-end"
        x-transition:leave="relx-copilot-leave"
        x-transition:leave-start="relx-copilot-leave-start"
        x-transition:leave-end="relx-copilot-leave-end"
    >

        {{-- Header --}}
        <div class="relx-copilot-header">
            <div class="relx-copilot-header-brand">
                <span class="material-symbols-outlined" style="font-size:20px;color:#6366f1" aria-hidden="true">smart_toy</span>
                <div>
                    <div class="relx-copilot-header-title">{{ __('RELX AI Copilot') }}</div>
                    <div class="relx-copilot-header-sub" wire:loading.class="relx-copilot-typing-sub">
                        <span wire:loading.remove>{{ __('Your intelligent CRM assistant') }}</span>
                        <span wire:loading class="relx-copilot-thinking">
                            <span></span><span></span><span></span>
                            {{ __('Thinking…') }}
                        </span>
                    </div>
                </div>
            </div>
            <div class="relx-copilot-header-actions">
                <button
                    type="button"
                    class="relx-copilot-icon-btn"
                    @click="minimized = !minimized"
                    :title="minimized ? '{{ __('Expand') }}' : '{{ __('Minimize') }}'"
                    :aria-label="minimized ? '{{ __('Expand') }}' : '{{ __('Minimize') }}'"
                >
                    <span class="material-symbols-outlined" x-text="minimized ? 'expand_less' : 'remove'" style="font-size:18px;"></span>
                </button>
                <button
                    type="button"
                    class="relx-copilot-icon-btn"
                    wire:click="clearHistory"
                    title="{{ __('Clear chat') }}"
                    aria-label="{{ __('Clear chat history') }}"
                >
                    <span class="material-symbols-outlined" style="font-size:18px;">delete_sweep</span>
                </button>
                <button
                    type="button"
                    class="relx-copilot-icon-btn"
                    wire:click="toggleOpen"
                    title="{{ __('Close') }}"
                    aria-label="{{ __('Close RELX AI Copilot') }}"
                >
                    <span class="material-symbols-outlined" style="font-size:18px;">close</span>
                </button>
            </div>
        </div>

        {{-- Context Bar --}}
        @if($currentRoute)
            <div class="relx-copilot-context-bar">
                <span class="material-symbols-outlined" style="font-size:14px;" aria-hidden="true">location_on</span>
                <span>{{ __('Current page:') }} <strong>{{ ucwords(str_replace(['-', '.'], [' ', ' › '], $currentRoute)) }}</strong></span>
            </div>
        @endif

        {{-- Messages Feed --}}
        <div
            id="relx-copilot-messages"
            class="relx-copilot-messages"
            x-ref="messagesContainer"
            x-show="!minimized"
        >

            {{-- Welcome screen --}}
            @if($showWelcome && empty($messages))
                <div class="relx-copilot-welcome">
                    <div class="relx-copilot-welcome-icon">
                        <span class="material-symbols-outlined">smart_toy</span>
                    </div>
                    <h3>{{ __('Hi! I\'m your RELX AI Copilot') }} 👋</h3>
                    <p>{{ __('I can help you navigate RELXCRM, manage leads, create tracking links, analyze campaigns, and much more.') }}</p>
                    <p class="relx-copilot-welcome-hint">{{ __('Try asking me something in English, Hindi, or Hinglish!') }}</p>
                </div>
            @endif

            {{-- Message bubbles --}}
            @foreach($messages as $index => $msg)
                <div
                    class="relx-copilot-message relx-copilot-message--{{ $msg['role'] }}"
                    wire:key="msg-{{ $index }}"
                >

                    @if($msg['role'] === 'assistant')
                        <div class="relx-copilot-avatar">
                            <span class="material-symbols-outlined" style="font-size:16px;">smart_toy</span>
                        </div>
                    @endif

                    <div class="relx-copilot-bubble">

                        {{-- Agent name badge --}}
                        @if(! empty($msg['agentName']) && $msg['role'] === 'assistant')
                            <div class="relx-copilot-agent-badge">{{ $msg['agentName'] }}</div>
                        @endif

                        {{-- Main content (markdown-safe) --}}
                        <div class="relx-copilot-bubble-text">
                            {!! \Illuminate\Support\Str::of($msg['content'])->markdown()->toHtmlString() !!}
                        </div>

                        {{-- Navigate action card --}}
                        @if(($msg['type'] ?? 'text') === 'navigate' && isset($msg['action']))
                            <div class="relx-copilot-action-card">
                                <a
                                    href="{{ $msg['action']['url'] ?? '#' }}"
                                    class="relx-copilot-btn relx-copilot-btn--primary"
                                    @click.prevent="navigateTo({ url: '{{ $msg['action']['url'] ?? '#' }}', highlight: '{{ $msg['action']['highlight'] ?? '' }}' })"
                                >
                                    <span class="material-symbols-outlined" style="font-size:16px;" aria-hidden="true">arrow_forward</span>
                                    {{ __('Take me there') }}
                                </a>
                            </div>
                        @endif

                        {{-- Data table --}}
                        @if(($msg['type'] ?? 'text') === 'data_table' && isset($msg['action']['rows']))
                            <div class="relx-copilot-data-table-wrap">
                                <table class="relx-copilot-data-table">
                                    <thead>
                                        <tr>
                                            @foreach($msg['action']['columns'] ?? [] as $col)
                                                <th>{{ $col }}</th>
                                            @endforeach
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($msg['action']['rows'] as $row)
                                            <tr>
                                                @foreach($row as $cell)
                                                    <td>{{ $cell }}</td>
                                                @endforeach
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                                @if(isset($msg['action']['viewAction']))
                                    <a href="{{ $msg['action']['viewAction']['url'] }}" class="relx-copilot-table-link">
                                        {{ $msg['action']['viewAction']['label'] }}
                                        <span class="material-symbols-outlined" style="font-size:14px;">open_in_new</span>
                                    </a>
                                @endif
                            </div>
                        @endif

                        {{-- Checklist --}}
                        @if(($msg['type'] ?? 'text') === 'checklist' && isset($msg['action']['steps']))
                            <ul class="relx-copilot-checklist">
                                @foreach($msg['action']['steps'] as $step)
                                    <li class="{{ ($step['done'] ?? false) ? 'relx-copilot-checklist-done' : '' }}">
                                        <span class="material-symbols-outlined relx-copilot-check-icon">
                                            {{ ($step['done'] ?? false) ? 'check_circle' : 'radio_button_unchecked' }}
                                        </span>
                                        <div>
                                            <strong>{{ $step['title'] }}</strong>
                                            <div class="relx-copilot-checklist-desc">{{ $step['description'] }}</div>
                                            @if(isset($step['action']))
                                                <a href="{{ $step['action']['url'] }}" class="relx-copilot-checklist-link">
                                                    {{ $step['action']['label'] }}
                                                </a>
                                            @endif
                                        </div>
                                    </li>
                                @endforeach
                            </ul>
                        @endif

                        {{-- Inline form (tracking link etc.) --}}
                        @if(($msg['type'] ?? 'text') === 'create_form' && isset($msg['action']['fields']))
                            @php
                                $initialFormData = [];
                                foreach ($msg['action']['fields'] as $f) {
                                    $initialFormData[$f['name']] = $f['value'] ?? '';
                                }
                            @endphp
                            <form
                                class="relx-copilot-inline-form"
                                x-data="{ formData: @js($initialFormData) }"
                                @submit.prevent="$wire.executeFormAction('{{ $msg['action']['formType'] }}', formData)"
                            >
                                @foreach($msg['action']['fields'] as $field)
                                    <div class="relx-copilot-form-field">
                                        <label>
                                            {{ $field['label'] }}
                                            @if($field['required'] ?? false)<span class="relx-copilot-required">*</span>@endif
                                        </label>

                                        @if($field['type'] === 'select')
                                            <select
                                                x-model="formData['{{ $field['name'] }}']"
                                                class="relx-copilot-input"
                                                {{ ($field['required'] ?? false) ? 'required' : '' }}
                                            >
                                                <option value="">{{ __('Select…') }}</option>
                                                @foreach($field['options'] ?? [] as $opt)
                                                    <option value="{{ $opt['value'] }}" {{ ($field['value'] ?? '') === $opt['value'] ? 'selected' : '' }}>
                                                        {{ $opt['label'] }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        @else
                                            <input
                                                type="{{ $field['type'] }}"
                                                x-model="formData['{{ $field['name'] }}']"
                                                placeholder="{{ $field['placeholder'] ?? '' }}"
                                                class="relx-copilot-input"
                                                {{ ($field['required'] ?? false) ? 'required' : '' }}
                                            >
                                        @endif
                                    </div>
                                @endforeach
                                <button type="submit" class="relx-copilot-btn relx-copilot-btn--primary relx-copilot-btn--full">
                                    <span class="material-symbols-outlined" style="font-size:16px;">add_link</span>
                                    {{ $msg['action']['submitLabel'] ?? __('Submit') }}
                                </button>
                            </form>
                        @endif

                        {{-- Copy action --}}
                        @if(isset($msg['action']['type']) && $msg['action']['type'] === 'copy')
                            <button
                                type="button"
                                class="relx-copilot-btn relx-copilot-btn--ghost relx-copilot-btn--sm"
                                @click="copyToClipboard('{{ $msg['action']['text'] }}')"
                            >
                                <span class="material-symbols-outlined" style="font-size:14px;">content_copy</span>
                                {{ __('Copy Link') }}
                            </button>
                        @endif

                        {{-- Feedback (assistant messages only) --}}
                        @if($msg['role'] === 'assistant')
                            <div class="relx-copilot-feedback">
                                @if(isset($msg['feedback']))
                                    <span class="relx-copilot-feedback-done">
                                        {{ $msg['feedback'] === 'helpful' ? '👍 Thanks!' : '👎 Noted' }}
                                    </span>
                                @else
                                    <span class="relx-copilot-feedback-label">{{ __('Helpful?') }}</span>
                                    <button type="button" class="relx-copilot-feedback-btn" wire:click="submitFeedback({{ $index }}, true)" title="{{ __('Yes, helpful') }}">👍</button>
                                    <button type="button" class="relx-copilot-feedback-btn" wire:click="submitFeedback({{ $index }}, false)" title="{{ __('Not helpful') }}">👎</button>
                                @endif
                            </div>
                        @endif

                    </div>{{-- /.relx-copilot-bubble --}}
                </div>{{-- /.relx-copilot-message --}}
            @endforeach

            {{-- Loading indicator --}}
            <div class="relx-copilot-message relx-copilot-message--assistant" wire:loading>
                <div class="relx-copilot-avatar">
                    <span class="material-symbols-outlined" style="font-size:16px;">smart_toy</span>
                </div>
                <div class="relx-copilot-bubble relx-copilot-bubble--typing">
                    <span class="relx-copilot-dot"></span>
                    <span class="relx-copilot-dot"></span>
                    <span class="relx-copilot-dot"></span>
                </div>
            </div>

        </div>{{-- /.relx-copilot-messages --}}

        {{-- Quick Actions Strip --}}
        @if(! $isLoading && ! empty($quickActions))
            <div class="relx-copilot-quick-actions" x-show="!minimized">
                @foreach(array_slice($quickActions, 0, 4) as $action)
                    <button
                        type="button"
                        class="relx-copilot-chip"
                        wire:click="quickAction('{{ $action }}')"
                        wire:key="chip-{{ Str::slug($action) }}"
                    >{{ $action }}</button>
                @endforeach
            </div>
        @endif

        {{-- Input Bar --}}
        <div class="relx-copilot-input-bar" x-show="!minimized">
            <div class="relx-copilot-input-wrap">
                {{-- Voice input button --}}
                <button
                    type="button"
                    class="relx-copilot-voice-btn"
                    @click="startVoiceInput()"
                    :class="{ 'relx-copilot-voice-btn--active': isListening }"
                    title="{{ __('Voice input') }}"
                    aria-label="{{ __('Start voice input') }}"
                >
                    <span class="material-symbols-outlined" style="font-size:18px;" x-text="isListening ? 'mic_off' : 'mic'"></span>
                </button>

                <input
                    type="text"
                    wire:model="inputMessage"
                    class="relx-copilot-text-input"
                    placeholder="{{ __('Ask me anything… (English, Hindi, Hinglish)') }}"
                    @keydown.enter.prevent="$wire.sendMessage()"
                    @keydown.escape="$wire.toggleOpen()"
                    x-ref="textInput"
                    :disabled="$wire.isLoading"
                    autocomplete="off"
                    maxlength="500"
                >

                <button
                    type="button"
                    class="relx-copilot-send-btn"
                    wire:click="sendMessage"
                    :disabled="$wire.isLoading || !$wire.inputMessage.trim()"
                    title="{{ __('Send') }}"
                    aria-label="{{ __('Send message') }}"
                >
                    <span class="material-symbols-outlined" style="font-size:18px;">send</span>
                </button>
            </div>
        </div>

    </div>{{-- /.relx-copilot-panel --}}

</div>{{-- /#relx-copilot-root --}}

@push('scripts')
<script>
function relxCopilot() {
    return {
        minimized: false,
        isListening: false,
        recognition: null,

        init() {
            // Auto-scroll to bottom on message update
            this.$watch('$wire.messages', () => {
                this.$nextTick(() => this.scrollToBottom());
            });

            // Track current route for context
            this.updateContext();
            window.addEventListener('popstate', () => this.updateContext());
        },

        scrollToBottom() {
            const container = this.$refs.messagesContainer;
            if (container) {
                container.scrollTop = container.scrollHeight;
            }
        },

        navigateTo({ url, highlight }) {
            if (! url) return;

            // Navigate using Livewire wire:navigate or regular navigation
            if (window.Livewire) {
                window.location.href = url;
            } else {
                window.location.href = url;
            }

            // Highlight element after navigation (delayed)
            if (highlight) {
                setTimeout(() => {
                    const el = document.querySelector(highlight);
                    if (el) {
                        el.classList.add('relx-copilot-highlight');
                        el.scrollIntoView({ behavior: 'smooth', block: 'center' });
                        setTimeout(() => el.classList.remove('relx-copilot-highlight'), 3000);
                    }
                }, 800);
            }

            // Minimize panel after navigation
            setTimeout(() => { this.minimized = true; }, 400);
        },

        updateContext() {
            const route = document.body.dataset.route || '';
            const url   = window.location.pathname;
            if (this.$wire) {
                this.$wire.updateContext(route, url);
            }
        },

        copyToClipboard(text) {
            if (navigator.clipboard) {
                navigator.clipboard.writeText(text).then(() => {
                    this.showToast('{{ __('Copied to clipboard!') }}');
                });
            } else {
                const el = document.createElement('textarea');
                el.value = text;
                document.body.appendChild(el);
                el.select();
                document.execCommand('copy');
                document.body.removeChild(el);
                this.showToast('{{ __('Copied!') }}');
            }
        },

        showToast(msg) {
            const toast = document.createElement('div');
            toast.className = 'relx-copilot-toast';
            toast.textContent = msg;
            document.body.appendChild(toast);
            setTimeout(() => toast.classList.add('relx-copilot-toast--show'), 10);
            setTimeout(() => { toast.classList.remove('relx-copilot-toast--show'); setTimeout(() => toast.remove(), 300); }, 2500);
        },

        startVoiceInput() {
            if (! ('webkitSpeechRecognition' in window || 'SpeechRecognition' in window)) {
                this.showToast('{{ __('Voice input not supported in this browser.') }}');
                return;
            }

            if (this.isListening) {
                this.recognition?.stop();
                this.isListening = false;
                return;
            }

            const SpeechRecognition = window.SpeechRecognition || window.webkitSpeechRecognition;
            this.recognition = new SpeechRecognition();
            const docLang = document.documentElement.lang || 'en-IN';
            this.recognition.lang = (docLang === 'hi-Latn' || docLang === 'hi') ? 'hi-IN' : docLang;
            this.recognition.continuous = false;
            this.recognition.interimResults = false;

            this.recognition.onstart  = () => { this.isListening = true; };
            this.recognition.onend    = () => { this.isListening = false; };
            this.recognition.onerror  = () => { this.isListening = false; };
            this.recognition.onresult = (event) => {
                const transcript = event.results[0][0].transcript;
                this.$wire.set('inputMessage', transcript);
                setTimeout(() => this.$wire.sendMessage(), 200);
            };

            this.recognition.start();
        },
    };
}
</script>
@endpush
