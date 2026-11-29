<!DOCTYPE html>
<html lang="{{ config('localization.supported.' . app()->getLocale() . '.html_lang', 'en-IN') }}">
@php
    $catalog ??= app(\App\Support\MarketingCatalog::class)->forLandingPage();
    $brandName = $catalog['brand']['name'] ?? 'RELXCRM';
    $dashboardUrl = $catalog['brand']['dashboard_url'] ?? 'relxcrm.com/dashboard';
    $industries = $catalog['industries'] ?? [];
@endphp

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    @php
        $landingTitle = __(':brand — WhatsApp & Sales CRM for Indian Businesses', ['brand' => $brandName]);
        $landingDesc = __('Capture high-intent enquiries from WhatsApp, Instagram, Google, Justdial, and IndiaMART in one focused pipeline. Built for Indian B2B & consultative B2C teams with 80%/100% cap alerts and zero surprise overages.');
    @endphp
    <title>{{ $landingTitle }}</title>
    @include('partials.seo-head', [
        'seoTitle' => $landingTitle,
        'seoDescription' => $landingDesc,
        'seoRobots' => 'index, follow',
        'seoCanonical' => route('home'),
        'seoBrand' => $brandName,
        'includeHreflang' => true,
    ])
    @include('partials.pwa-head')
    @if(!empty($catalog['json_ld']))
        <script type="application/ld+json">{!! json_encode($catalog['json_ld'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
    @endif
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

    @include('landing.partials.nav', [
        'brandName' => $brandName,
    ])

    @include('landing.partials.hero', [
        'brandName' => $brandName,
        'dashboardUrl' => $dashboardUrl,
        'starter' => $catalog['starter'],
    ])

    @include('landing.partials.trust-bar')

    @include('landing.partials.mode-switcher', [
        'brandName' => $brandName,
        'workflowModes' => $catalog['workflow_modes'],
    ])

    @include('landing.partials.features')

    @include('landing.partials.pricing', [
        'plans' => $catalog['plans'],
        'tax' => $catalog['tax'],
        'industries' => $industries,
        'defaultIndustryKey' => $catalog['default_industry_key'],
        'defaultIndustry' => $catalog['default_industry'],
        'featuredCoupon' => $catalog['featured_coupon'],
    ])

    @include('landing.partials.compare', [
        'brandName' => $brandName,
        'competitors' => $catalog['competitors'],
    ])

    @include('landing.partials.growth-playbook', [
        'growthStrategy' => $catalog['growth_strategy'] ?? [],
    ])

    @include('landing.partials.offers', [
        'featuredCoupon' => $catalog['featured_coupon'],
        'tax' => $catalog['tax'],
    ])

    @include('landing.partials.stories', [
        'testimonials' => $catalog['testimonials'],
    ])

    @include('landing.partials.faq', [
        'faqs' => $catalog['faqs'],
    ])

    {{-- Final Call to Action --}}
    <section class="lp-section lp-section-alt">
        <div class="lp-container">
            <div class="lp-final-cta">
                <h2>{{ __('Stop Losing Warm Enquiries in Personal WhatsApp Chats.') }}</h2>
                <p>
                    {{ __('Set up your pipeline in 30 seconds, track every Instagram, Google, Justdial, and IndiaMART lead, and close faster with zero surprise bills.') }}
                </p>
                <div style="display:flex;flex-wrap:wrap;gap:0.85rem;justify-content:center;">
                    @auth
                        <a href="{{ url('/dashboard') }}" class="lp-btn-hero lp-btn-primary">
                            <span>{{ __('Go to Dashboard') }}</span>
                            <span class="material-symbols-outlined" style="font-size:19px;">arrow_forward</span>
                        </a>
                    @else
                        <a href="{{ route('register', ['plan' => 'freemium']) }}" class="lp-btn-hero lp-btn-primary">
                            <span>{{ __('Start Free — ₹0/mo') }}</span>
                            <span class="material-symbols-outlined" style="font-size:19px;">arrow_forward</span>
                        </a>
                        <a href="{{ route('login') }}" class="lp-btn-hero lp-btn-secondary">
                            <span>{{ __('Already Registered? Log In') }}</span>
                        </a>
                    @endauth
                </div>
            </div>
        </div>
    </section>

    @include('landing.partials.footer', [
        'brandName' => $brandName,
        'legalEntity' => $catalog['brand']['legal_entity'],
        'supportEmail' => $catalog['support']['email'],
        'supportHours' => $catalog['support']['hours'],
        'domain' => $catalog['brand']['domain'],
        'taxSummary' => $catalog['tax']['summary_note'],
    ])

    @include('partials.language-selection-popup')
    @include('partials.pwa-ui')

    @php
        $industryPayload = [];
        foreach ($industries as $indKey => $ind) {
            $industryPayload[$indKey] = [
                'label' => __($ind['label']),
                'starterLead' => (int) $ind['starter_lead'],
                'goldLead' => (int) $ind['gold_lead'],
                'starterSeat' => (int) $ind['starter_seat'],
                'goldSeat' => (int) $ind['gold_seat'],
                'fieldsHint' => __($ind['fields_hint']),
                'sampleStage' => __($ind['sample_stage']),
                'fitNote' => __($ind['fit_note'] ?? ''),
            ];
        }
    @endphp

    <script>
        window.landingI18n = {{ \Illuminate\Support\Js::from([
            'extraLeadSuffix' => __(' / extra lead'),
            'extraUserSuffix' => __(' / extra user / mo'),
            'defaultIndustry' => $catalog['default_industry_key'],
            'industries' => $industryPayload,
            'quotaSim' => [
                '50' => [
                    'status' => __('50% Usage — Pipeline Running Smoothly'),
                    'count' => __('13 / 25 leads'),
                    'note' => __('Normal lead capture active. Raw ad clicks are never counted.'),
                ],
                '80' => [
                    'status' => __('80% Early Warning Triggered'),
                    'count' => __('20 / 25 leads'),
                    'note' => __('Org Admin notified via Email, SMS, WhatsApp & Push. Capture stays active.'),
                ],
                '100' => [
                    'status' => __('100% Cap Reached — Auto-Paused'),
                    'count' => __('25 / 25 leads'),
                    'note' => __('Capture auto-paused with ₹0 unapproved bill. Org Admin can approve a top-up in 1 tap.'),
                ],
            ],
        ]) }};
    </script>
    <script src="{{ asset('assets/js/jquery.min.js') }}"></script>
    <script src="{{ asset('assets/js/landing.js') }}"></script>
    <script src="{{ asset('assets/js/pwa.js') }}"></script>
</body>

</html>
