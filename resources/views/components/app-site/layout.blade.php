{{-- One layout for both apps. $page is the app's `page` block (config/face_branding.php or config/nany_social.php). --}}
@props(['seo', 'page'])
@php
    $dashboard = config('nany_social.app_url');
    $phoneApp = config('face_branding.play_url');
    $link = 'text-soft hover:text-cyan';
@endphp
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $seo->title }}</title>
<meta name="description" content="{{ $seo->description }}">
<meta name="robots" content="{{ $seo->robots }}">
<link rel="canonical" href="{{ $seo->canonical }}">
<meta name="color-scheme" content="dark">
<meta name="theme-color" content="#0b1013">
<meta property="og:type" content="website">
<meta property="og:site_name" content="{{ $page['name'] }}">
<meta property="og:title" content="{{ $seo->title }}">
<meta property="og:description" content="{{ $seo->description }}">
<meta property="og:url" content="{{ $seo->canonical }}">
<meta property="og:image" content="{{ url(config('blog.logo')) }}">
<meta name="twitter:card" content="summary">
<link rel="icon" href="/favicon.ico" sizes="48x48">
<link rel="apple-touch-icon" href="/apple-touch-icon.png" sizes="180x180">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Space+Grotesk:wght@600;700&display=swap" rel="stylesheet">
{{ \App\Support\InlineAssets::css('resources/css/nany-social.css') }}
</head>
<body class="bg-night font-sans text-[17px] leading-relaxed text-snow antialiased">
<a href="#main" class="skip">Skip to content</a>

<header class="sticky top-0 z-40 border-b border-edge bg-night/95 backdrop-blur">
    <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-x-4 gap-y-2 px-5 py-3 sm:py-4">
        <a href="{{ $page['path'] }}" class="flex items-center gap-2.5 font-display text-xl font-bold"><img src="/logo-64.png" alt="" width="32" height="32" class="block size-8 rounded-lg">@if ($page['tagline'])<span class="flex flex-col leading-tight">{{ $page['name'] }}<span class="font-sans text-xs font-medium text-soft">{{ $page['tagline'] }}</span></span>@else{{ $page['name'] }}@endif</a>
        <nav aria-label="Main" class="flex flex-wrap items-center gap-x-4 gap-y-1 text-[15px] sm:gap-x-6 sm:text-[17px]">
            <a href="{{ route($page['pricing_route']) }}" data-testid="nav-prices" class="{{ $link }}">Prices</a>
            <a href="{{ $page['path'] }}#questions" class="{{ $link }} max-sm:hidden">Questions</a>
            <a href="{{ $page['docs'] }}" class="{{ $link }} max-sm:hidden">Docs</a>
            @if ($page['sign_in'])
                <a href="{{ $page['sign_in'] }}" class="{{ $link }}">Sign in</a>
            @endif
            <a href="{{ $page['button']['href'] }}" class="inline-flex min-h-11 items-center rounded-xl bg-cyan px-5 font-semibold text-on-cyan hover:bg-cyan-light">{{ $page['button']['label'] }}</a>
        </nav>
    </div>
</header>

<main id="main">
    {{ $slot }}
</main>

<footer class="border-t border-edge">
    <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-4 px-5 py-8 text-sm text-soft">
        <p>&copy; {{ date('Y') }} Protim Soft. {{ $page['name'] }} is a <a href="{{ route('home') }}" class="underline hover:text-cyan">Nanybot</a> service.</p>
        <nav aria-label="Legal and help" class="flex flex-wrap gap-x-5 gap-y-2">
            <a href="{{ $page['docs'] }}" class="{{ $link }}">Docs</a>
            @if ($page['mobile_app_link'])
                <a href="{{ $phoneApp }}" class="{{ $link }}">Mobile app</a>
            @endif
            <a href="{{ $dashboard }}/extension/social-connector" class="{{ $link }}">Browser extension</a>
            <a href="{{ $dashboard }}/terms" class="{{ $link }}">Terms</a>
            <a href="{{ $dashboard }}/privacy" class="{{ $link }}">Privacy</a>
            <a href="{{ $dashboard }}/data-deletion" class="{{ $link }}">Data deletion</a>
            <a href="{{ route('contact') }}" class="{{ $link }}">Contact</a>
        </nav>
    </div>
</footer>
<x-visit-beacon />
</body>
</html>
