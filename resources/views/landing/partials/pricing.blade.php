@php
    $defaultInd = $defaultIndustry;
@endphp

<section id="plans" class="lp-section">
    <div class="lp-container">
        <div class="lp-section-head">
            <div class="lp-eyebrow">{{ __('Transparent Monthly Caps · Zero Unapproved Bills') }}</div>
            <h2>{{ __('Start Free Forever. Scale Only When Pipeline Revenue Grows.') }}</h2>
            <p>{{ __('Built for high-intent B2B and consultative B2C pipelines—not bulk spam. Only qualified /go/slug enquiries count toward your cap, and one closed ₹45K+ deal covers an entire year of Starter.') }}</p>
        </div>

        <div class="lp-pricing-grid">
            @foreach($plans as $plan)
                    <div
                        class="lp-plan-card {{ !empty($plan['featured']) ? 'is-featured' : (!empty($plan['is_free']) ? 'is-free' : '') }}">
                        @if(!empty($plan['ribbon']))
                            <span
                                class="lp-plan-ribbon {{ !empty($plan['is_free']) ? 'is-free' : '' }}">{{ __($plan['ribbon']) }}</span>
                        @endif
                        <h3 class="lp-plan-name">{{ __($plan['name']) }}</h3>
                        <p class="crm-muted" style="margin:0;">{{ __($plan['description']) }}</p>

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

                        <div class="lp-plan-limits">
                            <div>
                                <span>{{ __('Qualified Leads Included') }}</span>
                                <strong>{{ __("Up to {$plan['lead_limit']} leads/month") }}</strong>
                            </div>
                            <div>
                                <span>{{ __('Team Seats Included') }}</span>
                                <strong>{{ __("Up to {$plan['user_limit']} " . ((int) $plan['user_limit'] === 1 ? 'user included' : 'users included')) }}</strong>
                            </div>
                            <div>
                                <span>{{ !empty($plan['is_free']) ? __('Campaigns & Tracking') : __('Extra Team Seat') }}</span>
                                <strong>{{ !empty($plan['is_free']) ? __('1 campaign · 2 tracking links') : __("{$plan['extra_user_formatted']} / user / month") }}</strong>
                            </div>
                        </div>

                        <ul class="lp-check-list">
                            @foreach($plan['features'] as $feature)
                                <li><span class="material-symbols-outlined">check_circle</span>
                                    {{ __($feature) }}
                                </li>
                            @endforeach
                        </ul>

                        @if(!empty($plan['is_free']))
                            <p class="lp-plan-upgrade-hint">
                                {{ __('Best for testing 1 campaign solo. Upgrade to Starter when you add a 2nd rep, unlimited tracking links, or CSV exports.') }}
                            </p>
                        @endif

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
                : __("Choose " . ucfirst($plan['code']) . " — {$plan['price_formatted']}/mo") }}</span>
                                <span class="material-symbols-outlined" style="font-size:18px;">arrow_forward</span>
                            </a>
                        </div>
                    </div>
            @endforeach
        </div>

        <div class="lp-tax-notice" role="note">
            <span class="material-symbols-outlined">info</span>
            <div>
                <strong>{{ __('Flat Pricing & Zero Hidden Tax:') }}</strong>
                <span>{{ $tax['gst_enabled'] ? __($tax['summary_note']) : __('No GST charged currently — flat listed pricing with zero hidden tax added at checkout.') }}</span>
                <span>{{ __('Pay securely via Razorpay UPI Autopay, Cards, or NetBanking · Cancel anytime · New Org Admin company registrations can apply Cycle 1 promo codes like FESTIVE500 at checkout.') }}</span>
            </div>
        </div>

        {{-- WhatsApp Billing Separation & Existing Number vs Official API --}}
        <div class="lp-wa-clarity-card">
            <div class="lp-wa-clarity-head">
                <h3>{{ __('Start With Your Existing WhatsApp Number or Connect Official Meta API') }}</h3>
                <p class="crm-muted">
                    {{ __('RELXCRM subscription & top-up fees cover your CRM workspace only. Third-party Meta WhatsApp Business API charges are separate.') }}
                </p>
            </div>
            <div class="lp-wa-clarity-grid">
                <div class="lp-wa-option">
                    <strong>1. {{ __('Start Immediately (Existing WhatsApp Number)') }}</strong>
                    <p>{{ __('Zero Meta API approval needed on Day 1. Capture leads from ads/forms, get instant alerts, and open one-tap WhatsApp replies from your existing business number.') }}
                    </p>
                    <span class="lp-wa-fee-tag">{{ __('₹0 extra API fee') }}</span>
                </div>
                <div class="lp-wa-option">
                    <strong>2. {{ __('Official Meta WhatsApp Cloud API & Coexistence') }}</strong>
                    <p>{{ __('Connect your WABA ID & Phone Number ID anytime for a shared team inbox, approved templates, and Coexistence echo sync. Free 24-hour customer reply window; Meta template fees (if used) are billed directly by Meta.') }}
                    </p>
                    <span class="lp-wa-fee-tag is-meta">{{ __('Meta charges billed separately by Meta') }}</span>
                </div>
            </div>
        </div>

        {{-- Quota Protection & Interactive Industry Overage Switcher --}}
        <div class="lp-overage-box">
            <div class="lp-overage-grid">
                <div>
                    <div class="lp-eyebrow" style="margin-bottom:0.65rem;">{{ __('No Surprise Bills') }}</div>
                    <h3 class="lp-display" style="font-size:1.3rem;margin-bottom:0.65rem;">
                        {{ __('What Happens When Your Monthly Lead Limit Fills Up?') }}
                    </h3>
                    <ul class="lp-protection-list">
                        <li>
                            <span class="material-symbols-outlined">notifications_active</span>
                            <div>
                                <strong>{{ __('80% Early Warning:') }}</strong>
                                {{ __('The Business Owner (Org Admin) gets alerted at 80% and 100% usage via') }}
                                <strong>{{ __('Email, SMS, WhatsApp, and Push') }}</strong> {{ __('so you are never caught off guard mid-campaign.') }}
                            </div>
                        </li>
                        <li>
                            <span class="material-symbols-outlined">pause_circle</span>
                            <div>
                                <strong>{{ __('100% Auto-Pause (Never Auto-Billed):') }}</strong>
                                {{ __('Metered lead capture pauses at 100% so no unapproved overage charge is ever generated behind your back.') }}
                            </div>
                        </li>
                        <li>
                            <span class="material-symbols-outlined">bolt</span>
                            <div>
                                <strong>{{ __('One-Tap Org Admin Resume:') }}</strong>
                                {{ __('Need weekend or festive leads from Instagram, Google, Justdial, or IndiaMART to keep flowing? Use the alert link to approve pay-per-lead top-ups at your industry rate or upgrade to Gold (75 qualified leads/mo) anytime.') }}
                            </div>
                        </li>
                    </ul>
                </div>

                <div class="lp-industry-panel">
                    <div class="lp-industry-head">
                        <span>{{ __('Check Extra Lead Top-Up Rates by Industry') }}</span>
                        <small>{{ __('Select your industry to compare Starter vs. Gold top-up rates') }}</small>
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

                    <div id="lp-industry-result" class="lp-industry-result-card" data-lp-industry-result
                        aria-live="polite">
                        <div class="lp-industry-selected-head">
                            <div class="lp-industry-selected-name" data-lp-industry-label>
                                {{ __($defaultInd['label'] ?? 'Software & IT Services') }}
                            </div>
                            <span class="lp-industry-tax-tag">{{ __($tax['short_badge']) }}</span>
                        </div>
                        <div class="lp-rate-compare">
                            <div class="lp-rate-tier">
                                <span>{{ __('Starter Plan') }}</span>
                                <strong
                                    data-lp-rate-starter>₹{{ number_format((int) ($defaultInd['starter_lead'] ?? 300)) }}{{ __(' / extra lead') }}</strong>
                                <small data-lp-seat-starter
                                    style="display:block;font-size:0.85rem;color:var(--crm-muted);margin-top:0.2rem;">₹{{ number_format((int) ($defaultInd['starter_seat'] ?? 900)) }}{{ __(' / extra user / mo') }}</small>
                            </div>
                            <div class="lp-rate-tier is-gold">
                                <span>{{ __('Gold Plan') }}</span>
                                <strong
                                    data-lp-rate-gold>₹{{ number_format((int) ($defaultInd['gold_lead'] ?? 220)) }}{{ __(' / extra lead') }}</strong>
                                <small data-lp-seat-gold
                                    style="display:block;font-size:0.85rem;color:var(--crm-muted);margin-top:0.2rem;">₹{{ number_format((int) ($defaultInd['gold_seat'] ?? 700)) }}{{ __(' / extra user / mo') }}</small>
                            </div>
                        </div>
                        <div class="lp-industry-context">
                            <div><strong>{{ __('Common custom fields:') }}</strong> <span
                                    data-lp-industry-fields>{{ __($defaultInd['fields_hint'] ?? '') }}</span></div>
                            <div><strong>{{ __('Typical deal flow:') }}</strong> <span
                                    data-lp-industry-stage>{{ __($defaultInd['sample_stage'] ?? '') }}</span></div>
                            <div><strong>{{ __('Quota fit:') }}</strong> <span
                                    data-lp-industry-fit>{{ __($defaultInd['fit_note'] ?? '') }}</span></div>
                        </div>
                        <p class="lp-rate-note">
                            {{ __('Gold saves ~25% on every extra lead and seat. Top-up charges apply only when an Org Admin approves them after your monthly quota pauses.') }}
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>