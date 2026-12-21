<section class="svc" id="services">
  <div class="wrap">
    <h2 class="rv">{!! \App\Support\HtmlSanitizer::cleanInline($services['title']) !!}</h2>
    <div class="svc-grid">
      @foreach($services['items'] as $item)
      <div class="svc-card rv"><div class="ico">{{ $item['icon'] }}</div><b>{{ $item['title'] }}</b><p>{{ $item['copy'] }}</p></div>
      @endforeach
    </div>
  </div>
</section>
