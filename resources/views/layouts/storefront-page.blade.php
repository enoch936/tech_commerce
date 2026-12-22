<!doctype html>
<html lang="{{ app()->getLocale() === 'am' ? 'am' : 'en' }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="theme-color" content="#ffffff">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>@yield('title', 'Easy Tech')</title>
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter+Tight:wght@400;500;600;700;800&family=Instrument+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/assets/css/easytech.css">
<link rel="stylesheet" href="/assets/css/pages.css">
</head>
<body class="et-page-shell">
<header class="bar solid" id="bar"><div class="wrap">
  <a class="brand" href="{{ route('home') }}" aria-label="Easy Tech home"><i>E</i>Easy Tech</a>
  <nav class="links" aria-label="Main">
    <a href="{{ route('home') }}">Home</a>
    <a href="{{ route('home') }}#shop">Shop</a>
    <a href="{{ route('orders.track') }}">Track order</a>
  </nav>
  <div class="bar-r">
    @guest
      <a class="pill ghost" href="{{ route('login') }}">Sign in</a>
      <a class="pill solid" href="{{ route('register') }}">Create account</a>
    @else
      @if(auth()->user()->hasRole('admin') || auth()->user()->hasRole('staff'))
        <a class="pill ghost" href="{{ route('admin.dashboard') }}">Dashboard</a>
      @endif
      <a class="pill ghost" href="{{ route('orders.index') }}">My orders</a>
      <form method="POST" action="{{ route('logout') }}" style="display:inline">@csrf<button class="pill solid" type="submit">Sign out</button></form>
    @endguest
    <a class="pill ghost" href="{{ route('locale.switch', app()->getLocale() === 'am' ? 'en' : 'am') }}" aria-label="Switch language">{{ app()->getLocale() === 'am' ? 'EN' : 'አማ' }}</a>
  </div>
</div></header>

<main class="et-page-main">
  <div class="wrap">
    @yield('content')
  </div>
</main>

@include('home.partials.footer')
<script src="/assets/js/auth-pages.js" nonce="{{ $cspNonce ?? '' }}"></script>
</body>
</html>
