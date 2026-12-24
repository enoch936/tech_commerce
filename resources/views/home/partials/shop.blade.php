<section class="shop" id="shop">
  <div class="wrap">
    <div class="shop-head rv">
      <div><h2>{{ $shop['title'] }}</h2><p>{{ $shop['copy'] }}</p></div>
      <search>
        <label class="search"><span class="sr">Search products</span><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg><input id="q" type="search" placeholder="{{ $shop['placeholder'] }}" autocomplete="off" spellcheck="false"></label>
      </search>
    </div>
    <div class="tools">
      <span id="count" role="status" aria-live="polite">{{ count($products) }} {{ count($products) === 1 ? 'product' : 'products' }}</span>
      <span class="grow"></span>
      <button class="filter-toggle" id="toggleFilters" type="button" aria-label="Show filters" title="Show filters" aria-expanded="false" aria-controls="filtersPanel">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M4 7h16M7 12h10m-7 5h4"/><circle cx="8" cy="7" r="1.5" fill="currentColor"/><circle cx="15" cy="12" r="1.5" fill="currentColor"/></svg>
        <span id="filterCount" class="filter-count" hidden>0</span>
      </button>
      <label class="sort-control"><span>Sort by</span><select id="sort" aria-label="Sort products"><option value="featured">Featured</option><option value="popular">Popular</option><option value="newest">Newest</option><option value="name">Name: A to Z</option><option value="price_asc">Price: low to high</option><option value="price_desc">Price: high to low</option><option value="rating">Top rated</option></select></label>
    </div>
    <div class="catalog-layout filters-hidden" id="catalogLayout">
      <aside class="filter-panel" id="filtersPanel" aria-label="Product filters" aria-hidden="true">
        <div class="filter-panel-head">
          <div class="filter-heading">
            <h3>Filters</h3>
            <span id="drawerFilterCount" class="filter-count" hidden>0</span>
          </div>
          <button class="filter-close" id="closeFilters" type="button" aria-label="Close filters">×</button>
          <button class="filter-clear" id="clearFilters" type="button" hidden>Clear all</button>
        </div>
        <details class="filter-group category-filter">
          <summary aria-expanded="false">Category</summary>
          <div class="cats" id="cats" role="tablist" aria-label="Product categories">
            @foreach($categories as $c)
            @php
              $catCount = $c === 'All' ? count($products) : count(array_filter($products, fn ($item) => ($item['cat'] ?? '') === $c));
            @endphp
            <button class="cat {{ $c === 'All' ? 'on' : '' }}" type="button" role="tab" aria-selected="{{ $c === 'All' ? 'true' : 'false' }}" data-c="{{ $c }}">{{ $c }}<small>{{ $catCount }}</small></button>
            @endforeach
          </div>
        </details>
        <details class="filter-group">
          <summary aria-expanded="false">Brand</summary>
          <label class="filter-search">
            <span class="sr">Search brands</span>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
            <input id="brandSearch" type="search" placeholder="Search brands" autocomplete="off">
          </label>
          <select id="fBrand" aria-label="Filter by brand"><option value="">All brands</option></select>
        </details>
        <details class="filter-group">
          <summary>Price range <span>({{ $currency ?? 'ETB' }})</span></summary>
          <div class="pr">
            <label><span class="sr">Minimum price</span><input id="pMin" type="number" min="0" inputmode="decimal" placeholder="Min"></label>
            <span aria-hidden="true">–</span>
            <label><span class="sr">Maximum price</span><input id="pMax" type="number" min="0" inputmode="decimal" placeholder="Max"></label>
          </div>
        </details>
        <details class="filter-group">
          <summary>Customer rating</summary>
          <select id="minRating" aria-label="Minimum customer rating">
            <option value="">Any rating</option>
            <option value="4.5">4.5 stars & up</option>
            <option value="4">4 stars & up</option>
            <option value="3">3 stars & up</option>
          </select>
        </details>
        <details class="filter-group">
          <summary>Discount</summary>
          <select id="minDiscount" aria-label="Minimum discount percentage">
            <option value="">Any discount</option>
            <option value="10">10% or more</option>
            <option value="25">25% or more</option>
            <option value="50">50% or more</option>
          </select>
        </details>
        <details class="filter-group filter-checks">
          <summary>Availability & offers</summary>
          <label class="chk"><input type="checkbox" id="fStock"> In stock</label>
          <label class="chk"><input type="checkbox" id="fSale"> On sale</label>
        </details>
        <div class="filter-drawer-footer">
          <button class="filter-clear" type="button" data-clear-filter="all">Clear all</button>
          <button class="btn primary" id="showResults" type="button">Show results</button>
        </div>
      </aside>
      <button class="filter-drawer-overlay" id="filterOverlay" type="button" aria-label="Close filters"></button>
      <div class="product-results">
        <div class="active-filters" id="activeFilters" aria-label="Active filters" hidden></div>
        <div class="grid" id="grid">
      @forelse($products as $p)
      @php
        $imgUrl = $p['image_url'] ?? '/assets/img/product-placeholder.svg';
        $formattedPrice = ($currency ?? 'ETB').' '.rtrim(rtrim(number_format((float) $p['price'], 2, '.', ''), '0'), '.');
        $formattedOld = !empty($p['old']) ? ($currency ?? 'ETB').' '.rtrim(rtrim(number_format((float) $p['old'], 2, '.', ''), '0'), '.') : '';
        $cardHref = !empty($p['slug']) ? route('products.show', $p['slug']) : '#shop';
        $verifiedRating = (float) ($p['rating'] ?? 0);
        $verifiedCount = (int) ($p['reviews'] ?? 0);
      @endphp
      <article class="card" data-id="{{ $p['id'] }}" data-slug="{{ $p['slug'] ?? '' }}">
        <div class="ph"><a class="ph-link" href="{{ $cardHref }}" aria-label="{{ $p['name'] }}"><img src="{{ $imgUrl }}" alt="{{ $p['name'] }}" width="600" height="600" loading="lazy" decoding="async"></a>@if(!empty($p['badge']))<span class="badge">{{ $p['badge'] }}</span>@endif
          <button class="fav" type="button" aria-label="Save {{ $p['name'] }}" aria-pressed="false" data-fav="{{ $p['id'] }}">♡</button></div>
        <div class="info"><span class="cat-l">{{ $p['cat'] }}@if(empty($p['stock'])) · <span class="sold">Sold out</span>@endif</span>
          <h3><a href="{{ $cardHref }}">{{ $p['name'] }}</a></h3>
          @if($verifiedCount > 0 && $verifiedRating > 0)
          <div class="stars" aria-label="{{ number_format($verifiedRating, 1) }} out of 5 from verified buyers">★ {{ number_format($verifiedRating, 1) }} <span>({{ $verifiedCount }} verified)</span></div>
          @endif
          <div class="foot"><div class="price">{{ $formattedPrice }}@if($formattedOld)<s>{{ $formattedOld }}</s>@endif</div>
            <button class="add" type="button" @disabled(empty($p['stock'])) aria-label="Add {{ $p['name'] }} to bag" data-add>+</button></div></div>
      </article>
      @empty
      <div class="none">No products available right now.</div>
      @endforelse
        </div>
      </div>
    </div>
  </div>
</section>
