<header class="lp-nav">
    <div class="lp-container lp-nav-inner">
        <a href="{{ route('home') }}" class="lp-logo" aria-label="{{ $brandName }}">
            @include('partials.brand-logo', [
                'variant' => 'nav',
                'brandName' => $brandName,
            ])
        </a>

        <button type="button" class="lp-mobile-toggle" data-lp-nav-toggle aria-label="{{ __('Open menu') }}"
            aria-expanded="false">
            <span class="material-symbols-outlined">menu</span>
        </button>

        <ul class="lp-nav-links">
            <li><a href="#why-us">{{ __('Why Us') }}</a></li>
            <li><a href="#who-it-helps">{{ __('B2B & B2C') }}</a></li>
            <li><a href="#features">{{ __('Features') }}</a></li>
            <li><a href="#plans">{{ __('Pricing') }}</a></li>
            <li><a href="#compare">{{ __('Compare') }}</a></li>
            <li><a href="#offers">{{ __('Offers') }}</a></li>
            <li><a href="#faq">{{ __('FAQ') }}</a></li>
        </ul>

        <div class="lp-nav-actions">
            @include('partials.pwa-install-button', ['id' => 'crm-pwa-install-btn'])
            @include('partials.language-switcher', ['switcherId' => 'landing'])
            @auth
                <a href="{{ route('organizations.index') }}"
                    class="crm-btn crm-btn-secondary">{{ __('Organizations') }}</a>
                <a href="{{ url('/dashboard') }}" class="crm-btn crm-btn-primary">
                    <span>{{ __('Dashboard') }}</span>
                    <span class="material-symbols-outlined" style="font-size:17px;">arrow_forward</span>
                </a>
            @else
                <a href="{{ route('login') }}" class="crm-btn crm-btn-secondary">{{ __('Login') }}</a>
                <a href="{{ route('register') }}" class="crm-btn crm-btn-primary">
                    <span>{{ __('Get Started') }}</span>
                    <span class="material-symbols-outlined" style="font-size:17px;">arrow_forward</span>
                </a>
            @endauth
        </div>
    </div>
</header>
