@php
    $quickFaqs = array_slice($faqs, 0, 4);
@endphp

<section id="faq" class="lp-section">
    <div class="lp-container">
        <div class="lp-section-head lp-reveal" data-lp-reveal>
            <div class="lp-eyebrow">{{ __('Quick Answers') }}</div>
            <h2>{{ __('Questions Business Owners Ask Us Most') }}</h2>
            <p>{{ __('Quick visual answers below—open the full guide whenever you need policy details.') }}</p>
        </div>

        <div class="lp-faq-list lp-reveal" data-lp-reveal>
            @foreach($quickFaqs as $idx => $item)
                <div class="lp-faq-item {{ $idx === 0 ? 'is-open' : '' }}">
                    <button type="button" class="lp-faq-btn" data-lp-faq-btn
                        aria-expanded="{{ $idx === 0 ? 'true' : 'false' }}">
                        <span>{{ __($item['q']) }}</span>
                        <span class="material-symbols-outlined">expand_more</span>
                    </button>
                    <div class="lp-faq-body">
                        {{ __($item['a']) }}
                    </div>
                </div>
            @endforeach
        </div>

        <div class="lp-faq-more-card lp-reveal" data-lp-reveal>
            <div>
                <strong>{{ __('Need formal billing, GST, Meta API, or legal verification?') }}</strong>
                <span class="lp-faq-more-desc">{{ __('Read all 8 detailed FAQs, product scope boundaries, and compliance disclosures on dedicated pages.') }}</span>
            </div>
            <div class="lp-guide-cta-actions">
                <a href="{{ route('guide.faq') }}" class="lp-btn-hero lp-btn-secondary">
                    <span>{{ __('Read All 8 FAQs') }}</span>
                    <span class="material-symbols-outlined" style="font-size:18px;">arrow_forward</span>
                </a>
                <a href="{{ route('legal.verification') }}" class="lp-btn-hero lp-btn-primary">
                    <span>{{ __('Business & Legal Verification') }}</span>
                    <span class="material-symbols-outlined" style="font-size:18px;">verified_user</span>
                </a>
            </div>
        </div>
    </div>
</section>
