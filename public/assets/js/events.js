/* ============ events ============ */
let filterTimer = null;

function scheduleProductFetch() {
  clearTimeout(filterTimer);
  filterTimer = setTimeout(fetchProducts, 220);
}

/* ============ wishlist ============ */
function getLocalWishlist() {
  try {
    const parsed = JSON.parse(localStorage.getItem("et_wishlist") || "[]");
    return Array.isArray(parsed) ? parsed.map(Number).filter(id => Number.isFinite(id) && id > 0) : [];
  } catch {
    return [];
  }
}

function setLocalWishlist(ids) {
  try { localStorage.setItem("et_wishlist", JSON.stringify([...new Set(ids.map(Number).filter(Boolean))])); } catch {}
}

function wishlistIds() {
  const server = Array.isArray(ET_CONFIG.wishlist) ? ET_CONFIG.wishlist.map(Number) : [];
  return [...new Set([...server, ...getLocalWishlist()])];
}

function syncFavButtons() {
  const ids = new Set(wishlistIds());
  $$("[data-fav]").forEach(button => {
    const id = Number(button.dataset.fav || 0);
    const on = id > 0 && ids.has(id);
    button.classList.toggle("on", on);
    button.textContent = on ? "♥" : "♡";
    button.setAttribute("aria-pressed", String(on));
  });
  const badge = $("wishN");
  if (badge) {
    badge.textContent = String(ids.size);
    badge.hidden = ids.size === 0;
  }
}

async function toggleWishlist(button, productId) {
  const id = Number(productId || 0);
  if (!id) return;

  if (ET_CONFIG.authenticated) {
    const token = document.querySelector('meta[name="csrf-token"]')?.content || "";
    try {
      const response = await fetch(`/account/wishlist/${encodeURIComponent(id)}`, {
        method: "POST",
        credentials: "same-origin",
        headers: {
          Accept: "application/json",
          "X-Requested-With": "XMLHttpRequest",
          "X-CSRF-TOKEN": token,
        },
      });
      const data = await response.json().catch(() => ({}));
      if (!response.ok) throw new Error(data.message || "Could not update wishlist.");
      const ids = new Set(wishlistIds());
      if (data.wishlisted) ids.add(id); else ids.delete(id);
      ET_CONFIG.wishlist = [...ids];
      syncFavButtons();
      toast(data.wishlisted ? "Saved to wishlist" : "Removed from wishlist");
    } catch (err) {
      toast(err.message || "Could not update wishlist.");
    }
    return;
  }

  const ids = new Set(getLocalWishlist());
  if (ids.has(id)) ids.delete(id); else ids.add(id);
  setLocalWishlist([...ids]);
  syncFavButtons();
  toast(ids.has(id) ? "Saved to wishlist" : "Removed from wishlist");
}

/* ============ announcement bar ============ */
function dismissAnnouncement(bar) {
  if (bar) bar.hidden = true;
  document.body.classList.remove("has-announce");
  document.body.classList.add("announce-dismissed");
}

function initAnnouncement() {
  const bar = $("announceBar");
  if (!bar) return;
  const text = (bar.querySelector("span")?.textContent || "").trim().replace(/\s+/g, " ");
  const key = `et_announcement_dismissed:${text}`;
  try {
    if (localStorage.getItem(key) === "1") dismissAnnouncement(bar);
  } catch {}
  $("announceDismiss")?.addEventListener("click", () => {
    try { localStorage.setItem(key, "1"); } catch {}
    dismissAnnouncement(bar);
  });
  const setHeight = () => {
    if (bar.hidden || !document.body.classList.contains("has-announce")) {
      document.documentElement.style.removeProperty("--announce-h");
      return;
    }
    document.documentElement.style.setProperty("--announce-h", `${bar.offsetHeight}px`);
  };
  setHeight();
  addEventListener("resize", setHeight);
}
document.addEventListener("DOMContentLoaded", initAnnouncement);

