@php
  $catIcons = [
    'Laptops' => '<rect x="4" y="5" width="16" height="11" rx="2"/><path d="M2 19h20M9 19h6"/>',
    'Gaming' => '<rect x="2" y="7" width="20" height="10" rx="5"/><path d="M7 10v4M5 12h4"/><circle cx="16" cy="11" r="1"/><circle cx="18.5" cy="13.5" r="1"/>',
    'Monitors' => '<rect x="3" y="4" width="18" height="12" rx="2"/><path d="M8 20h8M12 16v4"/>',
    'Audio' => '<path d="M4 14v-2a8 8 0 0 1 16 0v2"/><rect x="2" y="14" width="5" height="6" rx="2"/><rect x="17" y="14" width="5" height="6" rx="2"/>',
    'Streaming' => '<rect x="3" y="6" width="18" height="12" rx="2"/><path d="m10 9 5 3-5 3V9Z"/>',
    'Storage' => '<ellipse cx="12" cy="6" rx="8" ry="3"/><path d="M4 6v6c0 1.7 3.6 3 8 3s8-1.3 8-3V6"/><path d="M4 12v6c0 1.7 3.6 3 8 3s8-1.3 8-3v-6"/>',
    'Networking' => '<path d="M5 12.5a10 10 0 0 1 14 0M8.5 16a5 5 0 0 1 7 0"/><circle cx="12" cy="19" r="1"/>',
    'Accessories' => '<path d="M6 8h12l1 12H5L6 8Z"/><path d="M9 8V6a3 3 0 0 1 6 0v2"/>',
  ];
  $stripCats = array_values(array_filter($categories ?? [], fn ($c) => $c !== 'All'));
@endphp
@if(count($stripCats) > 0)
<section class="cat-strip" id="categories" aria-label="Shop by category">
  <div class="wrap">
    <div class="cat-strip-head">
      <div>
        <h2>Shop by category</h2>
        <p>Pick a category to filter the shop.</p>
      </div>
    </div>
    <div class="cat-strip-row" role="group" aria-label="Categories">
      @foreach($stripCats as $c)
      @php
        $icon = $catIcons[$c] ?? '<rect x="4" y="4" width="16" height="16" rx="4"/><path d="M9 12h6M12 9v6"/>';
        $n = count(array_filter($products ?? [], fn ($item) => ($item['cat'] ?? '') === $c));
      @endphp
      <button class="cat-tile" type="button" data-cat-tile="{{ $c }}" aria-pressed="{{ ($cat ?? 'All') === $c ? 'true' : 'false' }}">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $icon !!}</svg>
        <span>{{ $c }}</span>
        <small>{{ $n }} {{ $n === 1 ? 'item' : 'items' }}</small>
      </button>
      @endforeach
    </div>
  </div>
</section>
@endif
