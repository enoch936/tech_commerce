/* ============ PRODUCT DETAIL ============ */
function openDetail(id){
  cur=P.find(p=>p.id===id);selColor="Graphite";selEd="Standard";
  $("pd").innerHTML=`<div class="pd-img" id="pdImg"><img src="${cur.img}" alt="${esc(cur.name)}"><div class="tint" id="tint"></div></div>
  <div class="pd-body"><span class="cat-l" style="color:var(--muted);font-size:13px">${cur.cat} · ${cur.stock?"In stock":"Sold out"}</span>
   <h2>${esc(cur.name)}</h2><div class="stars">★★★★★<span>${cur.rating} · ${cur.reviews} reviews</span></div>
   <div class="pd-price">${usd(cur.price)}<s>${usd(cur.old)}</s></div><p style="color:var(--muted)">${esc(cur.desc)}</p>
   <div class="lbl">Colour<span id="cName">Graphite</span></div>
   <div class="opts" id="cols">${COLORS.map(c=>`<button class="dot ${c[0]==="Graphite"?"on":""}" style="background:${c[1]}" data-col="${c[0]}" aria-label="${c[0]}"></button>`).join("")}</div>
   <div class="lbl">Edition</div>
   <div class="opts" id="eds">${["Standard","Premium"].map(e=>`<button class="opt ${e==="Standard"?"on":""}" data-ed="${e}">${e}</button>`).join("")}</div>
   <button class="btn primary wide" id="pdAdd" style="margin-top:10px" ${cur.stock?"":"disabled"}>Add to bag · ${usd(cur.price)}</button>
   <div class="perks">12 month warranty · Local support · Telebirr, CBE Birr or card</div></div>`;
  setTint("Graphite");open("lDetail");
  const im=$("pdImg");
  if(!REDUCE&&matchMedia("(hover:hover)").matches){
    im.addEventListener("pointermove",e=>{const r=im.getBoundingClientRect(),x=(e.clientX-r.left)/r.width-.5,y=(e.clientY-r.top)/r.height-.5;im.firstChild.style.transform=`scale(1.12) translate(${-x*22}px,${-y*22}px)`});
    im.addEventListener("pointerleave",()=>im.firstChild.style.transform="");
  }
}
function setTint(name){const c=COLORS.find(c=>c[0]===name);const t=$("tint");if(t)t.style.background=name==="White"?"transparent":c[1];$("cName")&&($("cName").textContent=name)}