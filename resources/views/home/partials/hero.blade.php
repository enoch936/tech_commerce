<section class="stage-track" id="stageTrack" aria-label="Easy Tech introduction">
  <div class="stage" id="stage">
    <div class="aurora"></div>
    <canvas id="gl" aria-hidden="true"></canvas>
    <div class="hero-side-image" id="heroSideImage">
      <img src="/assets/css/photo_2026-12-22_23-41-47.jpg" alt="Easy Tech neon sign" loading="eager" decoding="async">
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
            @foreach($hero['slides'] as $index => $slide)
            <div class="slide {{ $index === 0 ? 'on' : '' }}"><img src="/assets/css/photo_2026-12-22_23-41-47.jpg" alt="{{ $slide['title'] }}" width="1400" height="875"><div class="ui"><b>{{ $slide['title'] }}</b><small>{{ $slide['subtitle'] }}</small></div></div>
            @endforeach
          </div></div>
          <div class="lid-back"></div>
        </div>
      </div>
      @foreach($hero['tags'] as $tag)
      <div class="tag {{ $tag['class'] }}" id="{{ $tag['id'] }}">{{ $tag['text'] }}<small>{{ $tag['small'] }}</small></div>
      @endforeach
    </div>
    <div class="scroll-hint" id="hint"><span>Scroll</span><i></i></div>
  </div>
</section>
