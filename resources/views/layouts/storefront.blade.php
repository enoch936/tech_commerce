<!doctype html>
<html lang="{{ app()->getLocale() === 'am' ? 'am' : 'en' }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="theme-color" content="#ffffff">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>Easy Tech — PCs, laptops and gaming gear in Addis Ababa</title>
<link rel="preload" href="/assets/fonts/inter-tight-700.ttf" as="font" type="font/ttf" crossorigin>
<link rel="preload" href="/assets/fonts/instrument-sans-400.ttf" as="font" type="font/ttf" crossorigin>
<link rel="preload" as="image" href="/assets/img/easytech-hero.webp" type="image/webp">
<link rel="stylesheet" href="/assets/css/easytech.css">
<link rel="stylesheet" href="/assets/css/reference-theme.css">
@php
$etConfig = [
    'currency' => $currency ?? 'ETB',
    'sandboxUi' => (bool) ($sandboxUi ?? false),
    'authenticated' => auth()->check(),
    'user' => auth()->check() ? ['name' => auth()->user()->name, 'email' => auth()->user()->email] : null,
    'wishlist' => array_values(array_map('intval', $layoutWishlistIds ?? [])),
];
@endphp
<script type="application/json" id="et-config" nonce="{{ $cspNonce ?? '' }}">@json($etConfig)</script>
</head>
<body class="{{ !empty($layoutAnnouncement) ? 'has-announce' : '' }}">
@yield('content')
<script src="/assets/js/helpers.js" nonce="{{ $cspNonce ?? '' }}" defer></script>
<script src="/assets/js/api.js" nonce="{{ $cspNonce ?? '' }}" defer></script>
<script src="/assets/js/state.js" nonce="{{ $cspNonce ?? '' }}" defer></script>
<script src="/assets/js/data.js" nonce="{{ $cspNonce ?? '' }}" defer></script>
<script src="/assets/js/search.js" nonce="{{ $cspNonce ?? '' }}" defer></script>
<script src="/assets/js/shop.js" nonce="{{ $cspNonce ?? '' }}" defer></script>
<script src="/assets/js/bag.js" nonce="{{ $cspNonce ?? '' }}" defer></script>
<script src="/assets/js/product-detail.js" nonce="{{ $cspNonce ?? '' }}" defer></script>
<script src="/assets/js/layers.js" nonce="{{ $cspNonce ?? '' }}" defer></script>
<script src="/assets/js/checkout.js" nonce="{{ $cspNonce ?? '' }}" defer></script>
<script src="/assets/js/hero.js" nonce="{{ $cspNonce ?? '' }}" defer></script>
<script src="/assets/js/fleet.js" nonce="{{ $cspNonce ?? '' }}" defer></script>
<script src="/assets/js/bar.js" nonce="{{ $cspNonce ?? '' }}" defer></script>
<script src="/assets/js/events.js" nonce="{{ $cspNonce ?? '' }}" defer></script>
<script src="/assets/js/app.js" nonce="{{ $cspNonce ?? '' }}" defer></script>
<script src="/assets/js/mobile-menu.js" nonce="{{ $cspNonce ?? '' }}" defer></script>
</body>
</html>
