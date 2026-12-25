@extends('layouts.reference')

@section('title', 'Easy Tech store')

@section('content')
<main id="top">
<section class="why w"><article class="from-l" style="--c:#0b7a3b"><h3>Pay your way</h3><p>Choose a payment method at checkout.</p></article><article class="from-b" style="--c:#ffc800;color:#111"><h3>Delivery in Addis</h3><p>1–3 days across Addis Ababa, or collect in store.</p></article><article class="from-r" style="--c:#c8102e"><h3>Help choosing</h3><p>Ask us before you buy.</p></article></section>
<section class="sm w" aria-label="Easy Tech supermarket"><div><div class="lap"><div class="lid"><span>Easy Tech</span></div><div class="base"></div></div></div><div class="lanes" id="lanes">
  @foreach($laneRows as $r => $row)
    <div class="lane {{ $r ? 'rev' : '' }}">
      @foreach($row as $p)
        <button data-action="detail" data-id="{{ $p['id'] }}"><i>{{ $p['emoji'] }}</i>{{ $p['name'] }}</button>
      @endforeach
      @foreach($row as $p)
        <button data-action="detail" data-id="{{ $p['id'] }}" aria-hidden="true"><i>{{ $p['emoji'] }}</i>{{ $p['name'] }}</button>
      @endforeach
    </div>
  @endforeach
</div></section>
<section class="hero" id="hero"><div class="slides" id="slides">
@foreach($slides as $i => $s)
  <div class="slide" style="background:{{ $s['bg'] }};color:{{ $s['fg'] }}"><div><h1>{{ $s['title'] }}</h1><p>{{ $s['copy'] }}</p><button data-action="shop-category" data-category="{{ $s['cat'] }}" style="color:#111">Shop now</button></div><img src="{{ \App\Support\Media::url($s['image'], 960) }}" srcset="{{ \App\Support\Media::srcset($s['image'], [480,720,960]) }}" sizes="(max-width: 700px) 70vw, 420px" alt="{{ $s['title'] }}" loading="{{ $i === 0 ? 'eager' : 'lazy' }}" decoding="async" fetchpriority="{{ $i === 0 ? 'high' : 'low' }}" width="700" height="525" style="width:min(420px,70vw);aspect-ratio:4/3;object-fit:cover;border-radius:20px"></div>
@endforeach
</div><button class="arr l" aria-label="Previous" data-action="hero-prev">‹</button><button class="arr r" aria-label="Next" data-action="hero-next">›</button></section><div class="rb"></div>
<div class="w">
<div class="ban" id="ban">
@foreach($banners as $b)
  <button style="--a:{{ $b['accent'] }};background:{{ $b['accent'] }}" data-action="shop-category" data-category="{{ $b['target'] }}"><b>{{ $b['label'] }}</b><img src="{{ \App\Support\Media::url($b['image'], 720) }}" srcset="{{ \App\Support\Media::srcset($b['image'], [320,480,720]) }}" sizes="(max-width: 700px) 50vw, 25vw" alt="{{ $b['label'] }}" loading="lazy" decoding="async" fetchpriority="low" width="700" height="525" style="width:100%;aspect-ratio:4/3;object-fit:cover;border-radius:14px"><span>Shop {{ strtolower($b['cat']) }}</span></button>
