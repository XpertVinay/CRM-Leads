@php
    $pillars = $growthStrategy['pillars'] ?? [];
@endphp

@if(!empty($pillars))
    <section id="growth-strategy" class="lp-section">
        <div class="lp-container">
            <div class="lp-section-head">
                <div class="lp-eyebrow">{{ __('Built for Rapid Adoption & Growth') }}</div>
                <h2>{{ __('From ₹0 Freemium Onboarding to High-Velocity Sales Teams') }}</h2>
                <p>{{ __('Every workspace includes built-in onboarding milestones, vertical templates, and double-sided B2B referral rewards designed to activate teams in minutes.') }}</p>
            </div>

            <div class="lp-growth-grid">
                @foreach($pillars as $pillar)
                    <article class="lp-growth-card">
                        <div class="lp-eyebrow" style="margin-bottom:0.55rem;">{{ __($pillar['eyebrow']) }}</div>
                        <h3>{{ __($pillar['title']) }}</h3>
                        <p class="crm-muted">{{ __($pillar['summary']) }}</p>
                        <ul class="lp-check-list" style="margin-top:0.85rem;">
                            @foreach(($pillar['tactics'] ?? []) as $tactic)
                                <li>
                                    <span class="material-symbols-outlined">check_circle</span>
                                    <span>{{ __($tactic) }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </article>
                @endforeach
            </div>
        </div>
    </section>
@endif
