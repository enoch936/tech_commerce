<section class="stage-track" id="stageTrack" aria-label="Easy Tech introduction">
  <div class="stage" id="stage">
    <div class="aurora"></div>
    <canvas id="gl" aria-hidden="true"></canvas>

    <div class="copy" id="copy1"><div>
      <div class="chips">@foreach($hero['chips'] as $chip)<span>{{ $chip }}</span>@endforeach</div>
      <h1>{!! \App\Support\HtmlSanitizer::cleanInline($hero['title']) !!}</h1>
      <p>{{ $hero['copy'] }}</p>
    </div></div>

    <div class="copy" id="copy2" style="opacity:0"><div>
      <h2>{!! \App\Support\HtmlSanitizer::cleanInline($hero['secondTitle']) !!}</h2><p>{{ $hero['secondCopy'] }}</p>
    </div></div>
    <div class="copy" id="copy3" style="opacity:0"><div>
      <h2>{!! \App\Support\HtmlSanitizer::cleanInline($hero['thirdTitle']) !!}</h2><p>{{ $hero['thirdCopy'] }}</p>
    </div></div>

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
