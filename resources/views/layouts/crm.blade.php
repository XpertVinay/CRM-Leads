<!DOCTYPE html>
<html lang="{{ config('localization.supported.' . app()->getLocale() . '.html_lang', 'en-IN') }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @php
        $crmPageTitle = trim((string) $__env->yieldContent('title')) ?: config('app.name', 'RELXCRM');
        $crmMetaDesc = trim((string) $__env->yieldContent('meta_description'))
            ?: __('Capture high-intent enquiries from WhatsApp, Instagram, Google, Justdial, and IndiaMART in one focused pipeline.');
    @endphp
    <title>{{ $crmPageTitle }}</title>
    @guest
        @include('partials.seo-head', [
            'seoTitle' => $crmPageTitle,
            'seoDescription' => $crmMetaDesc,
            'seoRobots' => 'noindex, nofollow',
            'seoCanonical' => url()->current(),
            'seoBrand' => config('app.name', 'RELXCRM'),
            'includeHreflang' => false,
        ])
    @else
        <meta name="robots" content="noindex, nofollow">
    @endguest
    @include('partials.pwa-head')
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Manrope:wght@600;700&family=Noto+Sans+Devanagari:wght@400;500;600;700&display=swap"
        rel="stylesheet">
    <link
        href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200"
        rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('assets/css/crm.css') }}">
    @auth
        @if(config('ai-copilot.enabled'))
            <link rel="stylesheet" href="{{ asset('assets/css/ai-copilot.css') }}">
        @endif
    @endauth
    @stack('styles')
    @livewireStyles
</head>

