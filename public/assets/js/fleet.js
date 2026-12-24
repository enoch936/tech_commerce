/* ============ FLEET: pinned, cards fly in from alternating sides ============ */
const fView = $("fView"), fTrack = $("fleetTrack"), fPin = $("fleetPin");
let fIdx = -1, fCol = [0, 0, 0];

function formatLines(text) {
  return String(text ?? "").split(/<br\s*\/?>/i).map(part => esc(part)).join("<br>");
}

function buildFleet() {
  if (!fView || !FLEET.length) return;
  fCol = FLEET.map(() => 0);
  fIdx = -1;
  fView.innerHTML = FLEET.map((f, i) => {
    const product = ALL_P.find(p => p.id === Number(f.pid)) || P.find(p => p.id === Number(f.pid));
    const name = product ? product.name : "";
    const hue = safeHex(f.hue || "#2f6bff");
    const imgUrl = String(f.img || "").startsWith("/") && !String(f.img || "").startsWith("//") ? f.img : FALLBACK_IMG;
    return `<div class="fl" data-i="${i}" style="--c:${hue}"><div class="body"><div class="glow"></div>
      <div class="scr"><div class="in"><img src="${esc(safeUrl(imgUrl) || FALLBACK_IMG)}" alt="${esc(name)}" width="1000" height="700" loading="lazy" decoding="async"></div></div><div class="base"></div></div>
      <div class="lab">${esc(name)}<small>${esc(f.k)}</small></div></div>`;
  }).join("");
  const dots = $("fDots");
  if (dots) dots.innerHTML = FLEET.map(() => `<i><b></b></i>`).join("");
}

function setFleetText(i) {
  const f = FLEET[i];
  if (!f) return;
  const p = ALL_P.find(x => x.id === Number(f.pid)) || P.find(x => x.id === Number(f.pid));
  const hue = safeHex(f.hue || "#2f6bff");
  const fk = $("fK");
  const fh = $("fH");
  const fp = $("fP");
  const fsw = $("fSw");
  const fpr = $("fPr");
  if (fk) fk.innerHTML = `<i style="--c:${hue}"></i><span>${esc(f.k)}</span>`;
  if (fh) fh.innerHTML = formatLines(f.h);
  if (fp) fp.textContent = String(f.p || "");
  if (fsw) {
    fsw.innerHTML = (Array.isArray(f.cols) ? f.cols : []).map((c, ci) =>
      `<button class="sw ${ci === fCol[i] ? "on" : ""}" type="button" style="background:${safeHex(c[1])}" data-fc="${ci}" aria-label="${esc(c[0])}" title="${esc(c[0])}"></button>`
    ).join("");
  }
  if (fpr && p) {
    fpr.innerHTML = `${esc(money(p.price, p.currency))}${p.old ? ` <s>${esc(money(p.old, p.currency))}</s>` : ""}`;
  }
  const fspecs = $("fSpecs");
  if (fspecs) {
    fspecs.innerHTML = (Array.isArray(f.specs) ? f.specs : []).slice(0, 3).map(spec =>
      `<span><small>${esc(spec.name || "")}</small>${esc(spec.value || "")}</span>`
    ).join("");
  }
  const flink = $("fLink");
  if (flink) {
    if (f.slug) {
      flink.href = `/products/${encodeURIComponent(f.slug)}`;
      flink.hidden = false;
    } else {
      flink.hidden = true;
    }
  }
  if (fPin) {
    fPin.style.setProperty("--hue", hue + "33");
    fPin.style.setProperty("--c", hue);
  }
  paintFleetColor(i);
}

function paintFleetColor(i) {
  if (!fView || !FLEET[i] || !Array.isArray(FLEET[i].cols) || !FLEET[i].cols[fCol[i]]) return;
  const el = fView.children[i];
  if (!el) return;
  const hex = safeHex(FLEET[i].cols[fCol[i]][1]);
  const hue = safeHex(FLEET[i].hue || "#2f6bff");
  const base = el.querySelector(".base");
  const scr = el.querySelector(".scr");
  if (base) base.style.background = `linear-gradient(${hex},${shade(hex, -.28)})`;
  if (scr) {
    scr.style.boxShadow = `0 0 0 2px ${shade(hex, -.1)} inset,0 50px 90px -30px ${hue}`;
    scr.style.background = shade(hex, -.62);
  }
}

function shade(hex, amt) {
  const clean = safeHex(hex);
  const n = parseInt(clean.slice(1), 16);
  const r = n >> 16, g = n >> 8 & 255, b = n & 255;
  const f = v => Math.round(clamp(amt < 0 ? v * (1 + amt) : v + (255 - v) * amt, 0, 255));
  return `rgb(${f(r)},${f(g)},${f(b)})`;
}

function fleetFrame() {
  if (!fTrack || !fPin || !fView || !FLEET.length) return;
  const r = fTrack.getBoundingClientRect(), h = r.height - innerHeight;
  if (h <= 0) return;
  const t = clamp(-r.top / h), n = FLEET.length, x = t * n, i = Math.min(n - 1, Math.floor(x)), local = x - i;
  if (i !== fIdx) { fIdx = i; setFleetText(i); }
  $$(".dots i b", fPin).forEach((b, k) => { b.style.transform = `scaleX(${k < i ? 1 : k === i ? local : 0})`; });
  FLEET.forEach((f, k) => {
    const el = fView.children[k];
    if (!el) return;
    const dir = k % 2 === 0 ? -1 : 1;
    let enter = 0, leave = 0;
    if (k === i) { enter = ease(seg(local, 0, .32)); leave = ease(seg(local, .8, 1)) * (k < n - 1 ? 1 : 0); }
    else if (k > i) { enter = 0; } else { leave = 1; }
    if (k === 0 && i === 0) enter = ease(seg(t * n, 0, .32));
    const tx = (1 - enter) * dir * 120 + leave * -dir * 120;
    const ry = (1 - enter) * dir * -70 + leave * dir * 70 + Math.sin(local * Math.PI * 2) * (k === i ? 10 : 0);
    const rx = (k === i ? Math.sin(local * Math.PI) * -8 : 0);
    const y = (k === i ? Math.sin(local * Math.PI) * -18 : 0);
    el.style.opacity = k === i ? clamp(enter * (1 - leave)) : 0;
    el.style.transform = `translate3d(${tx}%,${y}px,0) rotateY(${ry}deg) rotateX(${rx}deg) scale(${lerp(.82, 1, enter) * lerp(1, .9, leave)})`;
    el.style.pointerEvents = k === i ? "auto" : "none";
  });
}
