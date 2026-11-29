@php
    $pillars = $growthStrategy['pillars'] ?? [];
@endphp

@if(!empty($pillars))
    <section id="growth-strategy" class="lp-section">
        <div class="lp-container">
            <div class="lp-section-head lp-reveal" data-lp-reveal>
                <div class="lp-eyebrow">{{ __('Fast Start & Bonus Credits') }}</div>
                <h2>{{ __('Go Live in 30 Seconds & Earn Free Leads') }}</h2>
                <p>{{ __('Complete visual setup milestones to unlock bonus leads and renewal credits.') }}</p>
            </div>

            <div class="lp-reward-track lp-reveal" data-lp-reveal>
                @foreach($pillars as $idx => $pillar)
                    @php
                        $rewardBadge = $idx === 0 ? '₹0 Start · 10 Leads' : ($idx === 1 ? '+3 Bonus Leads' : '+10 Leads + ₹500');
                        $rewardIcon = $idx === 0 ? 'rocket_launch' : ($idx === 1 ? 'task_alt' : 'redeem');
                    @endphp
                    <article class="lp-growth-card lp-reward-card">
                        <div class="lp-reward-top">
                            <span class="lp-reward-icon"><span class="material-symbols-outlined">{{ $rewardIcon }}</span></span>
                            <span class="lp-reward-badge">{{ __($rewardBadge) }}</span>
                        </div>
                        <div class="lp-eyebrow" style="margin-bottom:0.45rem;">{{ __($pillar['eyebrow']) }}</div>
                        <h3>{{ __($pillar['title']) }}</h3>
                        <div class="lp-reward-chips">
                            @foreach(($pillar['tactics'] ?? []) as $tactic)
                                <span class="lp-mini-check-pill">
                                    <span class="material-symbols-outlined">check_circle</span>
                                    <span>{{ __($tactic) }}</span>
                                </span>
                            @endforeach
                        </div>
                    </article>
                @endforeach
            </div>

            <div style="text-align:center;margin-top:1.35rem;">
                <a href="{{ route('guide.workflow') }}#growth" class="lp-inline-guide-link">
                    <span>{{ __('View Onboarding & Referral Rules') }}</span>
                    <span class="material-symbols-outlined" style="font-size:17px;">arrow_forward</span>
                </a>
            </div>
        </div>
    </section>
@endif
