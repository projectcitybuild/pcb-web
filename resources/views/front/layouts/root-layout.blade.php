@php
    // Section contents are already escaped by Blade, so these are echoed raw to avoid escaping them twice
    $siteName = 'Project City Build';
    $title = rtrim($__env->yieldContent('title', $siteName), '.');
    $documentTitle = str_contains($title, $siteName) ? $title : "{$title} - {$siteName}";
    $description = $__env->yieldContent('meta_description', 'Project City Build is a creative Minecraft community for city builders and players.');
    $canonicalUrl = $__env->yieldContent('canonical', request()->url());
    $hasCustomImage = $__env->hasSection('meta_image');
    $image = $__env->yieldContent('meta_image', url(Vite::asset('resources/images/hero.webp')));
    $imageAlt = $__env->yieldContent('meta_image_alt', 'Project City Build, a creative Minecraft community');
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="google-site-verification" content="Sp9E55tVkNph_ttvggLD52MY-ACeGfeivQbmWp7CWfo">
    <meta name="description" content="{!! $description !!}">
    <meta name="theme-color" content="#030712">
    <meta name="apple-mobile-web-app-title" content="PCB">
    @stack('meta')

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Inter:ital,opsz,wght@0,14..32,100..900;1,14..32,100..900&display=swap" rel="stylesheet">

    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('static/favicon/apple-touch-icon.png') }}">
    <link rel="icon" type="image/png" sizes="192x192" href="{{ asset('static/favicon/android-icon-192x192.png') }}">
    <link rel="icon" type="image/png" sizes="96x96" href="{{ asset('static/favicon/favicon-96x96.png') }}">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('static/favicon/favicon-32x32.png') }}">
    <link rel="icon" type="image/png" sizes="16x16" href="{{ asset('static/favicon/favicon-16x16.png') }}">
    <link rel="icon" type="image/x-icon" href="{{ asset('static/favicon/favicon.ico') }}">
    <link rel="canonical" href="{!! $canonicalUrl !!}">

    <meta property="og:url" content="{!! $canonicalUrl !!}">
    <meta property="og:title" content="{!! $title !!}">
    <meta property="og:description" content="{!! $description !!}">
    <meta property="og:image" content="{!! $image !!}">
    @unless ($hasCustomImage)
        <meta property="og:image:type" content="image/webp">
        <meta property="og:image:width" content="1559">
        <meta property="og:image:height" content="897">
    @endunless
    <meta property="og:image:alt" content="{!! $imageAlt !!}">
    <meta property="og:site_name" content="Project City Build">
    <meta property="og:type" content="@yield('og_type', 'website')">
    <meta property="og:locale" content="en_US">

    <meta name="twitter:card" content="{{ $hasCustomImage ? 'summary' : 'summary_large_image' }}">
    <meta name="twitter:site" content="@PCB_Minecraft">
    <meta name="twitter:title" content="{!! $title !!}">
    <meta name="twitter:description" content="{!! $description !!}">
    <meta name="twitter:image" content="{!! $image !!}">
    <meta name="twitter:image:alt" content="{!! $imageAlt !!}">

    <title>{!! $documentTitle !!}</title>

    @vite([
        'resources/css/front.css',
        'resources/js/front/front.ts',
    ])

    @stack('head')
</head>
<body class="bg-gray-950">

<div id="app">
    @yield('body')
</div>

@stack('end')

</body>
</html>