<body data-route="{{ request()->route()?->getName() }}">
    @auth
        <div class="crm-shell">
            <div id="crm-sidebar-backdrop" class="crm-sidebar-backdrop"></div>
            <aside id="crm-sidebar" class="crm-sidebar">
                <div class="crm-brand">
                    <a href="{{ url('/dashboard') }}" class="crm-brand-link" aria-label="{{ config('app.name', 'RELXCRM') }}">
                        @include('partials.brand-logo', [
                            'variant' => 'sidebar',
                            'brandName' => config('app.name', 'RELXCRM'),
                            'subtitle' => __('Calm Pipeline CRM'),
                        ])
                    </a>
                </div>
                <nav class="crm-nav">
                    @php
                        $perms = $activePermissions ?? [];
                        $canMenu = static fn(string $perm): bool => auth()->user()?->isSuperadmin() || in_array($perm, $perms, true);
                        $isWhatsAppConfigured = $whatsappConfigured
                            ?? (isset($activeOrganization) && \App\Modules\Communications\WhatsApp\Models\WhatsAppAccount::isConfiguredForOrganization((int) $activeOrganization->id));
                        $menus = $sidebarMenus ?? app(\App\Modules\Tenancy\Services\RbacService::class)->getSidebarMenus(auth()->user(), $activeOrganization ?? null);
                        $mainMenus = $menus->where('section', 'main');
                        $pipelineMenus = $menus->where('section', 'pipeline');
                        $superadminMenus = $menus->where('section', 'superadmin');
                    @endphp
                    @foreach($mainMenus as $menu)
                        @if(\Illuminate\Support\Facades\Route::has($menu->route_name))
                            <a href="{{ route($menu->route_name) }}"
                                class="{{ request()->routeIs($menu->route_pattern) ? 'active' : '' }}">
                                <span class="material-symbols-outlined">{{ $menu->icon }}</span>
                                <span>{{ __($menu->label) }}</span>
                            </a>
                        @endif
                    @endforeach
                    @if($pipelineMenus->isNotEmpty())
                        <div class="crm-nav-divider">{{ __('Pipeline & Channels') }}</div>
                        @foreach($pipelineMenus as $menu)
                            @if(\Illuminate\Support\Facades\Route::has($menu->route_name))
                                <a href="{{ route($menu->route_name) }}"
                                    class="{{ request()->routeIs($menu->route_pattern) ? 'active' : '' }}">
                                    <span class="material-symbols-outlined">{{ $menu->icon }}</span>
                                    <span>{{ __($menu->label) }}</span>
                                </a>
                            @endif
                        @endforeach
                    @endif
                    @if($superadminMenus->isNotEmpty())
                        <div class="crm-nav-divider">{{ __('Superadmin') }}</div>
                        @foreach($superadminMenus as $menu)
                            @if(\Illuminate\Support\Facades\Route::has($menu->route_name))
                                <a href="{{ route($menu->route_name) }}"
                                    class="{{ request()->routeIs($menu->route_pattern) ? 'active' : '' }}">
                                    <span class="material-symbols-outlined">{{ $menu->icon }}</span>
                                    <span>{{ __($menu->label) }}</span>
                                </a>
                            @endif
                        @endforeach
                    @endif
                </nav>
            </aside>

            <div class="crm-main">
                <header class="crm-topbar">
                    <div class="crm-topbar-left">
                        <button type="button" id="crm-mobile-menu-btn" class="crm-mobile-menu-btn"
                            aria-label="{{ __('Open navigation') }}">
                            <span class="material-symbols-outlined">menu</span>
                        </button>
                        @if(isset($activeOrganization))
                            <div class="crm-global-search">
                                <span class="material-symbols-outlined crm-global-search-icon">search</span>
                                <input type="search" id="crm-global-search-input"
                                    placeholder="{{ __('Search leads, contacts, deals, campaigns...') }}" autocomplete="off">
                                <div id="crm-global-search-results" class="crm-dropdown-panel" style="display:none;"></div>
                            </div>
                        @else
                            <span class="crm-muted">{{ __('No active organization selected') }}</span>
                        @endif
                    </div>

                    <div class="crm-topbar-right">
                        @include('partials.pwa-install-button', ['id' => 'crm-pwa-install-btn'])

                        <div class="crm-user-menu-wrap">
                            <button type="button" id="crm-user-menu-btn" class="crm-user-pill" aria-expanded="false"
                                aria-haspopup="true" aria-controls="crm-user-menu-panel"
                                aria-label="{{ __('Account & Workspace Menu') }}">
                                <span class="crm-user-avatar">
                                    <span class="material-symbols-outlined" style="font-size:17px;">person</span>
                                    <span id="crm-user-notif-dot" class="crm-user-notif-dot" style="display:none;"
                                        aria-hidden="true"></span>
                                </span>
                                <span class="crm-user-pill-name">{{ auth()->user()->name }}</span>
                                <span class="material-symbols-outlined crm-user-pill-chevron"
                                    aria-hidden="true">expand_more</span>
                            </button>

                            <div id="crm-user-menu-panel" class="crm-dropdown-panel crm-user-menu-panel"
                                style="display:none;" role="region" aria-label="{{ __('User Menu') }}">
                                <div class="crm-user-menu-header">
                                    <strong>{{ auth()->user()->name }}</strong>
                                    @if(auth()->user()->email)
                                        <div class="crm-muted" style="font-size:0.78rem; word-break:break-all;">{{ auth()->user()->email }}</div>
                                    @endif
                                    @if(isset($activeOrganization) && isset($activeRole))
                                        <div style="margin-top:0.35rem; display:flex; align-items:center; gap:0.4rem; flex-wrap:wrap;">
                                            <span class="crm-muted" style="font-size:0.76rem;">{{ $activeOrganization->name }}</span>
                                            <x-role-badge :role="$activeRole" />
                                        </div>
                                    @endif
                                </div>

                                <div class="crm-user-menu-section">
                                    <span class="crm-user-menu-label">{{ __('Company / Workspace') }}</span>
                                    @livewire('tenancy.organization-switcher')
                                </div>

                                @if(isset($activeOrganization) || auth()->user()?->isSuperadmin())
                                    <div class="crm-user-menu-section">
                                        <div class="crm-notif-wrap crm-user-menu-notif">
                                            <button type="button" id="crm-notif-btn" class="crm-user-menu-row-btn"
                                                aria-expanded="false" aria-controls="crm-notif-panel"
                                                aria-label="{{ __('Notifications') }}" title="{{ __('Notifications') }}">
                                                <span style="display:inline-flex; align-items:center; gap:0.45rem;">
                                                    <span class="material-symbols-outlined" style="font-size:18px;">notifications</span>
                                                    <span>{{ __('Notifications') }}</span>
                                                </span>
                                                <span id="crm-notif-count" class="crm-notif-badge crm-notif-badge-inline"
                                                    style="display:none;">0</span>
                                            </button>
                                            <div id="crm-notif-panel" class="crm-user-notif-panel" style="display:none;"></div>
                                        </div>
                                    </div>
                                @endif

                                <div class="crm-user-menu-section">
                                    <span class="crm-user-menu-label">{{ __('Language') }}</span>
                                    @include('partials.language-switcher', ['switcherId' => 'topbar'])
                                </div>

                                <div class="crm-user-menu-footer">
                                    <form method="POST" action="{{ route('logout') }}" style="margin:0;">
                                        @csrf
                                        <button type="submit"
                                            class="crm-btn crm-btn-secondary crm-btn-sm crm-btn-block">{{ __('Sign Out') }}</button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                </header>

                <main class="crm-content">
                    <div id="crm-flash-area">
                        @if(session('status'))
                            <div class="crm-alert crm-alert-success">{{ session('status') }}</div>
                        @endif
                        @if($errors->any())
                            <div class="crm-alert crm-alert-error">{{ $errors->first() }}</div>
                        @endif
                    </div>

                    @yield('content')
                </main>

                <nav class="crm-bottom-nav" aria-label="{{ __('Mobile Navigation') }}">
                    <a href="{{ route('dashboard') }}" class="{{ request()->routeIs('dashboard') ? 'active' : '' }}">
                        <span class="material-symbols-outlined">home</span>
                        <span>{{ __('Home') }}</span>
                    </a>
                    @if(isset($activeOrganization))
                        @if($canMenu('leads.view'))
                            <a href="{{ route('leads.index') }}" class="{{ request()->routeIs('leads.*') ? 'active' : '' }}">
                                <span class="material-symbols-outlined">inbox</span>
                                <span>{{ __('Leads') }}</span>
                            </a>
                        @endif
                        @if($canMenu('deals.view'))
                            <a href="{{ route('deals.index') }}" class="{{ request()->routeIs('deals.*') ? 'active' : '' }}">
                                <span class="material-symbols-outlined">handshake</span>
                                <span>{{ __('Deals') }}</span>
                            </a>
                        @endif
                        @if($isWhatsAppConfigured && $canMenu('whatsapp.view'))
                            <a href="{{ route('whatsapp.chat') }}"
                                class="{{ request()->routeIs('whatsapp.chat') ? 'active' : '' }}">
                                <span class="material-symbols-outlined">chat</span>
                                <span>{{ __('Chat') }}</span>
                            </a>
                        @endif
                    @else
                        @if(auth()->user()?->isSuperadmin())
                            <a href="{{ route('organizations.index') }}"
                                class="{{ request()->routeIs('organizations.*') ? 'active' : '' }}">
                                <span class="material-symbols-outlined">corporate_fare</span>
                                <span>{{ __('Orgs') }}</span>
                            </a>
                        @endif
                    @endif
                    <button type="button" id="crm-bottom-menu-btn">
                        <span class="material-symbols-outlined">menu</span>
                        <span>{{ __('More') }}</span>
                    </button>
                </nav>
            </div>
        </div>
    @else
        <div class="crm-auth-wrapper">
            <div class="crm-auth-ambient-tl" aria-hidden="true"></div>
            <div class="crm-auth-ambient-br" aria-hidden="true"></div>

            <div class="crm-auth-container @yield('auth_width_class')">
                <div class="crm-auth-brand"
                    style="justify-content: space-between; width: 100%; flex-wrap: wrap; gap: 0.75rem;">
                    <a href="{{ route('home') }}" class="crm-auth-brand-link" aria-label="{{ config('app.name', 'RELXCRM') }}">
                        @include('partials.brand-logo', [
                            'variant' => 'auth',
                            'brandName' => config('app.name', 'RELXCRM'),
                            'subtitle' => __('B2B & B2C Workspace'),
                        ])
                    </a>
                    <div style="display:flex; align-items:center; gap:0.5rem; flex-wrap:wrap;">
                        @include('partials.pwa-install-button', ['id' => 'crm-pwa-install-btn'])
                        @include('partials.language-switcher', ['switcherId' => 'auth'])
                    </div>
                </div>

                <div class="crm-auth-card">
                    @if(session('status'))
                        <div class="crm-alert crm-alert-success">{{ session('status') }}</div>
                    @endif
                    @if($errors->any())
                        <div class="crm-alert crm-alert-error">{{ $errors->first() }}</div>
                    @endif
                    @yield('content')
                </div>

                <div class="crm-auth-footer-meta">
                    <span>{{ __("Multi-Tenant CRM") }}</span>
                    <span class="crm-auth-dot"></span>
                    <span>{{ __("256-bit SSL") }}</span>
                    <span class="crm-auth-dot"></span>
                    <a href="{{ route('legal.privacy') }}">{{ __('Privacy') }}</a>
                    <span class="crm-auth-dot"></span>
                    <a href="{{ route('legal.terms') }}">{{ __('Terms') }}</a>
                    <span class="crm-auth-dot"></span>
                    <a href="{{ route('legal.billing') }}">{{ __('Billing Policy') }}</a>
                </div>
            </div>
        </div>
    @endauth

    @include('partials.language-selection-popup')
    @include('partials.pwa-ui')

    @auth
        @if(config('ai-copilot.enabled') && isset($activeOrganization))
            @livewire('ai-copilot.widget', ['organizationId' => $activeOrganization->id])
        @endif
    @endauth

    <script>
        window.CRM_I18N = @json(\App\Support\LocaleHelper::jsTranslations());
    </script>
    <script src="{{ asset('assets/js/jquery.min.js') }}"></script>
    <script src="{{ asset('assets/js/jquery.validate.min.js') }}"></script>
    <script src="{{ asset('assets/js/crm.js') }}"></script>
    <script src="{{ asset('assets/js/crm-validator.js') }}"></script>
    <script src="{{ asset('assets/js/pwa.js') }}"></script>
    @livewireScripts
    @stack('scripts')
</body>

</html>