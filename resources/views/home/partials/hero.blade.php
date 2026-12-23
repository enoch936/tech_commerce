<section class="stage-track" id="stageTrack" aria-label="Easy Tech introduction">
  <div class="stage" id="stage">
    <div class="aurora"></div>
    <canvas id="gl" aria-hidden="true"></canvas>
    <div class="hero-side-image" id="heroSideImage">
      <img src="/assets/css/photo_2026-12-22_23-41-47.jpg" alt="Easy Tech neon sign" loading="eager" decoding="async">
    </div>

    @php($wordmarkPalette = is_array($hero['wordmark_palette'] ?? null) ? $hero['wordmark_palette'] : ['#2f6bff','#8b5cf6','#ec4899','#f59e0b','#14b8a6'])
    @php($wordmarkGradient = implode(', ', array_merge($wordmarkPalette, [$wordmarkPalette[0]])))
    <h1 class="easytech-wordmark" id="easytechWordmark" aria-label="{{ $hero['wordmark_text'] ?? 'EASY TECH' }}" style="--wordmark-gradient:linear-gradient(120deg,{{ $wordmarkGradient }})">
      @foreach(preg_split('//u', str_replace(' ', "\u{00A0}", $hero['wordmark_text'] ?? 'EASY TECH'), -1, PREG_SPLIT_NO_EMPTY) as $index => $letter)
        <span aria-hidden="true" style="--letter-index:{{ $index }}">{{ $letter === "\u{00A0}" ? ' ' : $letter }}</span>
      @endforeach
    </h1>
    {{-- Secondary text fades in around the laptop turn. --}}
    <p class="hero-turn-tag" id="heroTurnTag">{{ $hero['secondCopy'] ?? 'Built to work. Designed to move.' }}</p>

    <div class="rig" id="rig">
      <div class="laptop" id="laptop">
        <div class="shadow" id="shadow"></div>
        <div class="deck" id="deck"><div class="deck-top"><div class="keys"></div><div class="pad"></div></div></div>
        <div class="lid" id="lid">
          <div class="lid-face"><div class="screen"><div class="notch"></div>
            @foreach($hero['slides'] as $index => $slide)
            <div class="slide {{ $index === 0 ? 'on' : '' }}"><img src="https://images.unsplash.com/{{ $slide['img'] }}?auto=format&fit=crop&w=1400&q=80" alt=""><div class="ui"><b>{{ $slide['title'] }}</b><small>{{ $slide['subtitle'] }}</small></div></div>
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
