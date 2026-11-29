@php
    $starterPrice = $starter['price_formatted'] ?? '₹2,499';
@endphp

<section class="lp-hero">
    <div class="lp-hero-glow-1" aria-hidden="true"></div>
    <div class="lp-hero-glow-2" aria-hidden="true"></div>

    <div class="lp-container lp-hero-grid">
        <div>
            <div class="lp-eyebrow">
                <span class="material-symbols-outlined"
                    style="font-size:16px;font-variation-settings:'FILL' 1;">verified_user</span>
                <span>{{ __('Built for Indian sales & business teams') }}</span>
            </div>

            <h1 class="lp-hero-title">
                {{ __('Turn Serious Ad & WhatsApp Enquiries Into Closed Deals.') }}
                <span>{{ __('Know Exactly Which Campaign Paid Off.') }}</span>
            </h1>

            <p class="lp-hero-sub">
                {{ __(':brand captures pre-qualified leads from WhatsApp, Instagram, Google, Justdial, and IndiaMART in one fast pipeline. Start free with your existing WhatsApp number—with strict monthly cap alerts and zero unapproved charges.', ['brand' => $brandName]) }}
            </p>

            <div class="lp-hero-ctas">
                @auth
                    <a href="{{ url('/dashboard') }}" class="lp-btn-hero lp-btn-primary">
                        <span>{{ __('Open Your Dashboard') }}</span>
                        <span class="material-symbols-outlined" style="font-size:19px;">arrow_forward</span>
                    </a>
                    <a href="{{ route('organizations.index') }}" class="lp-btn-hero lp-btn-secondary">
                        <span>{{ __('Switch Business') }}</span>
                    </a>
                @else
                    <a href="{{ route('register', ['plan' => 'freemium']) }}" class="lp-btn-hero lp-btn-primary">
                        <span>{{ __('Start Free — ₹0/mo') }}</span>
                        <span class="material-symbols-outlined" style="font-size:19px;">arrow_forward</span>
                    </a>
                    <a href="#attribution-flow" class="lp-btn-hero lp-btn-secondary">
                        <span>{{ __('Preview 4-Stage Lead Flow') }}</span>
                    </a>
                @endauth
                @include('partials.pwa-install-button', [
                    'id' => 'crm-pwa-hero-install-btn',
                    'class' => 'lp-btn-hero lp-btn-secondary crm-pwa-install-hero-btn',
                    'iconSize' => 19,
                ])
            </div>

            <div class="lp-hero-micro">
                <span><span class="material-symbols-outlined">check_circle</span>
                    {{ __('10 qualified leads/mo free · No card or UPI mandate') }}</span>
                <span><span class="material-symbols-outlined">check_circle</span>
                    {{ __('Start on Day 1 with your existing WhatsApp number (₹0 API fee)') }}</span>
                <span><span class="material-symbols-outlined">check_circle</span>
                    {{ __('Raw ad clicks never count toward your monthly cap') }}</span>
            </div>
        </div>

        {{-- Side-by-Side Desktop & Mobile Preview --}}
        <div class="lp-device-stage" aria-label="{{ __('Desktop and mobile CRM preview') }}">
            {{-- Desktop Browser Window --}}
            <div class="lp-preview-card lp-desktop-mockup">
                <div class="lp-preview-top">
                    <div class="lp-preview-dots"><i></i><i></i><i></i></div>
                    <div class="lp-browser-url">
                        <span class="material-symbols-outlined" style="font-size:13px;">lock</span>
                        <span>{{ $dashboardUrl }}</span>
                    </div>
                    <span class="lp-preview-pill">● {{ __('Live') }}</span>
                </div>

                <div class="lp-desktop-body">
                    <aside class="lp-mini-sidebar" aria-hidden="true">
                        <span class="lp-mini-nav is-active"><span
                                class="material-symbols-outlined">dashboard</span></span>
                        <span class="lp-mini-nav"><span class="material-symbols-outlined">inbox</span></span>
                        <span class="lp-mini-nav"><span class="material-symbols-outlined">view_kanban</span></span>
                        <span class="lp-mini-nav"><span class="material-symbols-outlined">chat</span></span>
                        <span class="lp-mini-nav"><span class="material-symbols-outlined">bar_chart</span></span>
                    </aside>

                    <div class="lp-desktop-main">
                        <div class="lp-kpi-row">
                            <div class="lp-kpi-box">
                                <div class="lp-kpi-label">{{ __('Qualified Leads') }}</div>
                                <div class="lp-kpi-val">46</div>
                                <div class="lp-kpi-delta">{{ __('+6 this week') }}</div>
                            </div>
                            <div class="lp-kpi-box">
                                <div class="lp-kpi-label">{{ __('Active Deals') }}</div>
                                <div class="lp-kpi-val">₹14.8L</div>
                                <div class="lp-kpi-delta">{{ __('18 active') }}</div>
                            </div>
                            <div class="lp-kpi-box">
                                <div class="lp-kpi-label">{{ __('Deals Closed') }}</div>
                                <div class="lp-kpi-val">14</div>
                                <div class="lp-kpi-delta">{{ __('Verified buyers') }}</div>
                            </div>
                        </div>

                        <div class="lp-desktop-split">
                            <div class="lp-mini-panel">
                                <div class="lp-mini-title">{{ __("Today's Follow-Ups") }}</div>
                                <div class="lp-mini-lead">
                                    <div>
                                        <strong>{{ __('Meera Sharma') }}</strong>
                                        <span>{{ __('₹48,000 • Replied on WhatsApp') }}</span>
                                    </div>
                                    <em class="lp-tag-green">{{ __('Hot') }}</em>
                                </div>
                                <div class="lp-mini-lead">
                                    <div>
                                        <strong>{{ __('Aarav Builders') }}</strong>
                                        <span>{{ __('₹3.2L • Call at 4:00 PM') }}</span>
                                    </div>
                                    <em class="lp-tag-indigo">{{ __('Quote Sent') }}</em>
                                </div>
                            </div>

                            <div class="lp-mini-panel">
                                <div class="lp-mini-title">{{ __('Where Buyers Came From') }}</div>
                                <div class="lp-bar-row">
                                    <div class="lp-bar-head">
                                        <span>{{ __('Instagram Ads') }}</span><strong>62%</strong>
                                    </div>
                                    <div class="lp-bar-track"><i style="width:62%;"></i></div>
                                </div>
                                <div class="lp-bar-row">
                                    <div class="lp-bar-head">
                                        <span>{{ __('Google Search') }}</span><strong>24%</strong>
                                    </div>
                                    <div class="lp-bar-track"><i style="width:24%;background:var(--crm-success);"></i>
                                    </div>
                                </div>
                                <div class="lp-bar-row">
                                    <div class="lp-bar-head">
                                        <span>{{ __('Referral Link') }}</span><strong>14%</strong>
                                    </div>
                                    <div class="lp-bar-track"><i style="width:14%;background:var(--crm-tertiary);"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Mobile Phone Mockup --}}
            <div class="lp-mobile-mockup" aria-label="{{ __('Mobile view preview') }}">
                <div class="lp-phone-notch"></div>
                <div class="lp-phone-status">
                    <span>9:41</span>
                    <span>5G • 100%</span>
                </div>
                <div class="lp-phone-screen">
                    <div class="lp-phone-head">
                        <strong>{{ __('My Sales') }}</strong>
                        <span class="lp-phone-dot">● {{ __('On the go') }}</span>
                    </div>

                    <div class="lp-phone-alert">
                        <span class="material-symbols-outlined">notifications_active</span>
                        <div>
                            <strong>{{ __('New Enquiry!') }}</strong>
                            <p>{{ __('Rahul Verma clicked your Instagram ad just now.') }}</p>
                        </div>
                    </div>

                    <div class="lp-phone-actions">
                        <span><span class="material-symbols-outlined">call</span> {{ __('Call') }}</span>
                        <span><span class="material-symbols-outlined">chat</span> {{ __('WhatsApp') }}</span>
                    </div>

                    <div class="lp-phone-card">
                        <div class="lp-phone-card-top">
                            <strong>{{ __('Priya Textiles') }}</strong>
                            <em>₹85,000</em>
                        </div>
                        <span>{{ __('Stage: Payment pending') }}</span>
                    </div>

                    <div class="lp-phone-quota">
                        <div class="lp-bar-head"><span>{{ __('Monthly Lead Cap') }}</span><strong>20 / 25</strong></div>
                        <div class="lp-bar-track"><i style="width:80%;background:var(--crm-tertiary);"></i></div>
                        <small>{{ __('80% alert sent on Email & WhatsApp') }}</small>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>