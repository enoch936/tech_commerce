<section class="story" id="why">
  <div class="wrap">
    <h2 class="rv">{!! $story['title'] !!}</h2>
    <div class="bento">
      @foreach($story['cells'] as $cell)
      <div class="cell {{ $cell['class'] }}">
        @if(str_contains($cell['class'], 'c1'))<div class="grid-bg"></div><div class="pc-art"></div>@endif
        @if(str_contains($cell['class'], 'c5'))<div class="ring"></div>@endif
        @if($cell['big'] !== '')<span class="big" @if(in_array($cell['big'], ['48h', '12m'])) style="color:#eaeaee" @endif>{!! $cell['big'] !!}</span>@endif
        <h3>{!! $cell['title'] !!}</h3><p>{{ $cell['copy'] }}</p>
      </div>
      @endforeach
    </div>
  </div>
</section>
