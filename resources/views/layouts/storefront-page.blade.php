<!doctype html>
<html lang="{{ app()->getLocale() === 'am' ? 'am' : 'en' }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="theme-color" content="#ffffff">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>@yield('title', 'Easy Tech')</title>
<link rel="preload" href="/assets/fonts/inter-tight-700.ttf" as="font" type="font/ttf" crossorigin>
<link rel="preload" href="/assets/fonts/instrument-sans-400.ttf" as="font" type="font/ttf" crossorigin>
<link rel="stylesheet" href="/assets/css/easytech.css">
<link rel="stylesheet" href="/assets/css/pages.css">
@stack('head')
</head>
<body class="et-page-shell{{ !empty($layoutAnnouncement) ? ' has-announce' : '' }}">
@include('home.partials.announce')
<header class="bar solid" id="bar"><div class="wrap">
  <a class="brand" href="{{ route('home') }}" aria-label="Easy Tech home"><i>E</i>Easy Tech</a>
  <nav class="links" aria-label="Main">
    <a class="nav-item" href="{{ route('home') }}" aria-label="Home">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 10.5 12 3l9 7.5"/><path d="M5 9.5V21h14V9.5"/><path d="M9.5 21v-6h5v6"/></svg>
      <span>Home</span>
    </a>
    <a class="nav-item" href="{{ route('home') }}#shop" aria-label="Shop">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 8h12l1 12H5L6 8Z"/><path d="M9 8V6a3 3 0 0 1 6 0v2"/></svg>
      <span>Shop</span>
    </a>
    <a class="nav-item" href="{{ route('orders.track') }}" aria-label="Track order">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
      <span>Track order</span>
    </a>
  </nav>
  <div class="bar-r">
    @guest
      <a class="icon-link" href="{{ route('login') }}" aria-label="Sign in">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21c1.5-4 5-6 8-6s6.5 2 8 6"/></svg>
        <span class="icon-label">Sign in</span>
      </a>
    @else
      @if(auth()->user()->hasRole('admin') || auth()->user()->hasRole('staff'))
        <a class="icon-link" href="{{ route('admin.dashboard') }}" aria-label="Dashboard"><span class="icon-label">Dashboard</span></a>
      @endif
      <a class="icon-link" href="{{ route('orders.index') }}" aria-label="My orders">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 3h12v18l-3-2-3 2-3-2-3 2V3Z"/><path d="M9 8h6M9 12h6"/></svg>
        <span class="icon-label">My orders</span>
      </a>
      <form method="POST" action="{{ route('logout') }}" style="display:inline">@csrf<button class="icon-link" type="submit" aria-label="Sign out">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10 4H5v16h5"/><path d="M14 8l4 4-4 4M18 12H9"/></svg>
        <span class="icon-label">Sign out</span>
      </button></form>
    @endguest
  </div>
</div></header>

<main class="et-page-main">
  <div class="wrap">
    @yield('content')
  </div>
</main>

@include('home.partials.footer')
<script src="/assets/js/auth-pages.js" nonce="{{ $cspNonce ?? '' }}"></script>
@stack('scripts')
</body>
</html>
