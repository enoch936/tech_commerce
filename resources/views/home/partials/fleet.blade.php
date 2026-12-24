<section class="fleet" id="fleet" aria-label="Laptop collection">
  <div class="fleet-track" id="fleetTrack">
    <div class="fleet-pin" id="fleetPin">
      <div class="fleet-txt">
        <div class="k" id="fK"><i></i><span>{{ $fleet['kind'] }}</span></div>
        <h2 id="fH">{!! \App\Support\HtmlSanitizer::cleanInline($fleet['title']) !!}</h2>
        <p id="fP">{{ $fleet['copy'] }}</p>
        <div class="swatches" id="fSw" role="group" aria-label="Choose colour"></div>
        <div class="fleet-specs" id="fSpecs" aria-label="Product specifications"></div>
        <div class="fleet-price" id="fPr"></div>
        <div class="fleet-actions">
          <button class="btn white" id="fBuy">Add to bag</button>
          <a class="fleet-link" id="fLink" href="#" hidden>View product</a>
        </div>
        <div class="dots" id="fDots"></div>
      </div>
      <div class="fleet-view" id="fView"></div>
    </div>
  </div>
</section>
