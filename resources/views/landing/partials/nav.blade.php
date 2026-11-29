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
            <li class="lp-nav-group" data-lp-nav-group>
                <button type="button" class="lp-nav-group-btn" data-lp-nav-group-btn aria-expanded="false" aria-haspopup="true">
                    <span>{{ __('Product') }}</span>
                    <span class="material-symbols-outlined lp-nav-caret" aria-hidden="true">expand_more</span>
                </button>
                <ul class="lp-nav-dropdown" role="menu">
                    <li role="none">
                        <a href="#who-it-helps" role="menuitem">
                            <span class="material-symbols-outlined" aria-hidden="true">account_tree</span>
                            <span>{{ __('Workflows') }}</span>
                        </a>
                    </li>
                    <li role="none">
                        <a href="#features" role="menuitem">
                            <span class="material-symbols-outlined" aria-hidden="true">auto_awesome</span>
                            <span>{{ __('Features') }}</span>
                        </a>
                    </li>
                    <li role="none">
                        <a href="#compare" role="menuitem">
                            <span class="material-symbols-outlined" aria-hidden="true">compare_arrows</span>
                            <span>{{ __('Compare') }}</span>
                        </a>
                    </li>
                </ul>
            </li>

            <li><a href="#plans" class="lp-nav-link">{{ __('Pricing') }}</a></li>

            <li class="lp-nav-group" data-lp-nav-group>
                <button type="button" class="lp-nav-group-btn" data-lp-nav-group-btn aria-expanded="false" aria-haspopup="true">
                    <span>{{ __('Resources') }}</span>
                    <span class="material-symbols-outlined lp-nav-caret" aria-hidden="true">expand_more</span>
                </button>
                <ul class="lp-nav-dropdown" role="menu">
                    <li role="none">
                        <a href="{{ route('guide.workflow') }}" role="menuitem">
                            <span class="material-symbols-outlined" aria-hidden="true">menu_book</span>
                            <span>{{ __('Guide') }}</span>
                        </a>
                    </li>
                    <li role="none">
                        <a href="{{ route('guide.faq') }}" role="menuitem">
                            <span class="material-symbols-outlined" aria-hidden="true">help</span>
                            <span>{{ __('FAQ') }}</span>
                        </a>
                    </li>
                    <li role="none">
                        <a href="{{ route('legal.verification') }}" role="menuitem">
                            <span class="material-symbols-outlined" aria-hidden="true">verified_user</span>
                            <span>{{ __('Verification') }}</span>
                        </a>
                    </li>
                </ul>
            </li>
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
