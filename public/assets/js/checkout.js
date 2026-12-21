/* ============ CHECKOUT ============ */
function openCheckout(){
  if(!bag.length)return;close("lBag");
  const t=tot(),n=cnt();
  $("co").innerHTML=`<section class="co-main"><h2>Checkout</h2><p class="co-sub">Two quick steps. No real payment is taken in this demo.</p>
   <div class="fld"><label for="cName2">Full name</label><input id="cName2" autocomplete="name" placeholder="Your full name"></div>
   <div class="two"><div class="fld"><label for="cMail">Email</label><input id="cMail" type="email" autocomplete="email" placeholder="name@example.com"></div>
   <div class="fld"><label for="cTel">Phone</label><input id="cTel" type="tel" autocomplete="tel" placeholder="09 00 00 00 00"></div></div>
   <div class="fld"><label for="cAddr">Delivery address</label><input id="cAddr" autocomplete="street-address" placeholder="Area, street, city"></div>
   <div class="lbl" style="margin:14px 0 4px">Pay with</div>
   <div class="pay" id="pay">${[["Telebirr","Mobile money","tb","T"],["CBE Birr","Mobile banking","cb","C"],["Mastercard","Debit or credit card","mc",""]].map(m=>`<button class="po ${method===m[0]?"on":""}" data-m="${m[0]}"><span class="mk ${m[2]}">${m[3]}</span><span><b>${m[0]}</b><small>${m[1]}</small></span><span class="rd"></span></button>`).join("")}</div>
   <div class="cardbox ${method==="Mastercard"?"show":""}" id="cardbox"><div class="fld"><label for="cNum">Card number</label><input id="cNum" inputmode="numeric" maxlength="19" placeholder="4242 4242 4242 4242" autocomplete="off"></div>
   <div class="two"><div class="fld"><label for="cExp">Expiry</label><input id="cExp" inputmode="numeric" maxlength="5" placeholder="MM/YY" autocomplete="off"></div><div class="fld"><label for="cCvc">Security code</label><input id="cCvc" inputmode="numeric" maxlength="4" placeholder="CVC" autocomplete="off"></div></div>
   <p class="demo">Demo only. Do not type a real card number.</p></div>
   <div style="display:flex;gap:10px;flex-wrap:wrap;margin-top:10px"><button class="btn primary" id="payOk" style="flex:1;justify-content:center">Pay ${usd(t)}</button><button class="btn line" id="payNo">Test a failed payment</button></div></section>
  <aside class="sum"><h3>Your order · ${n} ${n===1?"item":"items"}</h3>
   ${bag.map(x=>`<div class="si"><div class="t"><img src="${x.img}" alt=""><i style="background:${x.hex}"></i></div><div><b>${esc(x.name)}</b><small>${x.color} · ${x.ed} · Qty ${x.qty}</small></div><b>${usd(x.price*x.qty)}</b></div>`).join("")}
   <hr><div class="tl"><span>Subtotal</span><span>${usd(t)}</span></div><div class="tl"><span>Delivery</span><span>Free in this demo</span></div><div class="tl g"><span>Total</span><span>${usd(t)}</span></div></aside>`;
  open("lCheck");
}
function fmtCard(v){return v.replace(/\D/g,"").slice(0,16).replace(/(.{4})/g,"$1 ").trim()}
function fmtExp(v){v=v.replace(/\D/g,"").slice(0,4);return v.length>2?v.slice(0,2)+"/"+v.slice(2):v}

/* Netflix-style payment moment: full screen, progress ring, honest steps */
function runPayment(ok){
  if(busy)return;
  const name=$("cName2").value.trim(),mail=$("cMail").value.trim(),addr=$("cAddr").value.trim();
  if(ok){
    if(!name||!mail||!addr)return toast("Fill in your name, email and address first");
    if(!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(mail))return toast("That email does not look right");
    if(method==="Mastercard"){
      if($("cNum").value.replace(/\D/g,"").length<13)return toast("Enter the card number");
      if(!/^\d\d\/\d\d$/.test($("cExp").value))return toast("Enter expiry as MM/YY");
      if($("cCvc").value.length<3)return toast("Enter the security code");
    }
  }
  busy=true;
  const total=tot(),ref="ET-"+Math.random().toString(36).slice(2,8).toUpperCase(),used=method;
  const steps=method==="Mastercard"?["Securing your connection","Contacting your bank","Confirming the payment"]:[`Opening ${method}`,"Waiting for your approval","Confirming the payment"];
  close("lCheck");
  const pr=$("proc"),inn=$("procIn");pr.classList.add("open");document.body.style.overflow="hidden";
  inn.innerHTML=`<div class="loader"><svg viewBox="0 0 120 120"><circle class="tr" cx="60" cy="60" r="54"/><circle class="pg" id="pg" cx="60" cy="60" r="54"/></svg><div class="mid" id="pct">0%</div></div>
   <h3 id="pt">${steps[0]}</h3><p id="ps">Please keep this screen open</p><div class="steps">${steps.map((_,i)=>`<i class="${i===0?"on":""}"></i>`).join("")}</div>`;
  const pg=$("pg"),C=339.3;let p=0,stop=ok?100:62;
  const sub=["Please keep this screen open","This only takes a moment","Almost there"];
  const tick=setInterval(()=>{
    p+=REDUCE?12:(Math.random()*5+2.2);
    if(p>=stop)p=stop;
    pg.style.strokeDashoffset=C*(1-p/100);$("pct").textContent=Math.round(p)+"%";
    const si=p<34?0:p<68?1:2;
    $("pt").textContent=steps[si];$("ps").textContent=sub[si];
    $$(".steps i").forEach((d,i)=>d.classList.toggle("on",i<=si));
    if(p>=stop){clearInterval(tick);setTimeout(()=>finishPay(ok,{name,total,ref,used}),ok?450:650)}
  },110);
}
function finishPay(ok,d){
  const inn=$("procIn");
  if(ok){
    inn.innerHTML=`<div class="mark ok">✓</div><h3>Payment received</h3><p>Thank you, ${esc(d.name.split(" ")[0])}. Your order is confirmed.</p>
     <div class="rcpt"><div><span>Reference</span><b>${d.ref}</b></div><div><span>Paid with</span><b>${d.used}</b></div><div><span>Total</span><b>${usd(d.total)}</b></div></div>
     <button class="btn white" id="payDone">Back to the store</button>`;
    bag=[];drawBag();
  }else{
    inn.innerHTML=`<div class="mark bad">!</div><h3>Payment did not go through</h3><p>Nothing was charged. Your bag is still saved.</p>
     <div style="display:flex;gap:10px;flex-wrap:wrap;justify-content:center"><button class="btn white" id="payRetry">Try again</button><button class="btn outline-w" id="payDone">Back to the store</button></div>`;
  }
  busy=false;
}
function endPay(reopen){
  $("proc").classList.remove("open");document.body.style.overflow="";
  if(reopen)openCheckout();else toast("Thanks for visiting Easy Tech");
}