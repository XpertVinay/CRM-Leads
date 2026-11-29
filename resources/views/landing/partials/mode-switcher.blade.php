<section id="who-it-helps" class="lp-section">
    <div class="lp-container">
        <div class="lp-section-head lp-reveal" data-lp-reveal>
            <div class="lp-eyebrow">{{ __('Interactive Pipeline View') }}</div>
            <h2>{{ __('Switch Your Sales Mode in One Click') }}</h2>
            <p>{{ __('Pick B2B or B2C below to preview your live deal stages and actions.') }}</p>
        </div>

        <div style="text-align:center;">
            <div class="lp-mode-tabs" role="tablist" aria-label="{{ __('Business Types') }}">
                @foreach($workflowModes as $modeKey => $mode)
                    <button
                        type="button"
                        id="lp-mode-tab-{{ $modeKey }}"
                        class="lp-mode-tab {{ $loop->first ? 'is-active' : '' }}"
                        data-lp-mode-btn="{{ $modeKey }}"
                        role="tab"
                        aria-controls="lp-mode-panel-{{ $modeKey }}"
                        aria-selected="{{ $loop->first ? 'true' : 'false' }}"
                        tabindex="{{ $loop->first ? '0' : '-1' }}"
                    >{{ __($mode['tab_label']) }}</button>
                @endforeach
            </div>
        </div>

        @foreach($workflowModes as $modeKey => $mode)
            <div
                id="lp-mode-panel-{{ $modeKey }}"
                class="lp-mode-panel {{ $loop->first ? 'is-active' : '' }}"
                data-lp-mode-panel="{{ $modeKey }}"
                role="tabpanel"
                aria-labelledby="lp-mode-tab-{{ $modeKey }}"
                @unless($loop->first) hidden @endunless
            >
                <div>
                    <h3 class="lp-display" style="font-size:1.38rem;margin-bottom:0.85rem;">
                        {{ __($mode['heading']) }}
                    </h3>

                    @if(!empty($mode['preview']))
                        @php $preview = $mode['preview']; @endphp
                        <div class="lp-mode-preview lp-interactive-board" data-lp-stage-board>
                            <div class="lp-mode-preview-top">
                                <span class="lp-badge-soft">{{ __($preview['badge']) }}</span>
                                <small class="crm-muted">{{ __($preview['next_action']) }}</small>
                            </div>
                            <div class="lp-mode-preview-record">
                                <strong>{{ __($preview['record_title']) }}</strong>
                                <span>{{ __($preview['record_meta']) }}</span>
                            </div>
                            <div class="lp-stage-track" role="group" aria-label="{{ __('Sample pipeline stages') }}">
                                @foreach($preview['stages'] as $idx => $stage)
                                    <button
                                        type="button"
                                        class="lp-stage-chip lp-stage-btn {{ $idx === $preview['active_stage_index'] ? 'is-current' : ($idx < $preview['active_stage_index'] ? 'is-done' : '') }}"
                                        data-lp-stage-idx="{{ $idx }}"
                                    >
                                        <span class="lp-stage-dot"></span>
                                        <span>{{ __($stage) }}</span>
                                    </button>
                                @endforeach
                            </div>
                            <div class="lp-stage-progress" aria-hidden="true">
                                <i style="width:{{ (int) round((($preview['active_stage_index'] + 1) / max(1, count($preview['stages']))) * 100) }}%;"></i>
                            </div>
                        </div>
                    @endif

                    <div class="lp-pill-row" style="margin-top:1rem;">
                        @foreach($mode['bullets'] as $bullet)
                            <span class="lp-mini-check-pill">
                                <span class="material-symbols-outlined">check_circle</span>
                                <span>{{ __($bullet) }}</span>
                            </span>
                        @endforeach
                    </div>
                </div>

                <div class="lp-mode-steps">
                    @foreach($mode['steps'] as $stepIdx => $step)
                        <div class="lp-step-card lp-step-card-compact">
                            <span class="lp-step-num">{{ $stepIdx + 1 }}</span>
                            <div>
                                <strong>{{ __($step['title']) }}</strong>
                            </div>
                        </div>
                    @endforeach
                    <a href="{{ route('guide.workflow') }}#workflows" class="lp-inline-guide-link">
                        <span>{{ __('Read full B2B & B2C operational guide') }}</span>
                        <span class="material-symbols-outlined" style="font-size:17px;">arrow_forward</span>
                    </a>
                </div>
            </div>
        @endforeach
    </div>
</section>
