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
    <a class="pill ghost" href="{{ route('locale.switch', app()->getLocale() === 'am' ? 'en' : 'am') }}" aria-label="Switch language">{{ app()->getLocale() === 'am' ? 'EN' : 'አማ' }}</a>
    <button class="pill solid" id="openBag" type="button" aria-label="Open bag">Bag <span class="bagn" id="bagN">0</span></button>
  </div>
</div></header>
