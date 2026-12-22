<section class="shop" id="shop">
  <div class="wrap">
    <div class="shop-head rv">
      <div><h2>{{ $shop['title'] }}</h2><p>{{ $shop['copy'] }}</p></div>
      <search>
        <label class="search"><span class="sr">Search products</span><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg><input id="q" type="search" placeholder="{{ $shop['placeholder'] }}" autocomplete="off" spellcheck="false"></label>
      </search>
    </div>
    <div class="cats" id="cats" role="tablist" aria-label="Product categories">
      @foreach($categories as $c)
      @php
        $catCount = $c === 'All' ? count($products) : count(array_filter($products, fn ($item) => ($item['cat'] ?? '') === $c));
      @endphp
      <button class="cat {{ $c === 'All' ? 'on' : '' }}" type="button" role="tab" aria-selected="{{ $c === 'All' ? 'true' : 'false' }}" data-c="{{ $c }}">{{ $c }}<small>{{ $catCount }}</small></button>
      @endforeach
    </div>
    <div class="tools">
      <span id="count" role="status" aria-live="polite">{{ count($products) }} {{ count($products) === 1 ? 'product' : 'products' }}</span><span class="grow"></span>
      <label class="chk"><input type="checkbox" id="fStock"> In stock</label>
      <label class="chk"><input type="checkbox" id="fRate"> 4.5 stars and up</label>
      <span class="pr"><input id="pMin" type="number" min="0" inputmode="numeric" aria-label="Minimum price" placeholder="Min {{ $currency ?? 'ETB' }}"><input id="pMax" type="number" min="0" inputmode="numeric" aria-label="Maximum price" placeholder="Max {{ $currency ?? 'ETB' }}"></span>
      <select id="sort" aria-label="Sort"><option value="featured">Featured</option><option value="popular">Popular</option><option value="newest">Newest</option><option value="name">Name: A to Z</option><option value="price_asc">Price: low to high</option><option value="price_desc">Price: high to low</option><option value="rating">Top rated</option></select>
    </div>
    <div class="grid" id="grid">
      @forelse($products as $p)
      @php
        $imgUrl = $p['image_url'] ?? ("https://images.unsplash.com/".($p['img'] ?? 'photo-1496181133206-80ce9b88a853')."?auto=format&fit=crop&w=900&q=80");
        $formattedPrice = ($currency ?? 'ETB').' '.rtrim(rtrim(number_format((float) $p['price'], 2, '.', ''), '0'), '.');
        $formattedOld = !empty($p['old']) ? ($currency ?? 'ETB').' '.rtrim(rtrim(number_format((float) $p['old'], 2, '.', ''), '0'), '.') : '';
      @endphp
      <article class="card" data-id="{{ $p['id'] }}" data-slug="{{ $p['slug'] ?? '' }}" tabindex="0" aria-label="{{ $p['name'] }}">
        <div class="ph"><img src="{{ $imgUrl }}" alt="{{ $p['name'] }}" loading="lazy">@if(!empty($p['badge']))<span class="badge">{{ $p['badge'] }}</span>@endif
          <button class="fav" type="button" aria-label="Save {{ $p['name'] }}" data-fav>♡</button></div>
        <div class="info"><span class="cat-l">{{ $p['cat'] }}@if(empty($p['stock'])) · <span class="sold">Sold out</span>@endif</span>
          <h3>{{ $p['name'] }}</h3>
          <div class="stars" aria-label="{{ $p['rating'] }} out of 5 stars">★★★★★<span>{{ $p['rating'] }} ({{ $p['reviews'] }})</span></div>
          <div class="foot"><div class="price">{{ $formattedPrice }}@if($formattedOld)<s>{{ $formattedOld }}</s>@endif</div>
            <button class="add" type="button" @disabled(empty($p['stock'])) aria-label="Add {{ $p['name'] }} to bag" data-add>+</button></div></div>
      </article>
      @empty
      <div class="none">No products available right now.</div>
      @endforelse
    </div>
  </div>
</section>
