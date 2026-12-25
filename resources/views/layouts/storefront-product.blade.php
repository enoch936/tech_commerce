<!doctype html>
<html lang="{{ app()->getLocale() === 'am' ? 'am' : 'en' }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="theme-color" content="#ffffff">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>{{ $productMeta['title'] ?? 'Easy Tech' }}</title>
@if(!empty($productMeta['description']))
<meta name="description" content="{{ $productMeta['description'] }}">
@endif
<link rel="preload" href="/assets/fonts/inter-tight-700.ttf" as="font" type="font/ttf" crossorigin>
<link rel="preload" href="/assets/fonts/instrument-sans-400.ttf" as="font" type="font/ttf" crossorigin>
<link rel="stylesheet" href="/assets/css/easytech.css">
<link rel="stylesheet" href="/assets/css/pages.css">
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
<body class="pp-shell{{ !empty($layoutAnnouncement) ? ' has-announce' : '' }}">
@include('home.partials.header', ['solidHeader' => true])

<main id="top" class="pp-main">
@yield('content')
</main>

@include('home.partials.footer')
@include('home.partials.bottom-nav')
<div class="layer side" id="lBag"><div class="bagpanel" role="dialog" aria-label="Your bag">
  <div class="bp-head"><h3>Your bag</h3><button class="x" style="position:static" data-close aria-label="Close">×</button></div>
  <div class="bp-rows" id="bagRows"></div><div class="bp-foot" id="bagFoot"></div>
</div></div>
<div class="layer" id="lCheck"><div class="sheet"><button class="x" data-close aria-label="Close">×</button><div class="co" id="co"></div></div></div>
<div class="proc" id="proc" role="alertdialog" aria-live="polite"><div class="proc-in" id="procIn"></div></div>
<div class="toast" id="toast" role="status"></div>
<script src="/assets/js/helpers.js" nonce="{{ $cspNonce ?? '' }}" defer></script>
<script src="/assets/js/api.js" nonce="{{ $cspNonce ?? '' }}" defer></script>
<script src="/assets/js/state.js" nonce="{{ $cspNonce ?? '' }}" defer></script>
<script src="/assets/js/data.js" nonce="{{ $cspNonce ?? '' }}" defer></script>
<script src="/assets/js/search.js" nonce="{{ $cspNonce ?? '' }}" defer></script>
<script src="/assets/js/bag.js" nonce="{{ $cspNonce ?? '' }}" defer></script>
<script src="/assets/js/layers.js" nonce="{{ $cspNonce ?? '' }}" defer></script>
<script src="/assets/js/checkout.js" nonce="{{ $cspNonce ?? '' }}" defer></script>
<script src="/assets/js/events.js" nonce="{{ $cspNonce ?? '' }}" defer></script>
<script src="/assets/js/product-detail.js" nonce="{{ $cspNonce ?? '' }}" defer></script>
<script src="/assets/js/mobile-menu.js" nonce="{{ $cspNonce ?? '' }}" defer></script>
</body>
</html>
