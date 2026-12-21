<header class="bar" id="bar"><div class="wrap">
  <a class="brand" href="#top" aria-label="Easy Tech home"><i>E</i>Easy Tech</a>
  <nav class="links" aria-label="Main"><a href="#top">Home</a><a href="#fleet">Laptops</a><a href="#why">Why us</a><a href="#shop">Shop</a><a href="#services">Services</a></nav>
  <div class="bar-r">
    @guest
    <a class="pill ghost" href="{{ route('login') }}">Sign in</a>
    @else
    @if(auth()->user() && method_exists(auth()->user(), 'hasRole') && (auth()->user()->hasRole('admin') || auth()->user()->hasRole('staff')))
    <a class="pill ghost" href="{{ route('admin.dashboard') }}">Dashboard</a>
    @else
    <form method="POST" action="{{ route('logout') }}" style="display:inline">@csrf<button class="pill ghost" type="submit">Sign out</button></form>
    @endif
    @endguest
    <button class="pill solid" id="openBag" aria-label="Open bag">Bag <span class="bagn" id="bagN">0</span></button>
  </div>
</div></header>