@endforeach
</div>
<h2 id="shop">Shop</h2>
<button id="toggleFilters" aria-expanded="true" data-action="toggle-filters">✕ Hide filters</button>
<div class="shopl" id="sl" style="margin-top:12px">
  <aside id="cats" aria-label="Categories"></aside>
  <div>
    <div id="filtersPanel">
      <div class="row" style="margin:12px 0;flex-wrap:nowrap"><input id="q" type="search" list="sg" placeholder="Search products"><datalist id="sg">@foreach($products as $p)<option value="{{ $p['name'] }}">@endforeach</datalist><select id="sort" style="width:auto"><option value="">Featured</option><option value="1">Price: low to high</option><option value="-1">Price: high to low</option><option value="n">Name: A to Z</option><option value="d">Biggest saving</option></select></div>
      <div class="row" style="margin-bottom:14px"><label class="m">Max price <input type="range" id="max" min="0" max="{{ $maxPrice }}" step="100" value="{{ $maxPrice }}"></label><span class="m" id="mv"></span><label class="m">Brand <select id="fBrand" style="width:auto"><option value="">All brands</option>@foreach($brands as $brand)<option value="{{ $brand['id'] }}">{{ $brand['name'] }}</option>@endforeach</select></label><label class="m" style="display:flex;align-items:center;gap:6px"><input type="checkbox" id="fSale" style="width:auto"> On sale</label><label class="m">Min discount <select id="minDiscount" style="width:auto"><option value="0">Any</option><option value="10">10%+</option><option value="20">20%+</option><option value="30">30%+</option></select></label></div>
      <div class="row m" id="activeFilters" style="margin-bottom:10px"></div>
    </div>
    <div class="cs"><button aria-label="Scroll left" data-action="strip-left">‹</button><div id="cr">
      @foreach($strip as $s)
        <button data-action="set-category" data-category="{{ $s['value'] }}" class="{{ $s['value']==='All' ? 'on' : '' }}" aria-pressed="{{ $s['value']==='All' ? 'true' : 'false' }}"><i>{{ $s['emoji'] }}</i>{{ $s['label'] }}</button>
      @endforeach
    </div><button aria-label="Scroll right" data-action="strip-right">›</button></div>
    <div class="row fx" id="fx" style="margin-bottom:14px"></div>
    <div class="grid" id="grid">
      @foreach($products as $p)
      <article class="card {{ ($p['stock'] <= 3 || $p['is_best_seller']) ? 'hot' : '' }}" data-product-id="{{ $p['id'] }}" data-category="{{ $p['category'] }}">
        <div class="pic" data-action="detail" data-id="{{ $p['id'] }}"><img src="{{ \App\Support\Media::url($p['image'], 480) }}" srcset="{{ \App\Support\Media::srcset($p['image'], [240,360,480,720]) }}" sizes="(max-width: 700px) 50vw, 25vw" alt="{{ $p['name'] }}" loading="lazy" decoding="async" fetchpriority="low" width="700" height="525"></div>
        <div class="info">
          <span class="m">{{ $p['category'] }}</span>
          @if($p['stock'] <= 3 && $p['stock'] > 0)<b>Only {{ $p['stock'] }} left</b>@endif
          @if($p['compare_at_price'] && $p['compare_at_price'] > $p['price'])<span class="tag">Save {{ number_format($p['compare_at_price'] - $p['price'], 0) }} ETB</span><s class="m">{{ number_format($p['compare_at_price'], 0) }} ETB</s>@elseif($p['is_best_seller'])<span class="tag">Best seller</span>@endif
          <b>{{ $p['name'] }}</b>
          <span class="m">{{ $p['specs'] }}</span>
          <b>{{ number_format($p['price'], 0) }} ETB</b>
          <span class="m">{{ $p['stock'] }} in stock</span>
          <progress max="20" value="{{ $p['stock'] }}" aria-label="Stock level"></progress>
          <div class="row"><button class="heart" aria-label="Save" data-action="like" data-id="{{ $p['id'] }}">♥</button><button data-action="detail" data-id="{{ $p['id'] }}">Details</button><button aria-label="Compare" data-action="compare" data-id="{{ $p['id'] }}">⇄</button><button class="pri" aria-label="Add to bag" data-action="add" data-id="{{ $p['id'] }}">+</button></div>
        </div>
      </article>
      @endforeach
    </div>
  </div>
</div>

<div id="recent"></div>
<h2 id="services">Services</h2>
<div class="grid" id="svc">
  @foreach($services as $s)
  <div class="card"><div class="pic" style="aspect-ratio:4/3"><img src="{{ $s['image'] }}" alt="{{ $s['name'] }}" loading="lazy" decoding="async" width="700" height="525"></div><div class="info"><b>{{ $s['name'] }}</b><span class="m">{{ $s['description'] }}</span><button data-action="book-service" data-id="{{ $s['id'] }}" data-name="{{ $s['name'] }}">Request this</button></div></div>
  @endforeach
</div>
</div>
<footer class="ft"><div class="rb"></div><div class="w cols"><div class="from-b"><h2>Easy Tech</h2><p>Your supermarket in Addis Ababa: food, drinks, Habesha wear, home, electronics and more.</p></div><div class="from-t"><h3>Departments</h3><a href="#shop" data-action="set-category" data-category="Laptops">Laptops</a><a href="#shop" data-action="set-category" data-category="Clothing">Clothing</a><a href="#shop" data-action="set-category" data-category="Beauty">Beauty</a></div><div class="from-b"><h3>Help</h3><a href="#services">Services</a><button data-action="track-order">Track my order</button></div><div class="from-t"><h3>Contact</h3><p>{{ $store['address'] ?? 'Bole, Addis Ababa, Ethiopia' }}</p><p class="m">{{ $store['phone'] ?? '' }} {{ $store['email'] ?? '' }}</p></div></div><div class="big">EASY TECH</div></footer>
</main>
<script type="application/json" id="storefront-bootstrap">@json($bootstrap)</script>
@endsection

@push('scripts')
<script src="/assets/js/reference-app.js" nonce="{{ $cspNonce ?? '' }}" defer></script>
@endpush