document.addEventListener("click", e => {
  const t = e.target;
  const jump = t.closest("[data-jump-cat]");
  if (jump) {
    e.preventDefault();
    setCat(jump.dataset.jumpCat);
    return;
  }
  const tile = t.closest("[data-cat-tile]");
  if (tile) {
    e.preventDefault();
    setCat(tile.dataset.catTile || "All");
    return;
  }
  const c = t.closest("[data-c]");
  if (c && c.classList.contains("cat")) {
    cat = c.dataset.c;
    renderCats();
    fetchProducts();
    return;
  }
  if (t.closest("#retryShop")) {
    fetchProducts();
    return;
  }
  if (t.closest("[data-open-search]")) {
    document.getElementById("mobileSearchBtn")?.click();
    return;
  }
  if (t.closest("#toggleFilters")) {
    const button = t.closest("#toggleFilters");
    const panel = $("filtersPanel");
    const layout = $("catalogLayout");
    if (matchMedia("(max-width:760px)").matches) {
      const isOpen = layout?.classList.toggle("drawer-open") || false;
      document.body.classList.toggle("filter-drawer-open", isOpen);
      button.setAttribute("aria-expanded", String(isOpen));
      button.setAttribute("aria-label", isOpen ? "Hide filters" : "Show filters");
      button.title = isOpen ? "Hide filters" : "Show filters";
      panel?.setAttribute("aria-hidden", String(!isOpen));
      if (isOpen) $("closeFilters")?.focus();
      return;
    }
    if (panel) {
      const isOpen = Boolean(layout?.classList.contains("filters-hidden"));
      button.setAttribute("aria-expanded", String(isOpen));
      layout?.classList.toggle("filters-hidden", !isOpen);
      panel.setAttribute("aria-hidden", String(!isOpen));
      button.setAttribute("aria-label", isOpen ? "Hide filters" : "Show filters");
      button.title = isOpen ? "Hide filters" : "Show filters";
    }
    return;
  }
  const clearFilter = t.closest("[data-clear-filter]");
  if (clearFilter) {
    clearShopFilters(clearFilter.dataset.clearFilter);
    return;
  }
  if (t.closest("#clearFilters")) {
    clearShopFilters();
    return;
  }
  const fav = t.closest("[data-fav]");
  if (fav) {
    e.preventDefault();
    e.stopPropagation();
    toggleWishlist(fav, fav.dataset.fav);
    return;
  }
  if (t.closest("[data-add]")) {
    e.preventDefault();
    e.stopPropagation();
    const button = t.closest("[data-add]");
    const card = t.closest(".card");
    if (!card) return;
    const id = Number(card.dataset.id);
    const local = P.find(p => p.id === id) || ALL_P.find(p => p.id === id);
    if (local) {
      addToBag(local);
      return;
    }
    const slug = card.dataset.slug || "";
    if (!slug || typeof API === "undefined" || typeof mapProduct !== "function") return;
    if (button) button.disabled = true;
    API.product(slug)
      .then(res => addToBag(mapProduct(res.data || res)))
      .catch(err => toast(err.message || "Could not add item to bag"))
      .finally(() => { if (button) button.disabled = false; });
    return;
  }
  if (t.closest("[data-close]")) {
    const l = t.closest(".layer");
    if (l) close(l.id);
    return;
  }
  if (t.classList && t.classList.contains("layer")) {
    close(t.id);
    return;
  }
  const col = t.closest("[data-col]");
  if (col) {
    selColor = col.dataset.col;
    $$("[data-col]").forEach(b => b.classList.toggle("on", b === col));
    setTint(selColor);
    if (cur) {
      const match = Array.isArray(cur.images) && col.dataset.colId
        ? cur.images.find(image => Number(image.colour_option_value_id) === Number(col.dataset.colId))
        : null;
      const pdImage = $("pdImg")?.querySelector("img");
      if (pdImage) pdImage.src = safeUrl(match ? match.url : cur.img);
    }
    return;
  }
  const vr = t.closest("[data-var]");
  if (vr) {
    selVariantId = Number(vr.dataset.var);
    $$("[data-var]").forEach(b => b.classList.toggle("on", b === vr));
    const vname = $("vName");
    if (vname) vname.textContent = vr.dataset.vname || "";
    const price = Number(vr.dataset.vprice || (cur ? cur.price : 0));
    const pdPrice = $("pdPrice");
    if (pdPrice && cur) {
      pdPrice.innerHTML = `${esc(money(price, cur.currency))}${cur.old ? `<s>${esc(money(cur.old, cur.currency))}</s>` : ""}`;
    }
    const pdAdd = $("pdAdd");
    if (pdAdd && cur) {
      pdAdd.textContent = `Add to bag · ${money(price, cur.currency)}`;
    }
    return;
  }
  if (t.closest("#pdAdd")) {
    addToBag(cur, selVariantId, 1);
    close("lDetail");
    return;
  }
  const q = t.closest("[data-q]");
  if (q) {
    const [itemId, nextQty] = q.dataset.q.split(":").map(Number);
    updateBagItem(itemId, nextQty);
    return;
  }
  const rm = t.closest("[data-rm]");
  if (rm) {
    removeBagItem(Number(rm.dataset.rm));
    return;
  }
  if (t.closest("#openBag,[data-open-bag]")) {
    const menu = $("mobileMenu");
    if (menu?.classList.contains("open")) {
      menu.classList.remove("open");
      menu.setAttribute("aria-hidden", "true");
      $("mobileMenuBackdrop")?.setAttribute("hidden", "");
      $("menuBtn")?.setAttribute("aria-expanded", "false");
      document.body.classList.remove("mobile-menu-open");
    }
    drawBag();
    open("lBag");
    refreshCart();
    return;
  }
  if (t.closest("#goCheck")) {
    openCheckout();
    return;
  }
  if (t.closest("#applyCoupon")) {
    const code = $("cCoupon") ? $("cCoupon").value.trim() : "";
    refreshCheckoutQuote(code);
    return;
  }
  if (t.closest("#retryQuote")) {
    refreshCheckoutQuote();
    return;
  }
  const m = t.closest("[data-m]");
  if (m) {
    method = m.dataset.m;
    $$("[data-m]").forEach(b => {
      const on = b === m;
      b.classList.toggle("on", on);
      b.setAttribute("aria-checked", String(on));
    });
    const notice = $("cardNotice");
    if (notice) notice.style.display = (method === "card" || method === "chapa") ? "block" : "none";
    return;
  }
  if (t.closest("#payNo")) {
    runPayment(true);
    return;
  }
  if (t.closest("#payRetry")) {
    endPay(true);
    return;
  }
  if (t.closest("#payDone")) {
    endPay(false);
    return;
  }
  const fc = t.closest("[data-fc]");
  if (fc && fIdx >= 0) {
    fCol[fIdx] = Number(fc.dataset.fc);
    $$("[data-fc]").forEach(b => b.classList.toggle("on", b === fc));
    paintFleetColor(fIdx);
    return;
  }
  if (t.closest("#fBuy") && FLEET[fIdx]) {
    const f = FLEET[fIdx];
    const p = ALL_P.find(item => item.id === Number(f.pid)) || P.find(item => item.id === Number(f.pid));
    addToBag(p);
  }
});

