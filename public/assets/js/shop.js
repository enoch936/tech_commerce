/* ============ SHOP ============ */
let shopReqId = 0;

function renderCats() {
  const catsEl = $("cats");
  if (catsEl) {
    catsEl.innerHTML = CATS.map(c => {
      const n = c === "All" ? ALL_P.length : (CAT_COUNTS[c] || 0);
      return `<button class="cat ${c === cat ? "on" : ""}" type="button" role="tab" aria-selected="${c === cat}" data-c="${esc(c)}">${esc(c)}<small>${n}</small></button>`;
    }).join("");
  }
  $$("[data-cat-tile]").forEach(tile => {
    const on = tile.dataset.catTile === cat;
    tile.classList.toggle("on", on);
    tile.setAttribute("aria-pressed", String(on));
  });
}

function renderBrandFilter() {
  const select = $("fBrand");
  if (!select) return;
  const selected = select.value;
  const brands = [...new Map(ALL_P
    .filter(product => product.brandId && product.brandName)
    .map(product => [product.brandId, product.brandName]))
    .entries()]
    .sort((a, b) => a[1].localeCompare(b[1]));

  select.innerHTML = `<option value="">All brands</option>${brands.map(([id, name]) =>
    `<option value="${Number(id)}">${esc(name)}</option>`
  ).join("")}`;
  select.dataset.brandOptions = JSON.stringify(brands);
  select.value = brands.some(([id]) => String(id) === selected) ? selected : "";
}

function activeFilterValues() {
  return {
    search: $("q")?.value.trim() || "",
    brand: $("fBrand")?.value || "",
    min: $("pMin")?.value.trim() || "",
    max: $("pMax")?.value.trim() || "",
    stock: Boolean($("fStock")?.checked),
    sale: Boolean($("fSale")?.checked),
    rating: $("minRating")?.value || "",
    discount: $("minDiscount")?.value || "",
    category: cat !== "All" ? cat : "",
  };
}

function renderActiveFilters() {
  const container = $("activeFilters");
  const countBadge = $("filterCount");
  const drawerCount = $("drawerFilterCount");
  const clearButton = $("clearFilters");
  if (!container) return;

  const filters = activeFilterValues();
  const brand = $("fBrand")?.selectedOptions[0]?.textContent || "";
  const chips = [];
  if (filters.search) chips.push(["search", `Search: ${filters.search}`]);
  if (filters.category) chips.push(["category", filters.category]);
  if (filters.brand) chips.push(["brand", brand]);
  if (filters.min) chips.push(["min", `From ${money(filters.min)}`]);
  if (filters.max) chips.push(["max", `Up to ${money(filters.max)}`]);
  if (filters.stock) chips.push(["stock", "In stock"]);
  if (filters.sale) chips.push(["sale", "On sale"]);
  if (filters.rating) chips.push(["rating", `${filters.rating}+ stars`]);
  if (filters.discount) chips.push(["discount", `${filters.discount}% off or more`]);

  const count = chips.length;
  if (countBadge) {
    countBadge.textContent = String(count);
    countBadge.hidden = count === 0;
  }
  if (drawerCount) {
    drawerCount.textContent = String(count);
    drawerCount.hidden = count === 0;
  }
  if (clearButton) clearButton.hidden = count === 0;
  container.hidden = count === 0;
  container.innerHTML = count
    ? `${chips.map(([key, label]) => `<button class="filter-chip" type="button" data-clear-filter="${key}" aria-label="Remove ${esc(label)} filter">${esc(label)} <span aria-hidden="true">×</span></button>`).join("")}<button class="filter-clear" type="button" data-clear-filter="all">Clear all</button>`
    : "";
}

function syncFiltersFromUrl() {
  const params = new URLSearchParams(location.search);
  if ($("q")) $("q").value = params.get("search") || params.get("q") || "";
  if ($("fBrand")) $("fBrand").value = params.get("brand_id") || "";
  if ($("pMin")) $("pMin").value = params.get("min_price") || "";
  if ($("pMax")) $("pMax").value = params.get("max_price") || "";
  if ($("fStock")) $("fStock").checked = params.get("in_stock") === "1";
  if ($("fSale")) $("fSale").checked = params.get("on_sale") === "1";
  if ($("minRating")) $("minRating").value = params.get("min_rating") || "";
  if ($("minDiscount")) $("minDiscount").value = params.get("min_discount") || "";
  if ($("sort")) $("sort").value = params.get("sort") || "featured";
  const requestedCategory = params.get("category");
  cat = requestedCategory
    ? CATS.find(category => category.toLowerCase() === requestedCategory.toLowerCase()) || requestedCategory
    : "All";
}

