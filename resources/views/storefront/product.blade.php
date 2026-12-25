@extends('layouts.storefront-product')

@section('content')
@php
$fmt = function (float $amount) use ($currency): string {
    return $currency.' '.rtrim(rtrim(number_format($amount, 2, '.', ''), '0'), '.');
};
$hasDiscount = $compare !== null && $compare > $price;
$discountPercent = $hasDiscount ? (int) round((($compare - $price) / $compare) * 100) : 0;
$firstImage = $images[0] ?? ['url' => '/assets/img/product-placeholder.svg', 'alt' => $product['name'], 'colour' => ''];
$maxQty = min(99, max(1, (int) $product['stock']));
$categoryName = $product['category']['name'] ?? '';
$categoryHref = route('home').($categoryName !== '' ? '?category='.rawurlencode($categoryName).'#shop' : '#shop');
@endphp

<nav class="pp-breadcrumb" aria-label="Breadcrumb">
  <a href="{{ route('home') }}">Home</a>
  <span aria-hidden="true">/</span>
  <a href="{{ $categoryHref }}">{{ $categoryName !== '' ? $categoryName : 'Shop' }}</a>
  <span aria-hidden="true">/</span>
  <span aria-current="page">{{ $product['name'] }}</span>
</nav>

<div class="pp-card" id="pd" data-id="{{ $product['id'] }}" data-slug="{{ $product['slug'] }}">
  <div class="pp-gallery" id="pdGallery" tabindex="0" aria-label="Product images">
    <div class="pp-main" id="pdStage">
      <img id="pdImg" src="{{ \App\Support\Media::url($firstImage['url'], 960) }}" srcset="{{ \App\Support\Media::srcset($firstImage['url'], [480,720,960,1200]) }}" sizes="(max-width: 900px) 100vw, 50vw" alt="{{ $firstImage['alt'] }}" width="900" height="675" loading="eager" decoding="async" fetchpriority="high">
      @if(!empty($product['badge']))
      <span class="pp-badge">{{ $product['badge'] }}</span>
      @endif
      @if(count($images) > 1)
      <button class="pd-nav pd-nav-prev" type="button" aria-label="Previous image">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
      </button>
      <button class="pd-nav pd-nav-next" type="button" aria-label="Next image">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 6 6 6-6 6"/></svg>
      </button>
      @endif
    </div>
    <div class="pp-thumbs" id="pdThumbs" role="group" aria-label="Image thumbnails" @if(count($images) < 2) hidden @endif>
      @foreach($images as $index => $image)
      <button class="pp-thumb {{ $index === 0 ? 'on' : '' }}" type="button" data-index="{{ $index }}" aria-label="Show image {{ $index + 1 }}{{ $image['colour'] !== '' ? ' — '.$image['colour'] : '' }}" aria-current="{{ $index === 0 ? 'true' : 'false' }}">
        <img src="{{ \App\Support\Media::url($image['url'], 160) }}" alt="" width="96" height="96" loading="lazy" decoding="async">
      </button>
      @endforeach
    </div>
  </div>

  <div class="pp-info">
    <span class="pp-cat">{{ $categoryName !== '' ? $categoryName : 'Easy Tech' }}@if(!empty($product['brand']['name'])) · {{ $product['brand']['name'] }}@endif</span>
    <h1>{{ $product['name'] }}</h1>

    @if($reviewCount > 0 && $rating > 0)
    <div class="pp-rating" id="pdRating">
      <b aria-hidden="true">★ {{ number_format($rating, 1) }}</b>
      <span id="pdRatingMeta">{{ number_format($rating, 1) }} out of 5 · {{ $reviewCount }} verified {{ $reviewCount === 1 ? 'review' : 'reviews' }}</span>
    </div>
    @endif

    <div class="pp-price-row">
      <span class="pp-price" id="pdPrice">{{ $fmt($price) }}</span>
      <s class="pp-old" id="pdOld" @if(!$hasDiscount) hidden @endif>{{ $hasDiscount ? $fmt($compare) : '' }}</s>
      <span class="disc" id="pdOff" @if(!$hasDiscount) hidden @endif>{{ $hasDiscount ? '-'.$discountPercent.'%' : '' }}</span>
    </div>

    <div class="pp-stock {{ $inStock ? 'in' : 'out' }}" id="pdStock"><i></i><span id="pdStockText">{{ $inStock ? 'In stock' : 'Out of stock' }}</span></div>

    @if(!empty($product['short_description']) || !empty($product['description']))
    <p class="pp-desc">{{ $product['short_description'] ?: $product['description'] }}</p>
    @endif

    @if(count($colours) > 0)
    <div>
      <div class="pp-opt-label">Colour <span id="pdColourName">{{ $activeColour['name'] ?? '' }}</span></div>
      <div class="pp-row" id="pdColors" role="group" aria-label="Choose colour">
        @foreach($colours as $index => $colour)
        <button class="dot {{ $index === 0 ? 'on' : '' }}" type="button"
          style="background:{{ $colour['hex'] }}"
          data-colour="{{ $colour['name'] }}"
          data-variant="{{ $colour['variantId'] ?? '' }}"
          data-price="{{ $colour['price'] }}"
          data-compare="{{ $colour['compare'] ?? '' }}"
          data-stock="{{ $colour['in_stock'] ? '1' : '0' }}"
          aria-label="{{ $colour['name'] }}"
          aria-pressed="{{ $index === 0 ? 'true' : 'false' }}"
          title="{{ $colour['name'] }}"></button>
        @endforeach
      </div>
    </div>
    @endif

    <div class="pp-row">
      <div class="pp-qty">
        <button id="pdMinus" type="button" aria-label="Decrease quantity">−</button>
        <input id="pdQty" type="number" value="1" min="1" max="{{ $maxQty }}" inputmode="numeric" aria-label="Quantity">
        <button id="pdPlus" type="button" aria-label="Increase quantity">+</button>
      </div>
      <button class="btn primary pp-add" id="pdAdd" type="button" @disabled(!$inStock)>Add to bag</button>
      <button class="pp-wish" id="pdWish" type="button" data-fav="{{ $product['id'] }}" aria-label="Save {{ $product['name'] }} to wishlist" aria-pressed="false">♡</button>
    </div>
    <button class="btn dark wide" id="pdBuy" type="button" @disabled(!$inStock)>Buy now</button>
    <p class="pp-msg" id="pdMsg" role="status" aria-live="polite"></p>

    <div class="pp-links">
      <a href="{{ route('pages.show', ['slug' => 'warranty']) }}">Warranty</a>
      <a href="{{ route('pages.show', ['slug' => 'shipping-returns']) }}">Shipping &amp; returns</a>
      <a href="{{ route('pages.show', ['slug' => 'privacy']) }}">Privacy</a>
      <a href="{{ route('pages.show', ['slug' => 'terms']) }}">Terms</a>
      <a href="{{ route('contact.show') }}">Need help?</a>
    </div>
  </div>
