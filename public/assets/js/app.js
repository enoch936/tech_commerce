/* ============ one rAF-throttled scroll loop ============ */
let tick = false;
function onScroll() {
  if (tick) return;
  tick = true;
  requestAnimationFrame(() => {
    heroFrame();
    fleetFrame();
    barTone();
    tick = false;
  });
}
addEventListener("scroll", onScroll, { passive: true });
addEventListener("resize", onScroll);

/* ============ reveal on scroll ============ */
const io = new IntersectionObserver(es => es.forEach(e => {
  if (e.isIntersecting) {
    e.target.classList.add("in");
    io.unobserve(e.target);
  }
}), { threshold: .14, rootMargin: "0px 0px -6% 0px" });
$$(".rv,.rvl,.rvr").forEach((el, i) => {
  el.style.transitionDelay = (el.classList.contains("cell") || el.classList.contains("svc-card")) ? (i % 3) * 90 + "ms" : "0ms";
  io.observe(el);
});

/* ============ start (hydrate from API, preserve SSR first paint) ============ */
async function bootStorefront() {
  onScroll();
  if (REDUCE) heroFrame();

  const [homeResult] = await Promise.allSettled([
    API.home(),
    refreshCart(),
  ]);

  if (homeResult.status === "fulfilled") {
    hydrateHomeData(homeResult.value);
    renderBrandFilter();
    syncFiltersFromUrl();
    buildFleet();
    renderCats();
    renderActiveFilters();
    const hasShopQuery = [...new URLSearchParams(location.search).keys()].some(key => [
      "q", "search", "category", "brand_id", "min_price", "max_price", "in_stock", "on_sale", "min_rating", "min_discount", "sort",
    ].includes(key));
    if (hasShopQuery) fetchProducts();
    else render();
    onScroll();
  } else {
    fetchProducts();
  }
}

bootStorefront();
