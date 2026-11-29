@php
    $defaultInd = $defaultIndustry;
@endphp

<section id="plans" class="lp-section">
    <div class="lp-container">
        <div class="lp-section-head lp-reveal" data-lp-reveal>
            <div class="lp-eyebrow">{{ __('Transparent Monthly Caps · Zero Unapproved Bills') }}</div>
            <h2>{{ __('Start Free. Upgrade Only When Deals Grow.') }}</h2>
            <p>{{ __('Only qualified /go/slug enquiries count—one ₹45K+ closed deal covers a full year of Starter.') }}</p>
        </div>

        <div class="lp-pricing-grid">
            @foreach($plans as $plan)
                @php
                    $leadBarPct = $plan['code'] === 'freemium' ? 18 : ($plan['code'] === 'starter' ? 42 : 95);
                    $seatBarPct = $plan['code'] === 'freemium' ? 20 : ($plan['code'] === 'starter' ? 40 : 100);
                @endphp
                <div class="lp-plan-card lp-reveal {{ !empty($plan['featured']) ? 'is-featured' : (!empty($plan['is_free']) ? 'is-free' : '') }}" data-lp-reveal>
                    @if(!empty($plan['ribbon']))
                        <span class="lp-plan-ribbon {{ !empty($plan['is_free']) ? 'is-free' : '' }}">{{ __($plan['ribbon']) }}</span>
                    @endif
                    <h3 class="lp-plan-name">{{ __($plan['name']) }}</h3>
                    <p class="crm-muted" style="margin:0;font-size:0.9rem;">{{ __($plan['description']) }}</p>

                    <div class="lp-plan-price">
                        <span class="lp-plan-amount">{{ $plan['price_formatted'] }}</span>
                        <span class="lp-plan-period">{{ __('/ month') }}</span>
                    </div>
                    <div class="lp-plan-tax-pill">
                        <span class="material-symbols-outlined"
                            style="font-size:15px;">{{ !empty($plan['is_free']) ? 'verified' : 'receipt_long' }}</span>
                        <span>{{ !empty($plan['is_free']) ? __('No card or mandate required') : __($tax['short_badge']) }}</span>
                    </div>
                    @if(empty($plan['is_free']) && !empty($featuredCoupon['code']))
                        <div class="lp-plan-promo-pill">
                            <span class="material-symbols-outlined" style="font-size:14px;">local_offer</span>
                            <span>{{ __('Month 1: :discount with :code', ['discount' => __($featuredCoupon['discount_label']), 'code' => $featuredCoupon['code']]) }}</span>
                        </div>
                    @endif

                    {{-- Visual Capacity Bars --}}
                    <div class="lp-plan-limits">
                        <div>
                            <span>{{ __('Qualified Leads Included') }}</span>
                            <strong>{{ __("Up to {$plan['lead_limit']} leads/month") }}</strong>
                        </div>
                        <div class="lp-bar-track" aria-hidden="true"><i class="lp-bar-anim" style="width:{{ $leadBarPct }}%;"></i></div>
                        <div style="margin-top:0.2rem;">
                            <span>{{ __('Team Seats Included') }}</span>
                            <strong>{{ __("Up to {$plan['user_limit']} " . ((int) $plan['user_limit'] === 1 ? 'user included' : 'users included')) }}</strong>
                        </div>
                        <div class="lp-bar-track" aria-hidden="true"><i class="lp-bar-anim" style="width:{{ $seatBarPct }}%;background:var(--crm-success);"></i></div>
                        <div style="margin-top:0.2rem;">
                            <span>{{ !empty($plan['is_free']) ? __('Campaigns & Tracking') : __('Extra Team Seat') }}</span>
                            <strong>{{ !empty($plan['is_free']) ? __('1 campaign · 2 tracking links') : __("{$plan['extra_user_formatted']} / user / month") }}</strong>
                        </div>
                    </div>

                    <ul class="lp-check-list lp-check-list-compact">
                        @foreach(array_slice($plan['features'], 0, 3) as $feature)
                            <li><span class="material-symbols-outlined">check_circle</span>
                                <span>{{ __($feature) }}</span>
                            </li>
                        @endforeach
                    </ul>

                    <div class="lp-plan-cta">
                        @php
                            $registerParams = ['plan' => $plan['code']];
                            if (empty($plan['is_free']) && !empty($featuredCoupon['code'])) {
                                $registerParams['coupon'] = $featuredCoupon['code'];
                            }
                        @endphp
                        <a href="{{ route('register', $registerParams) }}"
                            class="lp-btn-hero {{ !empty($plan['featured']) ? 'lp-btn-primary' : 'lp-btn-secondary' }}"
                            style="width:100%;justify-content:center;">
                            <span>{{ !empty($plan['is_free'])
                                ? __('Start Free — ₹0/mo')
                                : __('Choose :plan — :price/mo', ['plan' => __(ucfirst($plan['code'])), 'price' => $plan['price_formatted']]) }}</span>
                            <span class="material-symbols-outlined" style="font-size:18px;">arrow_forward</span>
                        </a>
                    </div>
                </div>
            @endforeach
        </div>

        {{-- Compact Tax & Legal Verification Strip --}}
        <div class="lp-tax-notice lp-reveal" data-lp-reveal role="note">
            <span class="material-symbols-outlined">verified_user</span>
            <div class="lp-tax-notice-row">
                <div>
                    <strong>{{ __('Flat Pricing · Razorpay UPI Autopay:') }}</strong>
                    <span>{{ $tax['gst_enabled'] ? __($tax['summary_note']) : __('No GST charged currently — flat listed pricing with zero hidden tax.') }}</span>
                </div>
                <a href="{{ route('legal.verification') }}" class="lp-inline-guide-link">
                    <span>{{ __('Billing & Legal Verification') }}</span>
                    <span class="material-symbols-outlined" style="font-size:17px;">arrow_forward</span>
                </a>
            </div>
        </div>

        {{-- Compact Visual WhatsApp 2-Mode Toggle Card --}}
        <div class="lp-wa-clarity-card lp-reveal" data-lp-reveal>
            <div class="lp-wa-switch-bar">
                <div>
                    <h3 style="margin:0 0 0.2rem;">{{ __('WhatsApp Billing Mode') }}</h3>
                    <span class="crm-muted" style="font-size:0.88rem;">{{ __('Switch between Day-1 existing number and Official Meta API.') }}</span>
                </div>
                <div class="lp-wa-mode-pills" role="tablist" aria-label="{{ __('WhatsApp Modes') }}">
                    <button type="button" class="lp-wa-mode-btn is-active" data-lp-wa-mode="existing" role="tab" aria-selected="true">
                        {{ __('Existing Number (₹0)') }}
                    </button>
                    <button type="button" class="lp-wa-mode-btn" data-lp-wa-mode="meta" role="tab" aria-selected="false">
                        {{ __('Meta Cloud API') }}
                    </button>
                </div>
            </div>
            <div class="lp-wa-mode-panels">
                <div class="lp-wa-option is-active" data-lp-wa-panel="existing">
                    <div>
                        <strong>{{ __('1. Start Day 1 on Your Existing WhatsApp Number') }}</strong>
                        <p>{{ __('Zero Meta approval needed—instant lead alerts and 1-tap WhatsApp replies.') }}</p>
                    </div>
                    <span class="lp-wa-fee-tag">{{ __('₹0 extra API fee') }}</span>
                </div>
                <div class="lp-wa-option" data-lp-wa-panel="meta" hidden>
                    <div>
                        <strong>{{ __('2. Optional Official Meta Cloud API & Coexistence') }}</strong>
                        <p>{{ __('Connect WABA anytime for shared team inbox & templates.') }}</p>
                    </div>
                    <span class="lp-wa-fee-tag is-meta">{{ __('Meta charges billed separately by Meta') }}</span>
                </div>
            </div>
            <div style="margin-top:0.75rem;text-align:right;">
                <a href="{{ route('legal.billing') }}#whatsapp-billing" class="lp-inline-guide-link">
                    <span>{{ __('Verify WhatsApp & Meta Billing Policy') }}</span>
                    <span class="material-symbols-outlined" style="font-size:17px;">arrow_forward</span>
                </a>
            </div>
        </div>

        {{-- Interactive Animated Quota Shield Simulator + Industry Rate Calculator --}}
        <div class="lp-overage-box lp-reveal" data-lp-reveal>
            <div class="lp-overage-grid">
                <div class="lp-quota-sim" data-lp-quota-sim>
                    <div class="lp-eyebrow" style="margin-bottom:0.55rem;">{{ __('Interactive Cap Simulator') }}</div>
                    <h3 class="lp-display" style="font-size:1.25rem;margin-bottom:0.35rem;">
                        {{ __('See 80% / 100% Cap Protection Live') }}
                    </h3>
                    <p class="crm-muted" style="font-size:0.86rem;margin:0 0 0.9rem;">
                        {{ __('Tap a usage level to preview automatic Org Admin alerts and auto-pause.') }}
                    </p>

                    <div class="lp-sim-presets" role="group" aria-label="{{ __('Quota Usage Presets') }}">
                        <button type="button" class="lp-sim-btn" data-lp-sim-level="50">50% {{ __('Active') }}</button>
                        <button type="button" class="lp-sim-btn is-active" data-lp-sim-level="80">80% {{ __('Alert') }}</button>
                        <button type="button" class="lp-sim-btn" data-lp-sim-level="100">100% {{ __('Paused') }}</button>
                    </div>

                    <div class="lp-sim-meter-card">
                        <div class="lp-sim-meter-head">
                            <span data-lp-sim-status-label>{{ __('80% Early Warning Triggered') }}</span>
                            <strong data-lp-sim-count>20 / 25 {{ __('leads') }}</strong>
                        </div>
                        <div class="lp-sim-track">
                            <div class="lp-sim-fill is-warn" data-lp-sim-bar style="width:80%;"></div>
                        </div>
                        <div class="lp-sim-channels" aria-label="{{ __('Alert channels') }}">
                            <span class="lp-channel-pill is-lit" data-lp-sim-channel><span class="material-symbols-outlined">mail</span> {{ __('Email') }}</span>
                            <span class="lp-channel-pill is-lit" data-lp-sim-channel><span class="material-symbols-outlined">sms</span> {{ __('SMS') }}</span>
                            <span class="lp-channel-pill is-lit" data-lp-sim-channel><span class="material-symbols-outlined">chat</span> {{ __('WhatsApp') }}</span>
                            <span class="lp-channel-pill is-lit" data-lp-sim-channel><span class="material-symbols-outlined">notifications</span> {{ __('Push') }}</span>
                        </div>
                        <div class="lp-sim-shield-note" data-lp-sim-note>
                            {{ __('Org Admin notified via Email, SMS, WhatsApp & Push. Capture stays active.') }}
                        </div>
                    </div>
                </div>

                <div class="lp-industry-panel">
                    <div class="lp-industry-head">
                        <span>{{ __('Check Extra Lead Top-Up Rates by Industry') }}</span>
                        <small>{{ __('Tap your industry to compare Starter vs. Gold rates') }}</small>
                    </div>

                    <div class="lp-industry-pills" role="tablist" aria-label="{{ __('Select your industry') }}">
                        @foreach($industries as $indKey => $ind)
                            <button type="button" id="lp-industry-tab-{{ $indKey }}"
                                class="lp-industry-pill {{ $indKey === $defaultIndustryKey ? 'is-active' : '' }}"
                                data-lp-industry="{{ $indKey }}" role="tab" aria-controls="lp-industry-result"
                                aria-selected="{{ $indKey === $defaultIndustryKey ? 'true' : 'false' }}"
                                tabindex="{{ $indKey === $defaultIndustryKey ? '0' : '-1' }}">{{ __($ind['pill']) }}</button>
                        @endforeach
                    </div>

                    <div id="lp-industry-result" class="lp-industry-result-card" data-lp-industry-result aria-live="polite">
                        <div class="lp-industry-selected-head">
                            <div class="lp-industry-selected-name" data-lp-industry-label>
                                {{ __($defaultInd['label'] ?? 'Software & IT Services') }}
                            </div>
                            <span class="lp-industry-tax-tag">{{ __($tax['short_badge']) }}</span>
                        </div>
                        <div class="lp-rate-compare">
                            <div class="lp-rate-tier">
                                <span>{{ __('Starter Plan') }}</span>
                                <strong data-lp-rate-starter>₹{{ number_format((int) ($defaultInd['starter_lead'] ?? 300)) }}{{ __(' / extra lead') }}</strong>
                                <small data-lp-seat-starter style="display:block;font-size:0.85rem;color:var(--crm-muted);margin-top:0.2rem;">₹{{ number_format((int) ($defaultInd['starter_seat'] ?? 900)) }}{{ __(' / extra user / mo') }}</small>
                            </div>
                            <div class="lp-rate-tier is-gold">
                                <span>{{ __('Gold Plan') }}</span>
                                <strong data-lp-rate-gold>₹{{ number_format((int) ($defaultInd['gold_lead'] ?? 220)) }}{{ __(' / extra lead') }}</strong>
                                <small data-lp-seat-gold style="display:block;font-size:0.85rem;color:var(--crm-muted);margin-top:0.2rem;">₹{{ number_format((int) ($defaultInd['gold_seat'] ?? 700)) }}{{ __(' / extra user / mo') }}</small>
                            </div>
                        </div>
                        <div class="lp-industry-context">
                            <div><strong>{{ __('Fields:') }}</strong> <span data-lp-industry-fields>{{ __($defaultInd['fields_hint'] ?? '') }}</span></div>
                            <div><strong>{{ __('Stage:') }}</strong> <span data-lp-industry-stage>{{ __($defaultInd['sample_stage'] ?? '') }}</span></div>
                        </div>
                        <p class="lp-rate-note">
                            {{ __('Top-ups run only when an Org Admin approves them.') }}
                            <a href="{{ route('legal.billing') }}#quota-pause">{{ __('Full top-up rules') }} →</a>
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
