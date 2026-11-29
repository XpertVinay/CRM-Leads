@php
    $starterPrice = $starter['price_formatted'] ?? '₹2,499';
@endphp

<section class="lp-hero">
    <div class="lp-hero-glow-1" aria-hidden="true"></div>
    <div class="lp-hero-glow-2" aria-hidden="true"></div>

    <div class="lp-container lp-hero-grid">
        <div class="lp-reveal is-visible" data-lp-reveal>
            <div class="lp-eyebrow">
                <span class="material-symbols-outlined"
                    style="font-size:16px;font-variation-settings:'FILL' 1;">verified_user</span>
                <span>{{ __('Built for Indian sales & business teams') }}</span>
            </div>

            <h1 class="lp-hero-title">
                {{ __('Turn Ad & WhatsApp Leads Into Closed Deals.') }}
                <span>{{ __('Zero Surprise Bills.') }}</span>
            </h1>

            <p class="lp-hero-sub">
                {{ __(':brand tracks Instagram, Google, Justdial, and IndiaMART enquiries in one visual pipeline—live in 30 seconds.', ['brand' => $brandName]) }}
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
                        <span class="material-symbols-outlined" style="font-size:18px;">play_circle</span>
                        <span>{{ __('See Live 4-Step Flow') }}</span>
                    </a>
                @endauth
                @include('partials.pwa-install-button', [
                    'id' => 'crm-pwa-hero-install-btn',
                    'class' => 'lp-btn-hero lp-btn-secondary crm-pwa-install-hero-btn',
                    'iconSize' => 19,
                ])
            </div>

            {{-- Video Demo CTA --}}
            <button class="lp-hero-watch-demo" id="lp-watch-demo-btn" aria-label="{{ __('Watch product demo video') }}">
                <span class="lp-watch-demo-play" aria-hidden="true">
                    <span class="material-symbols-outlined" style="font-size:22px;font-variation-settings:'FILL' 1;">play_circle</span>
                </span>
                <span class="lp-watch-demo-text">
                    <strong>{{ __('Watch 2-Min Demo') }}</strong>
                    <small>{{ __('See how 500+ teams close deals faster') }}</small>
                </span>
                <span class="lp-watch-demo-badge">{{ __('Free') }}</span>
            </button>

            <div class="lp-hero-chips">
                <span><span class="material-symbols-outlined">check_circle</span>
                    {{ __('10 free leads/mo · ₹0 card') }}</span>
                <span><span class="material-symbols-outlined">check_circle</span>
                    {{ __('Existing WhatsApp · ₹0 API fee') }}</span>
                <span><span class="material-symbols-outlined">check_circle</span>
                    {{ __('Raw ad clicks never billed') }}</span>
            </div>
        </div>

        {{-- Animated Interactive Desktop & Mobile Preview --}}
        <div class="lp-device-stage lp-reveal is-visible" data-lp-reveal aria-label="{{ __('Desktop and mobile CRM preview') }}">
            <div class="lp-preview-card lp-desktop-mockup lp-float-gentle">
                <div class="lp-preview-top">
                    <div class="lp-preview-dots"><i></i><i></i><i></i></div>
                    <div class="lp-browser-url">
                        <span class="material-symbols-outlined" style="font-size:13px;">lock</span>
                        <span>{{ $dashboardUrl }}</span>
                    </div>
                    <span class="lp-preview-pill"><i class="lp-pulse-dot" aria-hidden="true"></i> {{ __('Live') }}</span>
                </div>

                <div class="lp-desktop-body">
                    <aside class="lp-mini-sidebar" aria-hidden="true">
                        <span class="lp-mini-nav is-active"><span class="material-symbols-outlined">dashboard</span></span>
                        <span class="lp-mini-nav"><span class="material-symbols-outlined">inbox</span></span>
                        <span class="lp-mini-nav"><span class="material-symbols-outlined">view_kanban</span></span>
                        <span class="lp-mini-nav"><span class="material-symbols-outlined">chat</span></span>
                        <span class="lp-mini-nav"><span class="material-symbols-outlined">bar_chart</span></span>
                    </aside>

                    <div class="lp-desktop-main">
                        <div class="lp-kpi-row">
                            <div class="lp-kpi-box">
                                <div class="lp-kpi-label">{{ __('Qualified Leads') }}</div>
                                <div class="lp-kpi-val" data-lp-count-to="46">46</div>
                                <div class="lp-kpi-delta">{{ __('+6 this week') }}</div>
                            </div>
                            <div class="lp-kpi-box">
                                <div class="lp-kpi-label">{{ __('Active Deals') }}</div>
                                <div class="lp-kpi-val">₹14.8L</div>
                                <div class="lp-kpi-delta">{{ __('18 active') }}</div>
                            </div>
                            <div class="lp-kpi-box">
                                <div class="lp-kpi-label">{{ __('Deals Closed') }}</div>
                                <div class="lp-kpi-val" data-lp-count-to="14">14</div>
                                <div class="lp-kpi-delta">{{ __('Verified buyers') }}</div>
                            </div>
                        </div>

                        <div class="lp-desktop-split">
                            <div class="lp-mini-panel">
                                <div class="lp-mini-title">{{ __("Today's Follow-Ups") }}</div>
                                <div class="lp-mini-lead lp-anim-row">
                                    <div>
                                        <strong>{{ __('Meera Sharma') }}</strong>
                                        <span>{{ __('₹48,000 • Replied on WhatsApp') }}</span>
                                    </div>
                                    <em class="lp-tag-green">{{ __('Hot') }}</em>
                                </div>
                                <div class="lp-mini-lead lp-anim-row">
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
                                    <div class="lp-bar-track"><i class="lp-bar-anim" style="--lp-bar-w:62%;width:62%;"></i></div>
                                </div>
                                <div class="lp-bar-row">
                                    <div class="lp-bar-head">
                                        <span>{{ __('Google Search') }}</span><strong>24%</strong>
                                    </div>
                                    <div class="lp-bar-track"><i class="lp-bar-anim" style="--lp-bar-w:24%;width:24%;background:var(--crm-success);"></i></div>
                                </div>
                                <div class="lp-bar-row">
                                    <div class="lp-bar-head">
                                        <span>{{ __('Referral Link') }}</span><strong>14%</strong>
                                    </div>
                                    <div class="lp-bar-track"><i class="lp-bar-anim" style="--lp-bar-w:14%;width:14%;background:var(--crm-tertiary);"></i></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Mobile Phone Mockup --}}
            <div class="lp-mobile-mockup lp-float-delayed" aria-label="{{ __('Mobile view preview') }}">
                <div class="lp-phone-notch"></div>
                <div class="lp-phone-status">
                    <span>9:41</span>
                    <span>5G • 100%</span>
                </div>
                <div class="lp-phone-screen">
                    <div class="lp-phone-head">
                        <strong>{{ __('My Sales') }}</strong>
                        <span class="lp-phone-dot"><i class="lp-pulse-dot" aria-hidden="true"></i> {{ __('On the go') }}</span>
                    </div>

                    <div class="lp-phone-alert lp-alert-slide">
                        <span class="material-symbols-outlined">notifications_active</span>
                        <div>
                            <strong>{{ __('New Enquiry!') }}</strong>
                            <p>{{ __('Rahul Verma • Instagram Ad') }}</p>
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
                        <div class="lp-bar-head">
                            <span>{{ __('Monthly Lead Cap') }}</span>
                            <strong>20 / 25</strong>
                        </div>
                        <div class="lp-bar-track"><i class="lp-bar-anim" style="--lp-bar-w:80%;width:80%;background:var(--crm-tertiary);"></i></div>
                        <small>{{ __('80% alert sent on Email & WhatsApp') }}</small>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- ═══════════════════════════════════════════════════════
     VIDEO DEMO MODAL
     Replace the src below with your real YouTube/Vimeo embed
     or a self-hosted <video> tag when you have the asset.
     ════════════════════════════════════════════════════════ --}}
