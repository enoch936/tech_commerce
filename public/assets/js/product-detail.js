/* ============ PRODUCT DETAIL ============ */
function renderProductDetail(p) {
  cur = p;
  selColor = "Graphite";
  selEd = "Standard";
  selVariantId = Array.isArray(p.variants) && p.variants.length > 0 ? Number(p.variants[0].id) : null;

  const activeVariant = selVariantId
    ? p.variants.find(v => Number(v.id) === selVariantId)
    : null;
  const displayPrice = activeVariant ? Number(activeVariant.price || p.price) : p.price;

  const colourOption = Array.isArray(p.options)
    ? p.options.find(option => option.type === "colour")
    : null;
  const colourHtml = colourOption
    ? `<div class="lbl">${esc(colourOption.name)}<span id="cName">${esc(colourOption.values[0]?.value || "")}</span></div>
       <div class="opts" id="cols">${colourOption.values.map((value, idx) => `<button class="dot ${idx === 0 ? "on" : ""}" type="button" style="background:${safeHex(value.hex || "#2563eb")}" data-col="${esc(value.value)}" data-col-id="${Number(value.id)}" aria-label="${esc(value.value)}"></button>`).join("")}</div>`
    : `<div class="lbl">Colour<span id="cName">Graphite</span></div>
       <div class="opts" id="cols">${COLORS.map(c => `<button class="dot ${c[0] === "Graphite" ? "on" : ""}" type="button" style="background:${safeHex(c[1])}" data-col="${esc(c[0])}" aria-label="${esc(c[0])}"></button>`).join("")}</div>`;
  const variantHtml = Array.isArray(p.variants) && p.variants.length > 0
    ? `${colourHtml}<div class="lbl">Option<span id="vName">${esc(activeVariant ? activeVariant.name : "")}</span></div>
       <div class="opts" id="vars">${p.variants.map((v, idx) => `<button class="opt ${idx === 0 ? "on" : ""}" type="button" data-var="${Number(v.id)}" data-vprice="${Number(v.price || p.price)}" data-vname="${esc(v.name || "Option")}">${esc(v.name || "Option")}</button>`).join("")}</div>`
    : colourHtml;

  const pdEl = $("pd");
  if (!pdEl) return;

  pdEl.innerHTML = `<div class="pd-img" id="pdImg"><img src="${esc(safeUrl(p.img))}" alt="${esc(p.name)}"><div class="tint" id="tint"></div></div>
    <div class="pd-body">
      <span class="cat-l" style="color:var(--muted);font-size:13px">${esc(p.cat)} · ${p.stock ? "In stock" : "Sold out"}</span>
      <h2>${esc(p.name)}</h2>
      <div class="stars" aria-label="${Number(p.rating)} out of 5 stars">★★★★★<span>${esc(p.rating)} · ${Number(p.reviews)} reviews</span></div>
      <div class="pd-price" id="pdPrice">${esc(money(displayPrice, p.currency))}${p.old ? `<s>${esc(money(p.old, p.currency))}</s>` : ""}</div>
      <p style="color:var(--muted)">${esc(p.desc)}</p>
      ${variantHtml}
      <button class="btn primary wide" type="button" id="pdAdd" style="margin-top:10px" ${p.stock ? "" : "disabled"}>Add to bag · ${esc(money(displayPrice, p.currency))}</button>
      <div class="perks">12 month warranty · Local support · Telebirr, CBE Birr or hosted card</div>
    </div>`;

  setTint("Graphite");
  open("lDetail");

  const im = $("pdImg");
  if (im && !REDUCE && matchMedia("(hover:hover)").matches) {
    im.addEventListener("pointermove", e => {
      const r = im.getBoundingClientRect();
      const x = (e.clientX - r.left) / r.width - .5;
      const y = (e.clientY - r.top) / r.height - .5;
      if (im.firstChild) im.firstChild.style.transform = `scale(1.12) translate(${-x * 22}px,${-y * 22}px)`;
    });
    im.addEventListener("pointerleave", () => {
      if (im.firstChild) im.firstChild.style.transform = "";
    });
  }
}

async function openDetail(id, slug = "") {
  const local = P.find(p => p.id === id) || ALL_P.find(p => p.id === id);
  if (local) {
    renderProductDetail(local);
  }
  const targetSlug = slug || (local ? local.slug : "");
  if (!targetSlug) return;
  try {
    const response = await API.product(targetSlug);
    const fresh = mapProduct(response && response.data ? response.data : response);
    if (!cur || cur.id === fresh.id) {
      renderProductDetail(fresh);
    }
  } catch {
    if (!local) toast("Could not load product details.");
  }
}

function setTint(name) {
  const c = COLORS.find(item => item[0] === name);
  const t = $("tint");
  if (t && c) t.style.background = name === "White" ? "transparent" : safeHex(c[1]);
  const cn = $("cName");
  if (cn) cn.textContent = String(name || "");
}
