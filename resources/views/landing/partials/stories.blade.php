<section id="stories" class="lp-section lp-section-alt">
    <div class="lp-container">
        <div class="lp-section-head lp-reveal" data-lp-reveal>
            <div class="lp-eyebrow">{{ __('Real Teams Across India') }}</div>
            <h2>{{ __('Proven Results From Pune to Surat') }}</h2>
            <p>{{ __('Faster replies, zero surprise bills, and clear ad ROI.') }}</p>
        </div>

        <div class="lp-testimonials">
            @foreach($testimonials as $story)
                @php
                    $shortQuotes = [
                        'nexasoftsolutions.in' => '“Every Instagram & Google lead is auto-tagged to its campaign, moving ₹45K–₹1.5L deals from one screen.”',
                        'skillbridgeacademy.in' => '“80% and 100% WhatsApp alerts paused our cap cleanly during weekend spikes—zero unexpected bills.”',
                        'mehtalooms.in' => '“Our 4-person team went live on Gold in two days with shared call notes, GSTIN tracking, and WhatsApp history.”',
                    ];
                    $displayQuote = $shortQuotes[$story['domain'] ?? ''] ?? $story['quote'];
                @endphp
                <article class="lp-quote-card lp-reveal" data-lp-reveal>
                    <div>
                        <div class="lp-quote-metric">
                            <span class="material-symbols-outlined">trending_up</span>
                            <span>{{ __($story['metric']) }}</span>
                        </div>
                        <p class="lp-quote-text">{{ __($displayQuote) }}</p>
                    </div>
                    <div class="lp-quote-author">
                        <span class="lp-author-avatar" aria-hidden="true">{{ $story['initials'] }}</span>
                        <div>
                            <strong>{{ __($story['author']) }}</strong>
                            <span>{{ __($story['role']) }}</span>
                            @if(!empty($story['domain']))
                                <small class="lp-author-domain">{{ $story['domain'] }}</small>
                            @endif
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
    </div>
</section>
