/* ============ BAG ============ */
const tot=()=>bag.reduce((s,x)=>s+x.qty*x.price,0), cnt=()=>bag.reduce((s,x)=>s+x.qty,0);
function addToBag(p,color,ed){
  if(!p.stock)return toast("That one is sold out");
  const col=color||"Graphite",e=ed||"Standard";
  const f=bag.find(x=>x.id===p.id&&x.color===col&&x.ed===e);
  if(f)f.qty++;else bag.push({id:p.id,name:p.name,price:p.price,img:p.img,qty:1,color:col,ed:e,hex:(COLORS.find(c=>c[0]===col)||[0,"#2a2a2f"])[1]});
  drawBag();bump();toast(`${p.name} added`);
}
function bump(){const n=$("bagN");n.classList.add("bump");setTimeout(()=>n.classList.remove("bump"),260)}
function drawBag(){
  $("bagN").textContent=cnt();
  $("bagRows").innerHTML=bag.length?bag.map((x,i)=>`<div class="row"><div class="t"><img src="${x.img}" alt=""><i style="background:${x.hex}"></i></div>
   <div><b>${esc(x.name)}</b><small>${x.color} · ${x.ed} · ${usd(x.price)}</small>
    <div class="qty"><button data-q="${i}:-1" aria-label="Fewer">−</button><span>${x.qty}</span><button data-q="${i}:1" aria-label="More">+</button></div></div>
   <button class="rm" data-rm="${i}">Remove</button></div>`).join(""):`<div class="empty">Your bag is empty.<br>Add something you like.</div>`;
  $("bagFoot").innerHTML=bag.length?`<div class="tl"><span>Subtotal</span><span>${usd(tot())}</span></div><div class="tl"><span>Delivery</span><span>Worked out at checkout</span></div>
   <div class="tl g"><span>Total</span><span>${usd(tot())}</span></div><button class="btn primary wide" id="goCheck">Checkout</button>`:"";
}