<header class="bar" id="bar"><div class="wrap">
  <a class="brand" href="{{ route('home') }}#top" aria-label="Easy Tech home"><i>E</i>Easy Tech</a>
  <nav class="links" aria-label="Main"><a href="{{ route('home') }}#top">Home</a><a href="{{ route('home') }}#fleet">Laptops</a><a href="{{ route('home') }}#why">Why us</a><a href="{{ route('home') }}#shop">Shop</a><a href="{{ route('home') }}#services">Services</a></nav>
  <div class="bar-r">
    @guest
    <a class="pill ghost" href="{{ route('login') }}">Sign in</a>
    @else
    @if(auth()->user()->hasRole('admin') || auth()->user()->hasRole('staff'))
    <a class="pill ghost" href="{{ route('admin.dashboard') }}">Dashboard</a>
    @else
    <a class="pill ghost" href="{{ route('orders.index') }}">My orders</a>
    <form method="POST" action="{{ route('logout') }}" style="display:inline">@csrf<button class="pill ghost" type="submit">Sign out</button></form>
    @endif
    @endguest
    <button class="mobile-search-btn" id="mobileSearchBtn" type="button" aria-label="Search">⌕</button>
    <button class="pill solid" id="openBag" type="button" aria-label="Open bag">Bag <span class="bagn" id="bagN">0</span></button>
    <button class="menu-btn" id="menuBtn" type="button" aria-expanded="false" aria-controls="mobileMenu" aria-label="Open menu">
      <span></span><span></span><span></span>
    </button>
  </div>
</div></header>

<div class="mobile-menu-backdrop" id="mobileMenuBackdrop" hidden></div>
<aside class="mobile-menu" id="mobileMenu" aria-hidden="true" aria-label="Mobile navigation">
  <div class="mobile-menu-head">
    <strong>Easy Tech</strong>
    <button id="closeMobileMenu" type="button" aria-label="Close menu">×</button>
  </div>
  <form class="mobile-search" action="{{ route('home') }}" method="get">
    <label class="sr-only" for="mobileSearch">Search</label>
    <input id="mobileSearch" name="q" type="search" placeholder="Search Easy Tech">
    <button type="submit" aria-label="Submit search">Search</button>
  </form>
  <nav aria-label="Mobile">
    <a href="{{ route('home') }}#top">Home</a>
    <a href="{{ route('home') }}#fleet">Laptops</a>
    <a href="{{ route('home') }}#shop">Shop</a>
    <a href="{{ route('home') }}#services">Services</a>
  </nav>
  <div class="mobile-account">
    @guest
      <a href="{{ route('login') }}">Sign in</a>
    @else
      @if(auth()->user()->hasRole('admin') || auth()->user()->hasRole('staff'))
        <a href="{{ route('admin.dashboard') }}">Dashboard</a>
      @else
        <a href="{{ route('orders.index') }}">My orders</a>
        <form method="POST" action="{{ route('logout') }}">@csrf<button type="submit">Sign out</button></form>
      @endif
    @endguest
  </div>
</aside>
