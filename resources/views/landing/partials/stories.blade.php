<section id="stories" class="lp-section lp-section-alt">
    <div class="lp-container">
        <div class="lp-section-head">
            <div class="lp-eyebrow">{{ __('Real Teams Across India') }}</div>
            <h2>{{ __('Trusted by Sales Teams From Pune to Surat') }}</h2>
            <p>{{ __('How growing Indian businesses keep track of enquiries, follow up on time, and see which ads actually pay off.') }}</p>
        </div>

        <div class="lp-testimonials">
            @foreach($testimonials as $story)
                <article class="lp-quote-card">
                    <div>
                        <div class="lp-quote-metric">
                            <span class="material-symbols-outlined">trending_up</span>
                            <span>{{ __($story['metric']) }}</span>
                        </div>
                        <p class="lp-quote-text">{{ __($story['quote']) }}</p>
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
