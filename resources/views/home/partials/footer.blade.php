<footer><div class="wrap">
  <div class="fgrid">
    <div><a class="brand" href="{{ route('home') }}#top" style="color:#fff"><i style="background:#fff;color:#000">E</i>Easy Tech</a><p style="margin-top:14px;max-width:260px">Laptops, gaming PCs and accessories in Addis Ababa.</p></div>
    <div><h4>Shop</h4><a href="{{ route('home') }}#shop">All products</a><a href="{{ route('home') }}#fleet">Laptops</a><a href="{{ route('home') }}#shop" data-jump-cat="Gaming">Gaming</a></div>
    <div><h4>Help</h4><a href="{{ route('home') }}#services">Services</a><a href="{{ route('orders.track') }}">Track order</a><a href="{{ route('login') }}">Customer account</a></div>
    <div><h4>Visit</h4>
      @if(!empty($storeSettings['address']))<p>{{ $storeSettings['address'] }}</p>@endif
      @if(!empty($storeSettings['phone']))<p><a href="tel:{{ preg_replace('/[^0-9+]/', '', $storeSettings['phone']) }}">{{ $storeSettings['phone'] }}</a></p>@endif
      @if(!empty($storeSettings['email']))<p><a href="mailto:{{ $storeSettings['email'] }}">{{ $storeSettings['email'] }}</a></p>@endif
      @foreach([
        'Warranty' => 'warranty',
        'Shipping & returns' => 'shipping-returns',
        'Privacy' => 'privacy',
        'Terms' => 'terms',
      ] as $label => $slug)
        @if(Route::has('pages.show'))
          <a href="{{ route('pages.show', ['slug' => $slug]) }}">{{ $label }}</a>
        @endif
      @endforeach
    </div>
  </div>
  <div class="fbot"><span>© 2026 Easy Tech.</span><span>@if(!empty($sandboxUi))Sandbox checkout enabled for testing.@else Secure checkout · Telebirr, CBE Birr &amp; hosted card.@endif</span></div>
</div></footer>
