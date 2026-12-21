/* ============ SHOP ============ */
let shopReqId = 0;

function renderCats() {
  const catsEl = $("cats");
  if (!catsEl) return;
  catsEl.innerHTML = CATS.map(c => {
    const n = c === "All" ? ALL_P.length : (CAT_COUNTS[c] || 0);
    return `<button class="cat ${c === cat ? "on" : ""}" type="button" role="tab" aria-selected="${c === cat}" data-c="${esc(c)}">${esc(c)}<small>${n}</small></button>`;
  }).join("");
}

function renderShopLoading() {
  const grid = $("grid");
  if (!grid) return;
  grid.setAttribute("aria-busy", "true");
  grid.innerHTML = Array.from({ length: 4 }).map(() => `
    <article class="card" aria-hidden="true">
      <div class="ph"></div>
      <div class="info">
        <span class="cat-l">Loading…</span>
        <h3>Loading product</h3>
      </div>
    </article>`).join("");
}

function render() {
  const grid = $("grid");
  const count = $("count");
  if (!grid || !count) return;
  grid.removeAttribute("aria-busy");

  if (shopError) {
    count.textContent = "Unable to load products";
    grid.innerHTML = `<div class="none">${esc(shopError)} <br><button class="btn line" type="button" id="retryShop" style="margin-top:14px">Try again</button></div>`;
    return;
  }

  count.textContent = `${P.length} ${P.length === 1 ? "product" : "products"}`;
  grid.innerHTML = P.length ? P.map(p => `
    <article class="card" data-id="${Number(p.id)}" data-slug="${esc(p.slug)}" tabindex="0" aria-label="${esc(p.name)}">
      <div class="ph"><img src="${esc(safeUrl(p.img))}" alt="${esc(p.name)}" loading="lazy">${p.badge ? `<span class="badge">${esc(p.badge)}</span>` : ""}
        <button class="fav" type="button" aria-label="Save ${esc(p.name)}" data-fav>♡</button></div>
      <div class="info"><span class="cat-l">${esc(p.cat)}${p.stock ? "" : ' · <span class="sold">Sold out</span>'}</span>
        <h3>${esc(p.name)}</h3>
        <div class="stars" aria-label="${Number(p.rating)} out of 5 stars">★★★★★<span>${esc(p.rating)} (${Number(p.reviews)})</span></div>
        <div class="foot"><div class="price">${esc(money(p.price, p.currency))}${p.old ? `<s>${esc(money(p.old, p.currency))}</s>` : ""}</div>
          <button class="add" type="button" ${p.stock ? "" : "disabled"} aria-label="Add ${esc(p.name)} to bag" data-add>+</button></div></div>
    </article>`).join("") : `<div class="none">Nothing matches. Try clearing a filter.</div>`;
  $$(".card").forEach(tilt);
}

async function fetchProducts() {
  const reqId = ++shopReqId;
  shopError = "";
  shopLoading = true;
  renderShopLoading();

  const q = $("q") ? $("q").value.trim() : "";
  const minPrice = $("pMin") ? $("pMin").value.trim() : "";
  const maxPrice = $("pMax") ? $("pMax").value.trim() : "";
  const inStock = $("fStock") && $("fStock").checked ? "1" : "";
  const minRating = $("fRate") && $("fRate").checked ? "4.5" : "";
  const sort = $("sort") ? $("sort").value : "featured";

  try {
    const response = await API.products({
      category: cat !== "All" ? cat : "",
      search: q,
      min_price: minPrice,
      max_price: maxPrice,
      in_stock: inStock,
      min_rating: minRating,
      sort,
      per_page: 100,
    });
    if (reqId !== shopReqId) return;
    const rows = Array.isArray(response.data) ? response.data : [];
    P = rows.map(mapProduct);
    if (!q && cat === "All" && !minPrice && !maxPrice && !inStock && !minRating) {
      ALL_P = P.slice();
      CAT_COUNTS = {};
      ALL_P.forEach(p => {
        CAT_COUNTS[p.cat] = (CAT_COUNTS[p.cat] || 0) + 1;
      });
      renderCats();
    }
  } catch (err) {
    if (reqId !== shopReqId) return;
    shopError = err.message || "Could not reach the catalog right now.";
  } finally {
    if (reqId === shopReqId) {
      shopLoading = false;
      render();
    }
  }
}

function setCat(c) {
  cat = c;
  renderCats();
  fetchProducts();
  const shopEl = $("shop");
  if (shopEl) {
    setTimeout(() => shopEl.scrollIntoView({ behavior: REDUCE ? "auto" : "smooth" }), 20);
  }
}

/* gentle 3D tilt on cards, mouse only */
function tilt(el) {
  if (REDUCE || !matchMedia("(hover:hover)").matches) return;
  el.addEventListener("pointermove", e => {
    const r = el.getBoundingClientRect();
    const x = (e.clientX - r.left) / r.width - .5;
    const y = (e.clientY - r.top) / r.height - .5;
    el.style.transform = `perspective(900px) rotateY(${x * 7}deg) rotateX(${-y * 7}deg) translateY(-4px)`;
  });
  el.addEventListener("pointerleave", () => { el.style.transform = ""; });
}
