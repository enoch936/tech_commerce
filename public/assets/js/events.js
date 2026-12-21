/* ============ events ============ */
document.addEventListener("click",e=>{
  const t=e.target;
  const c=t.closest("[data-c]");if(c&&c.classList.contains("cat")){cat=c.dataset.c;renderCats();render();return}
  if(t.closest("[data-fav]")){e.stopPropagation();const b=t.closest("[data-fav]");b.classList.toggle("on");b.textContent=b.classList.contains("on")?"♥":"♡";return}
  if(t.closest("[data-add]")){e.stopPropagation();const id=+t.closest(".card").dataset.id;addToBag(P.find(p=>p.id===id));return}
  const card=t.closest(".card");if(card){openDetail(+card.dataset.id);return}
  if(t.closest("[data-close]")){const l=t.closest(".layer");if(l)close(l.id);return}
  if(t.classList&&t.classList.contains("layer")){close(t.id);return}
  const col=t.closest("[data-col]");if(col){selColor=col.dataset.col;$$("[data-col]").forEach(b=>b.classList.toggle("on",b===col));setTint(selColor);return}
  const ed=t.closest("[data-ed]");if(ed){selEd=ed.dataset.ed;$$("[data-ed]").forEach(b=>b.classList.toggle("on",b===ed));return}
  if(t.closest("#pdAdd")){addToBag(cur,selColor,selEd);close("lDetail");return}
  const q=t.closest("[data-q]");if(q){const[i,d]=q.dataset.q.split(":").map(Number);bag[i].qty+=d;if(bag[i].qty<1)bag.splice(i,1);drawBag();return}
  const rm=t.closest("[data-rm]");if(rm){bag.splice(+rm.dataset.rm,1);drawBag();return}
  if(t.closest("#openBag")){drawBag();open("lBag");return}
  if(t.closest("#goCheck")){openCheckout();return}
  const m=t.closest("[data-m]");if(m){method=m.dataset.m;$$("[data-m]").forEach(b=>b.classList.toggle("on",b===m));$("cardbox").classList.toggle("show",method==="Mastercard");return}
  if(t.closest("#payOk")){runPayment(true);return}
  if(t.closest("#payNo")){runPayment(false);return}
  if(t.closest("#payRetry")){endPay(true);return}
  if(t.closest("#payDone")){endPay(false);return}
  const fc=t.closest("[data-fc]");if(fc){fCol[fIdx]=+fc.dataset.fc;$$("[data-fc]").forEach(b=>b.classList.toggle("on",b===fc));paintFleetColor(fIdx);return}
  if(t.closest("#fBuy")){const f=FLEET[fIdx];addToBag(P.find(p=>p.id===f.pid),f.cols[fCol[fIdx]][0],"Standard");return}
});
document.addEventListener("input",e=>{
  if(e.target.id==="cNum")e.target.value=fmtCard(e.target.value);
  if(e.target.id==="cExp")e.target.value=fmtExp(e.target.value);
  if(e.target.id==="cCvc")e.target.value=e.target.value.replace(/\D/g,"");
});
document.addEventListener("keydown",e=>{
  if(e.key==="Escape"&&!busy){closeAll()}
  if((e.metaKey||e.ctrlKey)&&e.key.toLowerCase()==="k"){e.preventDefault();$("q").focus();$("shop").scrollIntoView()}
  if(e.key==="Enter"&&e.target.classList&&e.target.classList.contains("card"))openDetail(+e.target.dataset.id);
});
["q","pMin","pMax","fStock","fRate","sort"].forEach(id=>$(id).addEventListener("input",render));