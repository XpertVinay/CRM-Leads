<footer class="lp-footer">
    <div class="lp-container lp-footer-grid">
        <div class="lp-footer-brand">
            <a href="{{ route('home') }}" class="lp-footer-logo-link" aria-label="{{ $brandName }}">
                @include('partials.brand-logo', [
                    'variant' => 'footer',
                    'brandName' => $brandName,
                ])
            </a>
            <div class="lp-footer-legal-line">
                <strong>{{ $brandName }}</strong> &copy; {{ date('Y') }} · {{ __($legalEntity) }}.
            </div>
            <p class="lp-footer-desc">
                {{ __('Simple WhatsApp & Sales CRM for Growing Indian Businesses (:domain).', ['domain' => $domain]) }}
                @if(!empty($taxSummary))
                    <span>{{ __($taxSummary) }}</span>
                @endif
            </p>
        </div>

        <div class="lp-footer-col">
            <div class="lp-footer-heading">{{ __('Product & Guides') }}</div>
            <div class="lp-footer-links">
                <a href="{{ route('home') }}#who-it-helps">{{ __('Workflows') }}</a>
                <a href="{{ route('home') }}#features">{{ __('Features') }}</a>
                <a href="{{ route('home') }}#plans">{{ __('Pricing') }}</a>
                <a href="{{ route('guide.workflow') }}">{{ __('How It Works Guide') }}</a>
                <a href="{{ route('guide.faq') }}">{{ __('Complete FAQ') }}</a>
            </div>
        </div>

        <div class="lp-footer-col">
            <div class="lp-footer-heading">{{ __('Trust & Policies') }}</div>
            <div class="lp-footer-links">
                <a href="{{ route('legal.verification') }}">{{ __('Business Verification') }}</a>
                <a href="{{ route('legal.privacy') }}">{{ __('Privacy Policy') }}</a>
                <a href="{{ route('legal.terms') }}">{{ __('Terms of Service') }}</a>
                <a href="{{ route('legal.billing') }}">{{ __('Refund & Billing Policy') }}</a>
                @auth
                    <a href="{{ url('/dashboard') }}">{{ __('Dashboard') }}</a>
                @else
                    <a href="{{ route('login') }}">{{ __('Log In') }}</a>
                    <a href="{{ route('register') }}">{{ __('Register') }}</a>
                @endauth
            </div>
        </div>

        <div class="lp-footer-col">
            <div class="lp-footer-heading">{{ __('Support') }}</div>
            <div class="lp-footer-support">
                <a href="mailto:{{ $supportEmail }}">{{ $supportEmail }}</a>
                <span>{{ __($supportHours) }}</span>
            </div>
        </div>
    </div>
</footer>
