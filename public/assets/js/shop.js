/* ============ SHOP ============ */
function list(){
  const q=$("q").value.trim().toLowerCase(),mn=+$("pMin").value||0,mx=+$("pMax").value||Infinity;
  let a=P.filter(p=>(cat==="All"||p.cat===cat)&&(!q||(p.name+" "+p.cat+" "+p.desc).toLowerCase().includes(q))&&p.price>=mn&&p.price<=mx&&(!$("fStock").checked||p.stock)&&(!$("fRate").checked||p.rating>=4.5));
  const s=$("sort").value;
  if(s==="l")a.sort((x,y)=>x.price-y.price);else if(s==="h")a.sort((x,y)=>y.price-x.price);else if(s==="r")a.sort((x,y)=>y.rating-x.rating);
  return a;
}
function renderCats(){
  $("cats").innerHTML=CATS.map(c=>{const n=c==="All"?P.length:P.filter(p=>p.cat===c).length;return `<button class="cat ${c===cat?"on":""}" role="tab" aria-selected="${c===cat}" data-c="${c}">${c}<small>${n}</small></button>`}).join("");
}
function render(){
  const a=list();
  $("count").textContent=`${a.length} ${a.length===1?"product":"products"}`;
  $("grid").innerHTML=a.length?a.map(p=>`
   <article class="card" data-id="${p.id}" tabindex="0" aria-label="${esc(p.name)}">
    <div class="ph"><img src="${p.img}" alt="${esc(p.name)}" loading="lazy"><span class="badge">${esc(p.badge)}</span>
     <button class="fav" aria-label="Save ${esc(p.name)}" data-fav>♡</button></div>
    <div class="info"><span class="cat-l">${p.cat}${p.stock?"":" · <span class='sold'>Sold out</span>"}</span>
     <h3>${esc(p.name)}</h3>
     <div class="stars">★★★★★<span>${p.rating} (${p.reviews})</span></div>
     <div class="foot"><div class="price">${usd(p.price)}<s>${usd(p.old)}</s></div>
      <button class="add" ${p.stock?"":"disabled"} aria-label="Add ${esc(p.name)} to bag" data-add>+</button></div></div>
   </article>`).join(""):`<div class="none">Nothing matches. Try clearing a filter.</div>`;
  $$(".card").forEach(tilt);
}
function setCat(c){cat=c;renderCats();render();setTimeout(()=>$("shop").scrollIntoView({behavior:REDUCE?"auto":"smooth"}),20)}

/* gentle 3D tilt on cards, mouse only */
function tilt(el){
  if(REDUCE||!matchMedia("(hover:hover)").matches)return;
  el.addEventListener("pointermove",e=>{const r=el.getBoundingClientRect(),x=(e.clientX-r.left)/r.width-.5,y=(e.clientY-r.top)/r.height-.5;el.style.transform=`perspective(900px) rotateY(${x*7}deg) rotateX(${-y*7}deg) translateY(-4px)`});
  el.addEventListener("pointerleave",()=>el.style.transform="");
}