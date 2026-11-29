<!DOCTYPE html>
<html lang="{{ config('localization.supported.' . app()->getLocale() . '.html_lang', 'en-IN') }}">
@php
    $brandName = $legal['brand_name'] ?? 'RELXCRM';
@endphp

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    @php
        $legalPageTitle = trim((string) $__env->yieldContent('title')) . ' — ' . $brandName;
        $legalMetaDesc = trim((string) $__env->yieldContent('meta_description')) ?: __(':brand legal and billing policies.', ['brand' => $brandName]);
        $legalSchema = [
            '@context' => 'https://schema.org',
            '@type' => 'WebPage',
            'name' => $legalPageTitle,
            'description' => $legalMetaDesc,
            'url' => url()->current(),
            'isPartOf' => [
                '@type' => 'WebSite',
                'name' => $brandName,
                'url' => route('home'),
            ],
            'breadcrumb' => [
                '@type' => 'BreadcrumbList',
                'itemListElement' => [
                    [
                        '@type' => 'ListItem',
                        'position' => 1,
                        'name' => 'Home',
                        'item' => route('home'),
                    ],
                    [
                        '@type' => 'ListItem',
                        'position' => 2,
                        'name' => trim((string) $__env->yieldContent('title')),
                        'item' => url()->current(),
                    ],
                ],
            ],
        ];
    @endphp
    <title>{{ $legalPageTitle }}</title>
    @include('partials.seo-head', [
        'seoTitle' => $legalPageTitle,
        'seoDescription' => $legalMetaDesc,
        'seoRobots' => 'index, follow',
        'seoCanonical' => url()->current(),
        'seoBrand' => $brandName,
        'includeHreflang' => true,
    ])
    @include('partials.pwa-head')
    <script type="application/ld+json">{!! json_encode($legalSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Manrope:wght@600;700&family=Noto+Sans+Devanagari:wght@400;500;600;700&display=swap"
        rel="stylesheet">
    <link
        href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200"
        rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('assets/css/crm.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/landing.css') }}">
</head>

<body class="lp-body">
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
                <li><a href="{{ route('home') }}" class="lp-nav-link">{{ __('Home') }}</a></li>

                <li class="lp-nav-group" data-lp-nav-group>
                    <button type="button" class="lp-nav-group-btn" data-lp-nav-group-btn aria-expanded="false" aria-haspopup="true">
                        <span>{{ __('Resources') }}</span>
                        <span class="material-symbols-outlined lp-nav-caret" aria-hidden="true">expand_more</span>
                    </button>
                    <ul class="lp-nav-dropdown" role="menu">
                        <li role="none">
                            <a href="{{ route('guide.workflow') }}" role="menuitem">
                                <span class="material-symbols-outlined" aria-hidden="true">menu_book</span>
                                <span>{{ __('How It Works') }}</span>
                            </a>
                        </li>
                        <li role="none">
                            <a href="{{ route('guide.faq') }}" role="menuitem">
                                <span class="material-symbols-outlined" aria-hidden="true">help</span>
                                <span>{{ __('FAQ') }}</span>
                            </a>
                        </li>
                    </ul>
                </li>

                <li class="lp-nav-group" data-lp-nav-group>
                    <button type="button" class="lp-nav-group-btn" data-lp-nav-group-btn aria-expanded="false" aria-haspopup="true">
                        <span>{{ __('Trust & Legal') }}</span>
                        <span class="material-symbols-outlined lp-nav-caret" aria-hidden="true">expand_more</span>
                    </button>
                    <ul class="lp-nav-dropdown" role="menu">
                        <li role="none">
                            <a href="{{ route('legal.verification') }}" role="menuitem">
                                <span class="material-symbols-outlined" aria-hidden="true">verified_user</span>
                                <span>{{ __('Verification') }}</span>
                            </a>
                        </li>
                        <li role="none">
                            <a href="{{ route('legal.privacy') }}" role="menuitem">
                                <span class="material-symbols-outlined" aria-hidden="true">shield</span>
                                <span>{{ __('Privacy') }}</span>
                            </a>
                        </li>
                        <li role="none">
                            <a href="{{ route('legal.terms') }}" role="menuitem">
                                <span class="material-symbols-outlined" aria-hidden="true">gavel</span>
                                <span>{{ __('Terms') }}</span>
                            </a>
                        </li>
                        <li role="none">
                            <a href="{{ route('legal.billing') }}" role="menuitem">
                                <span class="material-symbols-outlined" aria-hidden="true">receipt_long</span>
                                <span>{{ __('Billing Policy') }}</span>
                            </a>
                        </li>
                    </ul>
                </li>
            </ul>

            <div class="lp-nav-actions">
                @include('partials.pwa-install-button', ['id' => 'crm-pwa-install-btn'])
                @include('partials.language-switcher', ['switcherId' => 'legal'])
                @auth
                    <a href="{{ url('/dashboard') }}" class="crm-btn crm-btn-primary">{{ __('Dashboard') }}</a>
                @else
                    <a href="{{ route('login') }}" class="crm-btn crm-btn-secondary">{{ __('Login') }}</a>
                    <a href="{{ route('register') }}" class="crm-btn crm-btn-primary">{{ __('Get Started') }}</a>
                @endauth
            </div>
        </div>
    </header>

    <main class="lp-section">
        <div class="lp-container">
            @hasSection('wide_content')
                @yield('wide_content')
            @else
                <nav class="lp-legal-tabs" aria-label="{{ __('Legal & Verification Navigation') }}">
                    <a href="{{ route('legal.verification') }}" class="lp-legal-tab {{ request()->routeIs('legal.verification') ? 'is-active' : '' }}">{{ __('Business Verification') }}</a>
                    <a href="{{ route('legal.privacy') }}" class="lp-legal-tab {{ request()->routeIs('legal.privacy') ? 'is-active' : '' }}">{{ __('Privacy Policy') }}</a>
                    <a href="{{ route('legal.terms') }}" class="lp-legal-tab {{ request()->routeIs('legal.terms') ? 'is-active' : '' }}">{{ __('Terms of Service') }}</a>
                    <a href="{{ route('legal.billing') }}" class="lp-legal-tab {{ request()->routeIs('legal.billing') ? 'is-active' : '' }}">{{ __('Refund & Billing Policy') }}</a>
                </nav>
                <article class="lp-legal-card">
                    @yield('content')
                </article>
            @endif
        </div>
    </main>

    @include('landing.partials.footer', [
        'brandName' => $brandName,
        'legalEntity' => $legal['legal_entity'] ?? 'Businzo Technologies (Partnership)',
        'supportEmail' => $legal['support_email'] ?? 'support@relxcrm.com',
        'supportHours' => $legal['support_hours'] ?? 'Mon–Sat, 10:00 AM – 7:00 PM IST',
        'domain' => $legal['domain'] ?? 'relxcrm.com',
        'taxSummary' => $legal['tax_summary'] ?? '',
    ])

    @include('partials.language-selection-popup')
    @include('partials.pwa-ui')

    <script src="{{ asset('assets/js/jquery.min.js') }}"></script>
    <script src="{{ asset('assets/js/landing.js') }}"></script>
    <script src="{{ asset('assets/js/pwa.js') }}"></script>
</body>

</html>