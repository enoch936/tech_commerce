/* ============ events ============ */
let filterTimer = null;

function scheduleProductFetch() {
  clearTimeout(filterTimer);
  filterTimer = setTimeout(fetchProducts, 220);
}

document.addEventListener("click", e => {
  const t = e.target;
  const jump = t.closest("[data-jump-cat]");
  if (jump) {
    e.preventDefault();
    setCat(jump.dataset.jumpCat);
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
  if (t.closest("[data-fav]")) {
    e.stopPropagation();
    const b = t.closest("[data-fav]");
    b.classList.toggle("on");
    b.textContent = b.classList.contains("on") ? "♥" : "♡";
    return;
  }
  if (t.closest("[data-add]")) {
    e.stopPropagation();
    const card = t.closest(".card");
    const id = Number(card.dataset.id);
    addToBag(P.find(p => p.id === id) || ALL_P.find(p => p.id === id));
    return;
  }
  const card = t.closest(".card");
  if (card && card.dataset.id) {
    openDetail(Number(card.dataset.id), card.dataset.slug || "");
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
    if (cur && col.dataset.colId) {
      const match = Array.isArray(cur.images)
        ? cur.images.find(image => Number(image.colour_option_value_id) === Number(col.dataset.colId))
        : null;
      if (match) {
        const pdImage = $("pdImg")?.querySelector("img");
        if (pdImage) pdImage.src = safeUrl(match.url);
      }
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
  if (t.closest("#openBag")) {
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

document.addEventListener("keydown", e => {
  if (e.key === "Escape" && !busy) {
    closeAll();
  }
  if ((e.metaKey || e.ctrlKey) && e.key.toLowerCase() === "k") {
    e.preventDefault();
    if ($("q")) $("q").focus();
    if ($("shop")) $("shop").scrollIntoView();
  }
  if (e.key === "Enter" && e.target.classList && e.target.classList.contains("card") && e.target.dataset.id) {
    openDetail(Number(e.target.dataset.id), e.target.dataset.slug || "");
  }
});

["q", "pMin", "pMax"].forEach(id => {
  const el = $(id);
  if (el) el.addEventListener("input", scheduleProductFetch);
});
["fStock", "fRate", "sort"].forEach(id => {
  const el = $(id);
  if (el) el.addEventListener("change", fetchProducts);
});
