<section id="offers" class="lp-section">
    <div class="lp-container">
        <div class="lp-offer-banner">
            <div>
                <div class="lp-eyebrow" style="background:rgba(255,255,255,0.16);color:#fff;">
                    <span class="material-symbols-outlined" style="font-size:16px;">redeem</span>
                    <span>{{ __('For Business Owners (Org Admins)') }}</span>
                </div>

                @if($featuredCoupon)
                                <h2>{{ __('Apply Code :code (:discount) & Earn B2B Referral Rewards', [
                        'code' => $featuredCoupon['code'],
                        'discount' => __($featuredCoupon['discount_label']),
                    ]) }}</h2>
                                <p>
                                    {{ __('Setting up your company for the first time? Apply') }}
                                    <strong>{{ $featuredCoupon['code'] }}</strong>
                                    {{ __('at checkout:') }}
                                    {{ __($featuredCoupon['description']) }}
                                    @if(!empty($featuredCoupon['max_cap_note']))
                                        ({{ __($featuredCoupon['max_cap_note']) }})
                                    @endif
                                </p>
                @else
                    <h2>{{ __('Owner Promo Codes & B2B Referral Rewards') }}</h2>
                    <p>{{ __('Active promotional coupons can be redeemed at company checkout by Organization Admins, and existing owners earn B2B referral credits when another company joins.') }}
                    </p>
                @endif

                <div class="lp-offer-rules">
                    <div class="lp-offer-rule-item">
                        <strong>{{ __('Eligibility & Cycle 1 Rules:') }}</strong>
                        <span>{{ __('Strictly for Organization Admins (Business Owners) registering a new company—invited staff seats are not eligible. Enter your uppercase promo code (such as FESTIVE500 for ₹500 off Cycle 1 when active) during Step 2 of sign-up or on the Billing page.') }}</span>
                    </div>
                    <div class="lp-offer-rule-item">
                        <strong>{{ __('B2B Referral Credit Timing:') }}</strong>
                        <span>{{ __('Share your Org Admin referral link from the dashboard. Both organizations unlock +5 bonus leads at sign-up, and once the referred business completes its first paid billing cycle, you earn +10 bonus leads & ₹500 renewal credit automatically.') }}</span>
                    </div>
                </div>

                <div class="lp-offer-pills">
                    @if($featuredCoupon)
                        <span class="lp-offer-pill">✓
                            {{ __(':code — :discount', ['code' => $featuredCoupon['code'], 'discount' => __($featuredCoupon['discount_label'])]) }}</span>
                    @endif
                    <span class="lp-offer-pill">✓ {{ __('B2B Referral Link in Dashboard') }}</span>
                    <span class="lp-offer-pill">✓ {{ __('Business Owners Only (Not Staff Seats)') }}</span>
                </div>
            </div>

            <div class="lp-offer-card">
                <div
                    style="font-size:0.84rem;text-transform:uppercase;letter-spacing:0.06em;opacity:0.9;margin-bottom:0.4rem;">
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
                        {{ __('Applies to Cycle 1 for new Org Admin company registrations via Razorpay mandate; standard monthly rate applies from Cycle 2. Cancel anytime.') }}
                        {{ $tax['gst_enabled'] ? __($tax['summary_note']) : __('Flat pricing — ₹0 GST charged currently.') }}
                    </p>
                @else
                    <p style="font-size:0.92rem;margin:0 0 1.15rem;color:rgba(255,255,255,0.9);">
                        {{ __('Promotional coupons and B2B referral credits are strictly for Organization Admin accounts registering or referring a company, not for invited staff seats.') }}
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