</div>

<div class="pp-sections">
  @if(count($specs) > 0)
  <section class="pp-section" id="specs">
    <h2>Specifications</h2>
    <dl class="pp-attrs">
      @foreach($specs as $spec)
      <div class="pp-attr"><dt>{{ $spec['name'] }}</dt><dd>{{ $spec['value'] }}</dd></div>
      @endforeach
    </dl>
  </section>
  @endif

  <section class="pp-section" id="delivery">
    <h2>Delivery &amp; warranty</h2>
    @if($deliveryZones->isNotEmpty())
    <table class="pp-zones">
      <thead>
        <tr><th scope="col">City</th><th scope="col">Delivery fee</th><th scope="col">Estimated time</th></tr>
      </thead>
      <tbody>
        @foreach($deliveryZones as $zone)
        <tr>
          <td>{{ $zone->city }}</td>
          <td>
            @if((float) $zone->fee > 0)
              {{ $fmt((float) $zone->fee) }}
            @else
              Free
            @endif
            @if((float) $zone->free_shipping_threshold > 0)
              <small>· free over {{ $fmt((float) $zone->free_shipping_threshold) }}</small>
            @endif
          </td>
          <td>{{ $zone->estimated_days ?: '—' }}</td>
        </tr>
        @endforeach
      </tbody>
    </table>
    @else
    <p class="pp-desc">Delivery cost is matched to your city and shown before payment at checkout.</p>
    @endif
    <p class="pp-desc" style="margin-top:12px">Warranty and return terms are set out in our <a href="{{ route('pages.show', ['slug' => 'warranty']) }}">warranty</a> and <a href="{{ route('pages.show', ['slug' => 'shipping-returns']) }}">shipping &amp; returns</a> pages. Contact the store team if you need details for this product before ordering.</p>
  </section>

  <section class="pp-section" id="reviews">
    <h2>Customer reviews @if($reviewCount > 0)<span>({{ $reviewCount }})</span>@endif</h2>
    @forelse($reviews as $review)
    <article class="pp-review">
      <div class="pd-review-top">
        <span class="pp-stars" aria-label="{{ $review['rating'] }} out of 5">{{ str_repeat('★', $review['rating']) }}{{ str_repeat('☆', max(0, 5 - $review['rating'])) }}</span>
        <span class="pd-verified">Verified purchase</span>
      </div>
      <b>{{ $review['title'] !== '' ? $review['title'] : 'Verified purchase' }}</b>
      <small>{{ $review['author'] }}{{ $review['date'] !== '' ? ' · '.$review['date'] : '' }}</small>
      @if($review['body'] !== '')<p>{{ $review['body'] }}</p>@endif
    </article>
    @empty
    <p class="pp-desc">No verified reviews yet. Only customers who bought this product can leave a review.</p>
    @endforelse

    @auth
    <form class="pp-review-form" method="POST" action="{{ route('products.reviews.store', $product['id']) }}">
      @csrf
      <h3>Write a review</h3>
      <p class="pp-desc">You can review this product after a paid order of this item.</p>
      @if($errors->any())
      <div class="et-alert err" role="alert">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>
      @endif
      <div class="et-fld">
        <label for="review_rating">Rating</label>
        <select id="review_rating" name="rating" required>
          <option value="5">5 — Excellent</option>
          <option value="4">4 — Good</option>
          <option value="3">3 — Average</option>
          <option value="2">2 — Poor</option>
          <option value="1">1 — Bad</option>
        </select>
      </div>
      <div class="et-fld">
        <label for="review_title">Title (optional)</label>
        <input id="review_title" name="title" type="text" maxlength="150" value="{{ old('title') }}">
      </div>
      <div class="et-fld">
        <label for="review_body">Review</label>
        <textarea id="review_body" name="body" rows="4" required maxlength="2000">{{ old('body') }}</textarea>
      </div>
      <button class="btn primary" type="submit">Submit review</button>
    </form>
    @else
    <p class="pp-desc"><a href="{{ route('login') }}">Sign in</a> to write a review after buying this product.</p>
    @endauth
  </section>
