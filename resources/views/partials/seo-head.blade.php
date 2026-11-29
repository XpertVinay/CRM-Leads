@php
    $seoTitle = $seoTitle ?? ($brandName ?? config('app.name', 'RELXCRM'));
    $seoDescription = $seoDescription ?? __('Capture high-intent enquiries from WhatsApp, Instagram, Google, Justdial, and IndiaMART in one focused pipeline.');
    $seoRobots = $seoRobots ?? 'index, follow';
    $seoCanonical = $seoCanonical ?? url()->current();
    $seoOgType = $seoOgType ?? 'website';
    $seoBrand = $seoBrand ?? ($brandName ?? config('app.name', 'RELXCRM'));
    $hasOgBanner = is_file(public_path('assets/img/relxcrm-og.png'));
    $defaultSeoImage = $hasOgBanner
        ? asset('assets/img/relxcrm-og.png')
        : asset('icons/icon-512x512.png');
    $seoImage = $seoImage ?? $defaultSeoImage;
    $seoImageWidth = $seoImageWidth ?? ($hasOgBanner && $seoImage === $defaultSeoImage ? 1200 : 512);
    $seoImageHeight = $seoImageHeight ?? ($hasOgBanner && $seoImage === $defaultSeoImage ? 630 : 512);
    $seoImageType = $seoImageType ?? 'image/png';
    $seoTwitterCard = $seoTwitterCard ?? 'summary_large_image';
    $seoLocaleMap = [
        'en_IN' => 'en_IN',
        'hi_Latn' => 'en_IN',
        'hi' => 'hi_IN',
    ];
    $seoOgLocale = $seoLocaleMap[app()->getLocale()] ?? 'en_IN';
    $includeHreflang = $includeHreflang ?? false;
@endphp

<meta name="description" content="{{ $seoDescription }}">
<meta name="robots" content="{{ $seoRobots }}">
<link rel="canonical" href="{{ $seoCanonical }}">
<link rel="image_src" href="{{ $seoImage }}">

@if($includeHreflang)
    <link rel="alternate" hreflang="en-IN" href="{{ $seoCanonical }}">
    <link rel="alternate" hreflang="hi-IN" href="{{ $seoCanonical }}?lang=hi">
    <link rel="alternate" hreflang="x-default" href="{{ $seoCanonical }}">
@endif

<meta property="og:type" content="{{ $seoOgType }}">
<meta property="og:site_name" content="{{ $seoBrand }}">
<meta property="og:locale" content="{{ $seoOgLocale }}">
@if($includeHreflang)
    <meta property="og:locale:alternate" content="{{ $seoOgLocale === 'hi_IN' ? 'en_IN' : 'hi_IN' }}">
@endif
<meta property="og:title" content="{{ $seoTitle }}">
<meta property="og:description" content="{{ $seoDescription }}">
<meta property="og:url" content="{{ $seoCanonical }}">
<meta property="og:image" content="{{ $seoImage }}">
@if(str_starts_with($seoImage, 'https://'))
    <meta property="og:image:secure_url" content="{{ $seoImage }}">
@endif
<meta property="og:image:type" content="{{ $seoImageType }}">
<meta property="og:image:width" content="{{ $seoImageWidth }}">
<meta property="og:image:height" content="{{ $seoImageHeight }}">
<meta property="og:image:alt" content="{{ $seoTitle }}">

<meta name="twitter:card" content="{{ $seoTwitterCard }}">
<meta name="twitter:url" content="{{ $seoCanonical }}">
<meta name="twitter:title" content="{{ $seoTitle }}">
<meta name="twitter:description" content="{{ $seoDescription }}">
<meta name="twitter:image" content="{{ $seoImage }}">
<meta name="twitter:image:alt" content="{{ $seoTitle }}">