document.addEventListener("submit", e => {
  if (e.target && e.target.id === "coForm") {
    e.preventDefault();
    runPayment(false);
  }
});

document.addEventListener("input", e => {
  if (!e.target || e.target.id !== "cCity") return;
  invalidateCheckoutQuote();
  clearTimeout(checkoutQuoteTimer);
  checkoutQuoteTimer = setTimeout(() => refreshCheckoutQuote(), 300);
});

document.addEventListener("keydown", e => {
  if (e.key === "Escape" && !busy) {
    const layout = $("catalogLayout");
    if (layout?.classList.contains("drawer-open")) {
      closeFilterDrawer();
      $("toggleFilters")?.focus();
      return;
    }
    closeAll();
  }
  if ((e.metaKey || e.ctrlKey) && e.key.toLowerCase() === "k") {
    e.preventDefault();
    if ($("q")) $("q").focus();
    if ($("shop")) $("shop").scrollIntoView();
  }
});

addEventListener("popstate", () => {
  syncFiltersFromUrl();
  renderCats();
  renderActiveFilters();
  fetchProducts();
});

["q", "pMin", "pMax"].forEach(id => {
  const el = $(id);
  if (el) el.addEventListener("input", () => {
    renderActiveFilters();
    scheduleProductFetch();
  });
});
["fStock", "fSale", "fBrand", "minRating", "minDiscount", "sort"].forEach(id => {
  const el = $(id);
  if (el) el.addEventListener("change", () => {
    renderActiveFilters();
    fetchProducts();
  });
});

function closeFilterDrawer() {
  const layout = $("catalogLayout");
  layout?.classList.remove("drawer-open");
  document.body.classList.remove("filter-drawer-open");
  $("filtersPanel")?.setAttribute("aria-hidden", "true");
  $("toggleFilters")?.setAttribute("aria-expanded", "false");
  $("toggleFilters")?.setAttribute("aria-label", "Show filters");
  if ($("toggleFilters")) $("toggleFilters").title = "Show filters";
}

["closeFilters", "filterOverlay", "showResults"].forEach(id => {
  $(id)?.addEventListener("click", closeFilterDrawer);
});

const brandSearch = $("brandSearch");
const brandSelect = $("fBrand");
brandSearch?.addEventListener("input", () => {
  if (!brandSelect) return;
  let brands = [];
  try { brands = JSON.parse(brandSelect.dataset.brandOptions || "[]"); } catch { brands = []; }
  const query = brandSearch.value.trim().toLowerCase();
  const selected = brandSelect.value;
  const filtered = brands.filter(([id, name]) => String(name).toLowerCase().includes(query));
  brandSelect.innerHTML = `<option value="">All brands</option>${filtered.map(([id, name]) =>
    `<option value="${Number(id)}">${esc(name)}</option>`
  ).join("")}`;
  brandSelect.value = filtered.some(([id]) => String(id) === selected) ? selected : "";
});

$$(".filter-group").forEach(group => {
  const summary = group.querySelector("summary");
  summary?.setAttribute("aria-expanded", String(group.open));
  group.addEventListener("toggle", () => summary?.setAttribute("aria-expanded", String(group.open)));
});
