<section class="stage-track" id="stageTrack" aria-label="Easy Tech introduction">
  <div class="stage" id="stage">
    <div class="aurora"></div>
    <canvas id="gl" aria-hidden="true"></canvas>
    <div class="hero-side-image" id="heroSideImage">
      <img src="/assets/img/easytech-hero.webp" alt="Easy Tech store" width="640" height="640" loading="eager" decoding="async" fetchpriority="high">
    </div>

    <div class="hero-heading">
      <span class="hero-wordmark">Easy Tech</span>
      <h1 id="easytechWordmark">Laptops, PCs and gaming gear in Addis Ababa</h1>
      <a class="hero-shop-btn" href="#shop">Shop</a>
    </div>
    {{-- Secondary text fades in around the laptop turn. --}}
    <p class="hero-turn-tag" id="heroTurnTag">{{ $hero['secondCopy'] ?? 'Built to work. Designed to move.' }}</p>

    <div class="rig" id="rig">
      <div class="laptop" id="laptop">
        <div class="shadow" id="shadow"></div>
        <div class="deck" id="deck"><div class="deck-top"><div class="keys"></div><div class="pad"></div></div></div>
        <div class="lid" id="lid">
          <div class="lid-face"><div class="screen"><div class="notch"></div>
            @foreach(($hero['slides'] ?? []) as $index => $slide)
            <div class="slide {{ $index === 0 ? 'on' : '' }}"><img src="{{ $slide['img'] ?? '/assets/img/easytech-hero.webp' }}" alt="{{ $slide['title'] ?? 'Easy Tech' }}" width="640" height="640" loading="lazy" decoding="async"><div class="ui"><b>{{ $slide['title'] ?? '' }}</b><small>{{ $slide['subtitle'] ?? '' }}</small></div></div>
            @endforeach
          </div></div>
          <div class="lid-back"></div>
        </div>
      </div>
      @foreach(($hero['tags'] ?? []) as $tag)
      <div class="tag {{ $tag['class'] }}" id="{{ $tag['id'] }}">{{ $tag['text'] }}<small>{{ $tag['small'] }}</small></div>
      @endforeach
    </div>
    <div class="scroll-hint" id="hint"><span>Scroll</span><i></i></div>
  </div>
</section>
