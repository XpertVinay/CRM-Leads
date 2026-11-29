<section id="who-it-helps" class="lp-section">
    <div class="lp-container">
        <div class="lp-section-head">
            <h2>{{ __('One Workspace for B2B Bulk Deals & Fast B2C Enquiries') }}</h2>
            <p>{{ __('Pick how you sell below to see how :brand fits your daily workflow.', ['brand' => $brandName]) }}</p>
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
                    <h3 class="lp-display" style="font-size:1.5rem;margin-bottom:0.65rem;">
                        {{ __($mode['heading']) }}
                    </h3>
                    <p class="crm-muted" style="line-height:1.65;">
                        {{ __($mode['summary']) }}
                    </p>
                    <ul class="lp-check-list">
                        @foreach($mode['bullets'] as $bullet)
                            <li><span class="material-symbols-outlined">check_circle</span>
                                {{ __($bullet) }}
                            </li>
                        @endforeach
                    </ul>

                    @if(!empty($mode['preview']))
                        @php $preview = $mode['preview']; @endphp
                        <div class="lp-mode-preview">
                            <div class="lp-mode-preview-top">
                                <span class="lp-badge-soft">{{ __($preview['badge']) }}</span>
                                <small class="crm-muted">{{ __($preview['next_action']) }}</small>
                            </div>
                            <div class="lp-mode-preview-record">
                                <strong>{{ __($preview['record_title']) }}</strong>
                                <span>{{ __($preview['record_meta']) }}</span>
                            </div>
                            <div class="lp-stage-track" aria-label="{{ __('Sample pipeline stages') }}">
                                @foreach($preview['stages'] as $idx => $stage)
                                    <span class="lp-stage-chip {{ $idx === $preview['active_stage_index'] ? 'is-current' : ($idx < $preview['active_stage_index'] ? 'is-done' : '') }}">
                                        {{ __($stage) }}
                                    </span>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>

                <div class="lp-mode-steps">
                    @foreach($mode['steps'] as $stepIdx => $step)
                        <div class="lp-step-card">
                            <span class="lp-step-num">{{ $stepIdx + 1 }}</span>
                            <div>
                                <strong>{{ __($step['title']) }}</strong>
                                <div class="crm-muted" style="font-size:0.9rem;">
                                    {{ __($step['desc']) }}
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endforeach
    </div>
</section>
