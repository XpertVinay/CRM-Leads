@php
    $pillars = $growthStrategy['pillars'] ?? [];
@endphp

@if(!empty($pillars))
    <section id="growth-strategy" class="lp-section">
        <div class="lp-container">
            <div class="lp-section-head">
                <h2>{{ __('Go Live in Minutes & Unlock Bonus Leads') }}</h2>
                <p>{{ __('Pick your industry template, finish the 5-step launch checklist for +3 bonus leads, and earn +10 leads + ₹500 renewal credit when you refer another business owner.') }}
                </p>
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