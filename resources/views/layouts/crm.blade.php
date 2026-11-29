<!DOCTYPE html>
<html lang="{{ config('localization.supported.' . app()->getLocale() . '.html_lang', 'en-IN') }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', config('app.name'))</title>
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
    @livewireStyles
</head>

<body>
    @auth
        <div class="crm-shell">
            <div id="crm-sidebar-backdrop" class="crm-sidebar-backdrop"></div>
            <aside id="crm-sidebar" class="crm-sidebar">
                <div class="crm-brand">
                    <span class="crm-brand-icon">
                        <span class="material-symbols-outlined" style="font-size:20px;">token</span>
                    </span>
                    <span>{{ config('app.name', 'RELXCRM') }}</span>
                </div>
                <nav class="crm-nav">
                    @php
                        $perms = $activePermissions ?? [];
                        $canMenu = static fn (string $perm): bool => auth()->user()?->isSuperadmin() || in_array($perm, $perms, true);
                        $isWhatsAppConfigured = $whatsappConfigured
                            ?? (isset($activeOrganization) && \App\Modules\Communications\WhatsApp\Models\WhatsAppAccount::isConfiguredForOrganization((int) $activeOrganization->id));
                        $menus = $sidebarMenus ?? app(\App\Modules\Tenancy\Services\RbacService::class)->getSidebarMenus(auth()->user(), $activeOrganization ?? null);
                        $mainMenus = $menus->where('section', 'main');
                        $pipelineMenus = $menus->where('section', 'pipeline');
                        $superadminMenus = $menus->where('section', 'superadmin');
                    @endphp
                    @foreach($mainMenus as $menu)
                        @if(\Illuminate\Support\Facades\Route::has($menu->route_name))
                            <a href="{{ route($menu->route_name) }}" class="{{ request()->routeIs($menu->route_pattern) ? 'active' : '' }}">
                                <span class="material-symbols-outlined">{{ $menu->icon }}</span>
                                <span>{{ __($menu->label) }}</span>
                            </a>
                        @endif
                    @endforeach
                    @if($pipelineMenus->isNotEmpty())
                        <div class="crm-nav-divider">{{ __('Pipeline & Channels') }}</div>
                        @foreach($pipelineMenus as $menu)
                            @if(\Illuminate\Support\Facades\Route::has($menu->route_name))
                                <a href="{{ route($menu->route_name) }}" class="{{ request()->routeIs($menu->route_pattern) ? 'active' : '' }}">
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
                                <a href="{{ route($menu->route_name) }}" class="{{ request()->routeIs($menu->route_pattern) ? 'active' : '' }}">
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
                            <strong>{{ $activeOrganization->name }}</strong>
                            @if(isset($activeRole))
                                <x-role-badge :role="$activeRole" />
                            @endif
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
                        <button type="button" id="crm-pwa-install-btn" class="crm-btn crm-btn-secondary crm-btn-sm crm-pwa-install-btn"
                            style="display:none;" aria-label="{{ __('Install App') }}">
                            <span class="material-symbols-outlined" style="font-size:16px;">download</span>
                            <span>{{ __('Install App') }}</span>
                        </button>
                        @include('partials.language-switcher', ['switcherId' => 'topbar'])
                        @if(isset($activeOrganization))
                            <div class="crm-notif-wrap">
                                <button type="button" id="crm-notif-btn" class="crm-icon-btn"
                                    aria-label="{{ __('Notifications') }}" title="{{ __('Notifications') }}">
                                    <span class="material-symbols-outlined">notifications</span>
                                    <span id="crm-notif-count" class="crm-notif-badge" style="display:none;">0</span>
                                </button>
                                <div id="crm-notif-panel" class="crm-dropdown-panel" style="display:none;"></div>
                            </div>
                        @endif
                        @livewire('tenancy.organization-switcher')
                        <span class="crm-user-pill">
                            <span class="crm-user-avatar">
                                <span class="material-symbols-outlined" style="font-size:17px;">person</span>
                            </span>
                            <span>{{ auth()->user()->name }}</span>
                        </span>
                        <form method="POST" action="{{ route('logout') }}" style="margin:0;">
                            @csrf
                            <button type="submit" class="crm-btn crm-btn-secondary crm-btn-sm">{{ __('Sign Out') }}</button>
                        </form>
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
                <div class="crm-auth-brand" style="justify-content: space-between; width: 100%;">
                    <div style="display:flex; align-items:center; gap:0.75rem;">
                        <a href="{{ route('home') }}">
                            <div class="crm-auth-brand-badge">
                                <span class="material-symbols-outlined"
                                    style="font-size:28px;font-variation-settings:'FILL' 1;">dataset</span>
                            </div>
                        </a>
                        <div class="crm-auth-brand-text">
                            <span class="crm-auth-brand-name">{{ config('app.name', 'RELXCRM') }}</span>
                            <span class="crm-auth-brand-sub">{{ __('B2B & B2C Workspace') }}</span>
                        </div>
                    </div>
                    @include('partials.language-switcher', ['switcherId' => 'auth'])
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

    <script>
        window.CRM_I18N = @json(\App\Support\LocaleHelper::jsTranslations());
    </script>
    <script src="{{ asset('assets/js/jquery.min.js') }}"></script>
    <script src="{{ asset('assets/js/crm.js') }}"></script>
    <script src="{{ asset('assets/js/pwa.js') }}"></script>
    @livewireScripts
    @stack('scripts')
</body>

</html>