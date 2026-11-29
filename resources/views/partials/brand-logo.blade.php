@php
    $rawBrand = (string) ($brandName ?? config('app.name', 'RELXCRM'));
    $isRelx = in_array(strtolower(trim($rawBrand)), ['relxcrm', 'relx crm'], true);
    $variant = $variant ?? 'nav'; // 'nav' | 'sidebar' | 'auth' | 'footer'
    $uid = preg_replace('/[^a-zA-Z0-9_-]/', '', $variant) . '_' . substr(md5(uniqid((string) mt_rand(), true)), 0, 6);
    $iconSize = match ($variant) {
        'auth' => 48,
        'sidebar' => 36,
        'footer' => 34,
        default => 38,
    };
@endphp

<span class="relx-logo relx-logo--{{ $variant }}">
    <span class="relx-logo-mark" aria-hidden="true">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512" width="{{ $iconSize }}" height="{{ $iconSize }}" fill="none">
            <defs>
                <linearGradient id="relxBg_{{ $uid }}" x1="48" y1="36" x2="468" y2="476" gradientUnits="userSpaceOnUse">
                    <stop offset="0%" stop-color="#2c1ec2"/>
                    <stop offset="52%" stop-color="#3525cd"/>
                    <stop offset="100%" stop-color="#4f46e5"/>
                </linearGradient>
                <radialGradient id="relxGlow_{{ $uid }}" cx="0" cy="0" r="1" gradientUnits="userSpaceOnUse" gradientTransform="translate(136 112) rotate(48) scale(360)">
                    <stop offset="0%" stop-color="#a5b4fc" stop-opacity="0.28"/>
                    <stop offset="100%" stop-color="#4f46e5" stop-opacity="0"/>
                </radialGradient>
                <linearGradient id="relxTop_{{ $uid }}" x1="158" y1="142" x2="344" y2="260" gradientUnits="userSpaceOnUse">
                    <stop offset="0%" stop-color="#ffffff"/>
                    <stop offset="70%" stop-color="#eef2ff"/>
                    <stop offset="100%" stop-color="#ffffff"/>
                </linearGradient>
                <linearGradient id="relxLeg_{{ $uid }}" x1="244" y1="264" x2="344" y2="368" gradientUnits="userSpaceOnUse">
                    <stop offset="0%" stop-color="#e0e7ff"/>
                    <stop offset="100%" stop-color="#c7d2fe"/>
                </linearGradient>
                <linearGradient id="relxDot_{{ $uid }}" x1="316" y1="130" x2="362" y2="176" gradientUnits="userSpaceOnUse">
                    <stop offset="0%" stop-color="#34d399"/>
                    <stop offset="100%" stop-color="#059669"/>
                </linearGradient>
                <mask id="relxMask_{{ $uid }}">
                    <rect width="512" height="512" fill="#ffffff"/>
                    <circle cx="338" cy="154" r="39" fill="#000000"/>
                </mask>
            </defs>
            <rect width="512" height="512" rx="124" fill="url(#relxBg_{{ $uid }})"/>
            <rect width="512" height="512" rx="124" fill="url(#relxGlow_{{ $uid }})"/>
            <rect x="3" y="3" width="506" height="506" rx="121" stroke="#ffffff" stroke-opacity="0.16" stroke-width="6"/>
            <g mask="url(#relxMask_{{ $uid }})">
                <path d="M 244 264 L 344 368" stroke="url(#relxLeg_{{ $uid }})" stroke-width="46" stroke-linecap="round" stroke-linejoin="round"/>
                <path d="M 158 220 L 158 188 C 158 156 182 142 218 142 L 268 142 C 318 142 344 168 344 202 C 344 238 316 260 266 260" stroke="url(#relxTop_{{ $uid }})" stroke-width="46" stroke-linecap="round" stroke-linejoin="round"/>
                <path d="M 158 368 L 158 308 C 158 274 182 260 218 260 L 268 260" stroke="#ffffff" stroke-width="46" stroke-linecap="round" stroke-linejoin="round"/>
            </g>
            <path d="M 326 111 A 44 44 0 0 1 381 165" stroke="#6ee7b7" stroke-width="10" stroke-linecap="round" stroke-opacity="0.92"/>
            <circle cx="338" cy="154" r="24" fill="url(#relxDot_{{ $uid }})"/>
        </svg>
    </span>
    <span class="relx-logo-text">
        <span class="relx-logo-wordmark">
            @if($isRelx)
                <span class="relx-logo-lead">Relx</span><span class="relx-logo-crm">CRM</span>
            @else
                {{ $rawBrand }}
            @endif
        </span>
        @if(!empty($subtitle))
            <span class="relx-logo-sub">{{ $subtitle }}</span>
        @endif
    </span>
</span>
