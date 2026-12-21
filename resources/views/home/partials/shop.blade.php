<section class="shop" id="shop">
  <div class="wrap">
    <div class="shop-head rv">
      <div><h2>{{ $shop['title'] }}</h2><p>{{ $shop['copy'] }}</p></div>
      <label class="search"><span class="sr">Search products</span><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg><input id="q" type="search" placeholder="{{ $shop['placeholder'] }}"></label>
    </div>
    <div class="cats" id="cats" role="tablist"></div>
    <div class="tools">
      <span id="count"></span><span class="grow"></span>
      <label class="chk"><input type="checkbox" id="fStock"> In stock</label>
      <label class="chk"><input type="checkbox" id="fRate"> 4.5 stars and up</label>
      <span class="pr"><input id="pMin" type="number" min="0" placeholder="Min ETB"><input id="pMax" type="number" min="0" placeholder="Max ETB"></span>
      <select id="sort" aria-label="Sort"><option value="f">Featured</option><option value="l">Price: low to high</option><option value="h">Price: high to low</option><option value="r">Top rated</option></select>
    </div>
    <div class="grid" id="grid"></div>
  </div>
</section>
