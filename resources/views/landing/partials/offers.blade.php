<section id="offers" class="lp-section">
    <div class="lp-container">
        <div class="lp-offer-banner lp-reveal" data-lp-reveal>
            <div>
                <div class="lp-eyebrow" style="background:rgba(255,255,255,0.16);color:#fff;">
                    <span class="material-symbols-outlined" style="font-size:16px;">redeem</span>
                    <span>{{ __('For Business Owners (Org Admins)') }}</span>
                </div>

                @if($featuredCoupon)
                    <h2>{{ __('Apply Code :code (:discount) on Cycle 1', [
                        'code' => $featuredCoupon['code'],
                        'discount' => __($featuredCoupon['discount_label']),
                    ]) }}</h2>
                    <p>{{ __($featuredCoupon['description']) }}</p>
                @else
                    <h2>{{ __('Owner Promo Codes & B2B Referral Rewards') }}</h2>
                    <p>{{ __('Redeem active Cycle 1 promo codes at company sign-up and earn B2B referral credits.') }}</p>
                @endif

                <div class="lp-offer-pills">
                    @if($featuredCoupon)
                        <span class="lp-offer-pill">✓ {{ __(':code — :discount', ['code' => $featuredCoupon['code'], 'discount' => __($featuredCoupon['discount_label'])]) }}</span>
                    @endif
                    <span class="lp-offer-pill">✓ {{ __('FESTIVE500 Cycle 1 Eligible') }}</span>
                    <span class="lp-offer-pill">✓ {{ __('Org Admins Only (Not Staff)') }}</span>
                    <span class="lp-offer-pill">✓ {{ __('B2B Referral: +₹500 Credit') }}</span>
                </div>

                <a href="{{ route('legal.billing') }}#promos-referrals" class="lp-offer-policy-link">
                    <span>{{ __('Verify Promo, ₹1 Mandate & Referral Terms') }}</span>
                    <span class="material-symbols-outlined" style="font-size:17px;">arrow_forward</span>
                </a>
            </div>

            <div class="lp-offer-card">
                <div style="font-size:0.84rem;text-transform:uppercase;letter-spacing:0.06em;opacity:0.9;margin-bottom:0.4rem;">
                    {{ __('Owner Perks') }}
                </div>
                <h3 style="font-family:var(--crm-font-display);font-size:1.25rem;margin:0 0 0.75rem;color:#fff;">
                    {{ $featuredCoupon ? __('First-Cycle Offer Preview') : __('Save on Your First Month') }}
                </h3>

                @if($featuredCoupon && !empty($featuredCoupon['plan_previews']))
                    <div class="lp-offer-preview-list">
                        @foreach($featuredCoupon['plan_previews'] as $preview)
                            <div class="lp-offer-preview-row">
                                <span>{{ __($preview['name']) }}</span>
                                <strong>
                                    <s>{{ $preview['base_formatted'] }}</s>
                                    {{ $preview['discounted_formatted'] }}/{{ __('mo') }}
                                </strong>
                            </div>
                        @endforeach
                    </div>
                    <p style="font-size:0.82rem;margin:0 0 1rem;color:rgba(255,255,255,0.88);">
                        {{ __('Cycle 1 Razorpay mandate · Cancel anytime.') }}
                        {{ $tax['gst_enabled'] ? __($tax['summary_note']) : __('Flat pricing — ₹0 GST charged.') }}
                    </p>
                @else
                    <p style="font-size:0.9rem;margin:0 0 1.15rem;color:rgba(255,255,255,0.9);">
                        {{ __('Strictly for Organization Admins registering or referring a company.') }}
                    </p>
                @endif

                @auth
                    <a href="{{ url('/dashboard') }}" class="lp-btn-hero lp-btn-white">
                        <span>{{ __('Open Dashboard for Referral Link') }}</span>
                        <span class="material-symbols-outlined" style="font-size:18px;">arrow_forward</span>
                    </a>
                @else
                    <a href="{{ route('register', $featuredCoupon ? ['plan' => 'starter', 'coupon' => $featuredCoupon['code']] : []) }}" class="lp-btn-hero lp-btn-white">
                        <span>{{ $featuredCoupon
                            ? __('Claim :code on Cycle 1', ['code' => $featuredCoupon['code']])
                            : __('Create Company Account') }}</span>
                        <span class="material-symbols-outlined" style="font-size:18px;">arrow_forward</span>
                    </a>
                    <a href="{{ route('login') }}" class="lp-btn-hero lp-btn-ghost">
                        <span>{{ __('Log In for Your Referral Link') }}</span>
                    </a>
                @endauth
            </div>
        </div>
    </div>
</section>
