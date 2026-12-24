@include('home.partials.announce')
<header class="bar{{ !empty($solidHeader) ? ' solid' : '' }}" id="bar"><div class="wrap">
  <a class="brand" href="{{ route('home') }}#top" aria-label="Easy Tech home"><i>E</i>Easy Tech</a>
  <nav class="links" aria-label="Main">
    <a class="nav-item" href="{{ route('home') }}#top" aria-label="Home">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 10.5 12 3l9 7.5"/><path d="M5 9.5V21h14V9.5"/><path d="M9.5 21v-6h5v6"/></svg>
      <span>Home</span>
    </a>
    <a class="nav-item" href="{{ route('home') }}#shop" data-jump-cat="Laptops" aria-label="Laptops">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="5" width="16" height="11" rx="2"/><path d="M2 19h20M9 19h6"/></svg>
      <span>Laptops</span>
    </a>
    <a class="nav-item" href="{{ route('home') }}#shop" aria-label="Shop">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 8h12l1 12H5L6 8Z"/><path d="M9 8V6a3 3 0 0 1 6 0v2"/></svg>
      <span>Shop</span>
    </a>
    <a class="nav-item" href="{{ route('home') }}#services" aria-label="Services">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14.5 6.5a4 4 0 0 0-5 5L4 17l3 3 5.5-5.5a4 4 0 0 0 5-5L15 12l-3-3 2.5-2.5Z"/></svg>
      <span>Services</span>
    </a>
  </nav>
  <form class="header-search" id="headerSearchForm" role="search" action="{{ route('home') }}" method="get" autocomplete="off">
    <label class="sr-only" for="headerQ">Search products</label>
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
    <input id="headerQ" name="search" type="search" placeholder="Search products, brands, categories" aria-label="Search products" aria-autocomplete="list" aria-controls="headerSuggest" aria-expanded="false">
    <div class="search-suggest" id="headerSuggest" role="listbox" aria-label="Search suggestions" hidden></div>
  </form>
  <div class="bar-r">
    <button class="icon-link mobile-search-btn" id="mobileSearchBtn" type="button" aria-label="Search">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
    </button>
    @auth
      @if(auth()->user()->hasRole('admin') || auth()->user()->hasRole('staff'))
      <a class="icon-link desktop-only" href="{{ route('admin.dashboard') }}" aria-label="Dashboard">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="8" height="8" rx="1.5"/><rect x="13" y="3" width="8" height="5" rx="1.5"/><rect x="13" y="10" width="8" height="11" rx="1.5"/><rect x="3" y="13" width="8" height="8" rx="1.5"/></svg>
        <span class="icon-label">Admin</span>
      </a>
      @else
      <a class="icon-link desktop-only" href="{{ route('account.index') }}" aria-label="Account">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21c1.5-4 5-6 8-6s6.5 2 8 6"/></svg>
        <span class="icon-label">Account</span>
      </a>
      @endif
    @else
      <a class="icon-link desktop-only" href="{{ route('login') }}" aria-label="Sign in">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21c1.5-4 5-6 8-6s6.5 2 8 6"/></svg>
        <span class="icon-label">Sign in</span>
      </a>
    @endauth
    <a class="icon-link desktop-only wish-link" href="{{ auth()->check() ? route('account.index') : route('login') }}" aria-label="Saved items">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20s-7-4.4-7-10a4 4 0 0 1 7-2.6A4 4 0 0 1 19 10c0 5.6-7 10-7 10Z"/></svg>
      <span class="icon-label">Saved</span>
      <span class="wish-n" id="wishN" hidden>0</span>
    </a>
    <button class="icon-link bag-link" id="openBag" type="button" aria-label="Open bag">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 8h12l1 12H5L6 8Z"/><path d="M9 8V6a3 3 0 0 1 6 0v2"/></svg>
      <span class="icon-label bag-label">Bag</span>
      <span class="bagn" id="bagN">0</span>
    </button>
    <button class="menu-btn" id="menuBtn" type="button" aria-expanded="false" aria-controls="mobileMenu" aria-label="Open menu">
      <span></span><span></span><span></span>
    </button>
  </div>
</div></header>

<div class="search-sheet" id="searchSheet" hidden>
  <div class="search-sheet-in">
    <form class="search-sheet-form" id="sheetSearchForm" role="search" action="{{ route('home') }}" method="get" autocomplete="off">
      <label class="sr-only" for="sheetQ">Search products</label>
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
      <input id="sheetQ" name="search" type="search" placeholder="Search products, brands, categories" aria-label="Search products" aria-autocomplete="list" aria-controls="sheetSuggest" aria-expanded="false">
      <button type="button" id="closeSearchSheet" aria-label="Close search">×</button>
    </form>
    <div class="search-suggest" id="sheetSuggest" role="listbox" aria-label="Search suggestions" hidden></div>
  </div>
</div>

<div class="mobile-menu-backdrop" id="mobileMenuBackdrop" hidden></div>
<aside class="mobile-menu" id="mobileMenu" aria-hidden="true" aria-label="Mobile navigation">
  <div class="mobile-menu-head">
    <strong>Easy Tech</strong>
    <button id="closeMobileMenu" type="button" aria-label="Close menu">×</button>
  </div>
  <form class="mobile-search" action="{{ route('home') }}" method="get">
    <label class="sr-only" for="mobileSearch">Search</label>
    <input id="mobileSearch" name="search" type="search" placeholder="Search Easy Tech">
    <button type="submit" aria-label="Submit search">Search</button>
  </form>
  <nav aria-label="Mobile">
    <a href="{{ route('home') }}#top">Home</a>
    <a href="{{ route('home') }}#shop" data-jump-cat="Laptops">Laptops</a>
    <a href="{{ route('home') }}#shop">Shop</a>
    <a href="{{ route('home') }}#services">Services</a>
  </nav>
  <div class="mobile-account">
    <button type="button" data-open-bag>Bag <span class="bagn" id="mobileBagN">0</span></button>
    @guest
      <a href="{{ route('login') }}">Sign in</a>
      <a href="{{ route('orders.track') }}">Track order</a>
    @else
      @if(auth()->user()->hasRole('admin') || auth()->user()->hasRole('staff'))
        <a href="{{ route('admin.dashboard') }}">Dashboard</a>
      @else
        <a href="{{ route('account.index') }}">My account</a>
        <a href="{{ route('orders.index') }}">My orders</a>
        <a href="{{ route('account.index') }}#wishlist">Saved wishlist</a>
        <form method="POST" action="{{ route('logout') }}">@csrf<button type="submit">Sign out</button></form>
      @endif
    @endguest
  </div>
</aside>