<div id="lp-video-modal" class="lp-video-modal" role="dialog" aria-modal="true" aria-label="{{ __('Product demo video') }}" hidden>
    <div class="lp-video-modal-backdrop" id="lp-video-backdrop"></div>
    <div class="lp-video-modal-box">
        {{-- Close button --}}
        <button class="lp-video-modal-close" id="lp-video-close-btn" aria-label="{{ __('Close video') }}">
            <span class="material-symbols-outlined" style="font-size:22px;">close</span>
        </button>

        {{-- Header --}}
        <div class="lp-video-modal-header">
            <span class="lp-video-modal-eyebrow">
                <span class="material-symbols-outlined" style="font-size:15px;font-variation-settings:'FILL' 1;">videocam</span>
                {{ __('Product Demo') }}
            </span>
            <h2 class="lp-video-modal-title">{{ __('See How Deals Get Closed in Minutes') }}</h2>
            <p class="lp-video-modal-sub">{{ __('Track leads from Instagram, Google & WhatsApp — all in one visual pipeline. Zero tech required.') }}</p>
        </div>

        {{-- Video player placeholder
             ─────────────────────────
             REPLACE the <div class="lp-video-placeholder"> block below
             with an <iframe> once you have your YouTube / Vimeo link:

             <iframe
                 id="lp-demo-iframe"
                 class="lp-video-iframe"
                 src=""                     ← paste embed URL here (no autoplay yet)
                 data-src="https://www.youtube.com/embed/VIDEO_ID?autoplay=1&rel=0"
                 title="CRM Product Demo"
                 frameborder="0"
                 allow="autoplay; fullscreen; picture-in-picture"
                 allowfullscreen>
             </iframe>
        --}}
        <div class="lp-video-player-wrap">
            <div class="lp-video-placeholder" id="lp-video-placeholder" role="img" aria-label="{{ __('Demo video placeholder') }}">
                <div class="lp-vp-bg-anim" aria-hidden="true">
                    <div class="lp-vp-glow lp-vp-glow-a"></div>
                    <div class="lp-vp-glow lp-vp-glow-b"></div>
                </div>
                <div class="lp-vp-content">
                    <span class="lp-vp-play-ring" aria-hidden="true">
                        <span class="material-symbols-outlined" style="font-size:48px;font-variation-settings:'FILL' 1;color:#fff;">play_circle</span>
                    </span>
                    <p class="lp-vp-label">{{ __('Demo video coming soon') }}</p>
                    <small class="lp-vp-hint">{{ __('Replace this block with your YouTube or Vimeo embed URL') }}</small>
                </div>
                {{-- Animated mock dashboard elements inside placeholder --}}
                <div class="lp-vp-mock" aria-hidden="true">
                    <div class="lp-vp-mock-bar" style="width:62%;--delay:0s;"></div>
                    <div class="lp-vp-mock-bar" style="width:38%;--delay:.4s;"></div>
                    <div class="lp-vp-mock-bar" style="width:80%;--delay:.8s;"></div>
                </div>
            </div>
        </div>

        {{-- Footer trust row --}}
        <div class="lp-video-modal-trust">
            <span><span class="material-symbols-outlined" style="font-size:15px;">groups</span> {{ __('500+ teams already using it') }}</span>
            <span><span class="material-symbols-outlined" style="font-size:15px;">timer</span> {{ __('2-min walkthrough') }}</span>
            <span><span class="material-symbols-outlined" style="font-size:15px;">lock</span> {{ __('No signup to watch') }}</span>
        </div>
    </div>
</div>