function syncFiltersToUrl() {
  const filters = activeFilterValues();
  const params = new URLSearchParams(location.search);
  [
    "q", "search", "category", "brand_id", "min_price", "max_price",
    "in_stock", "on_sale", "min_rating", "min_discount", "sort",
  ].forEach(key => params.delete(key));
  if (filters.search) params.set("search", filters.search);
  if (filters.category) params.set("category", filters.category);
  if (filters.brand) params.set("brand_id", filters.brand);
  if (filters.min) params.set("min_price", filters.min);
  if (filters.max) params.set("max_price", filters.max);
  if (filters.stock) params.set("in_stock", "1");
  if (filters.sale) params.set("on_sale", "1");
  if (filters.rating) params.set("min_rating", filters.rating);
  if (filters.discount) params.set("min_discount", filters.discount);
  if ($("sort")?.value && $("sort").value !== "featured") params.set("sort", $("sort").value);

  const query = params.toString();
  history.replaceState(null, "", `${location.pathname}${query ? `?${query}` : ""}${location.hash}`);
}

function clearShopFilters(filter = "all") {
  if (filter === "all" || filter === "search") $("q").value = "";
  if (filter === "all" || filter === "brand") $("fBrand").value = "";
  if (filter === "all" || filter === "min") $("pMin").value = "";
  if (filter === "all" || filter === "max") $("pMax").value = "";
  if (filter === "all" || filter === "stock") $("fStock").checked = false;
  if (filter === "all" || filter === "sale") $("fSale").checked = false;
  if (filter === "all" || filter === "rating") $("minRating").value = "";
  if (filter === "all" || filter === "discount") $("minDiscount").value = "";
  if (filter === "all" || filter === "category") cat = "All";
  if (filter === "all") $("sort").value = "featured";
  renderCats();
  renderActiveFilters();
  syncFiltersToUrl();
  fetchProducts();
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
  renderActiveFilters();

  if (shopError) {
    count.textContent = "Unable to load products";
    grid.innerHTML = `<div class="none">${esc(shopError)} <br><button class="btn line" type="button" id="retryShop" style="margin-top:14px">Try again</button></div>`;
    return;
  }

  count.textContent = `${P.length} ${P.length === 1 ? "product" : "products"}`;
  grid.innerHTML = P.length ? P.map(p => {
    const href = p.slug ? `/products/${encodeURIComponent(p.slug)}` : `/#shop`;
    const ratingHtml = (Number(p.reviews) > 0 && Number(p.rating) > 0)
      ? `<div class="stars" aria-label="${Number(p.rating).toFixed(1)} out of 5 from verified buyers">★ ${Number(p.rating).toFixed(1)} <span>(${Number(p.reviews)} verified)</span></div>`
      : "";
    return `
    <article class="card" data-id="${Number(p.id)}" data-slug="${esc(p.slug)}">
      <div class="ph"><a class="ph-link" href="${href}" aria-label="${esc(p.name)}"><img src="${esc(safeUrl(p.img) || FALLBACK_IMG)}" alt="${esc(p.name)}" width="600" height="600" loading="lazy" decoding="async"></a>${p.badge ? `<span class="badge">${esc(p.badge)}</span>` : ""}
        <button class="fav" type="button" aria-label="Save ${esc(p.name)}" aria-pressed="false" data-fav="${Number(p.id)}">♡</button></div>
      <div class="info"><span class="cat-l">${esc(p.cat)}${p.stock ? "" : ' · <span class="sold">Sold out</span>'}</span>
        <h3><a href="${href}">${esc(p.name)}</a></h3>
        ${ratingHtml}
        <div class="foot"><div class="price">${esc(money(p.price, p.currency))}${p.old ? `<s>${esc(money(p.old, p.currency))}</s>` : ""}</div>
          <button class="add" type="button" ${p.stock ? "" : "disabled"} aria-label="Add ${esc(p.name)} to bag" data-add>+</button></div></div>
    </article>`;
  }).join("") : `<div class="none"><strong>No products match</strong><p>Try clearing one or more filters.</p><button class="btn line" type="button" data-clear-filter="all">Clear all filters</button></div>`;
  $$(".card").forEach(tilt);
  if (typeof syncFavButtons === "function") syncFavButtons();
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
  const onSale = $("fSale") && $("fSale").checked ? "1" : "";
  const minRating = $("minRating") ? $("minRating").value : "";
  const minDiscount = $("minDiscount") ? $("minDiscount").value : "";
  const brandId = $("fBrand") ? $("fBrand").value : "";
  const sort = $("sort") ? $("sort").value : "featured";
  syncFiltersToUrl();

  try {
    const response = await API.products({
      category: cat !== "All" ? cat : "",
      brand_id: brandId,
      search: q,
      min_price: minPrice,
      max_price: maxPrice,
      in_stock: inStock,
      on_sale: onSale,
      min_rating: minRating,
      min_discount: minDiscount,
      sort,
      per_page: 100,
    });
    if (reqId !== shopReqId) return;
    const rows = Array.isArray(response.data) ? response.data : [];
    P = rows.map(mapProduct);
    if (!q && cat === "All" && !brandId && !minPrice && !maxPrice && !inStock && !onSale && !minRating && !minDiscount) {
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