</div>

@if(count($related) > 0)
<section class="pp-section" style="margin-top:22px" aria-label="Related products">
  <h2>Related products</h2>
  <div class="grid" id="pdRelated">
    @foreach($related as $item)
    @php
      $relImg = $item['primary_image_url'] ?? '/assets/img/product-placeholder.svg';
      $relCompare = $item['compare_at_price'] ?? null;
      $relOff = $relCompare !== null && $relCompare > $item['price'] ? (int) round((($relCompare - $item['price']) / $relCompare) * 100) : 0;
      $relHref = !empty($item['slug']) ? route('products.show', $item['slug']) : '#';
      $relRating = (float) ($item['rating'] ?? 0);
      $relCount = (int) ($item['reviews_count'] ?? 0);
    @endphp
    <article class="card" data-id="{{ $item['id'] }}" data-slug="{{ $item['slug'] ?? '' }}">
      <div class="ph"><a class="ph-link" href="{{ $relHref }}" aria-label="{{ $item['name'] }}"><img src="{{ \App\Support\Media::url($relImg, 480) }}" srcset="{{ \App\Support\Media::srcset($relImg, [240,360,480]) }}" sizes="(max-width: 700px) 50vw, 25vw" alt="{{ $item['name'] }}" width="600" height="600" loading="lazy" decoding="async"></a>@if($relOff > 0)<span class="badge">-{{ $relOff }}%</span>@endif
        <button class="fav" type="button" aria-label="Save {{ $item['name'] }}" aria-pressed="false" data-fav="{{ $item['id'] }}">♡</button></div>
      <div class="info"><span class="cat-l">{{ $item['category']['name'] ?? 'Easy Tech' }}</span>
        <h3><a href="{{ $relHref }}">{{ $item['name'] }}</a></h3>
        @if($relCount > 0 && $relRating > 0)
        <div class="stars" aria-label="{{ number_format($relRating, 1) }} out of 5 from verified buyers">★ {{ number_format($relRating, 1) }} <span>({{ $relCount }} verified)</span></div>
        @endif
        <div class="foot"><div class="price">{{ $fmt((float) $item['price']) }}@if($relCompare !== null && $relCompare > $item['price'])<s>{{ $fmt((float) $relCompare) }}</s>@endif</div>
          <button class="add" type="button" @disabled(empty($item['is_in_stock'])) aria-label="Add {{ $item['name'] }} to bag" data-add>+</button></div></div>
    </article>
    @endforeach
  </div>
</section>
@endif

<script type="application/json" id="pdData">{!! json_encode($pdData, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
@endsection

