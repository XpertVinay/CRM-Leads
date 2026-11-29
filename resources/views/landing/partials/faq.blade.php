<section id="faq" class="lp-section">
    <div class="lp-container">
        <div class="lp-section-head">
            <div class="lp-eyebrow">{{ __('Common Questions') }}</div>
            <h2>{{ __('Questions Business Owners Ask Us Most') }}</h2>
        </div>

        <div class="lp-faq-list">
            @foreach($faqs as $idx => $item)
                <div class="lp-faq-item {{ $idx === 0 ? 'is-open' : '' }}">
                    <button type="button" class="lp-faq-btn" data-lp-faq-btn aria-expanded="{{ $idx === 0 ? 'true' : 'false' }}">
                        <span>{{ __($item['q']) }}</span>
                        <span class="material-symbols-outlined">expand_more</span>
                    </button>
                    <div class="lp-faq-body">
                        {{ __($item['a']) }}
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>
