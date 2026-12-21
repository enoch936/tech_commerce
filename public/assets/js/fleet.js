/* ============ FLEET: pinned, cards fly in from alternating sides ============ */
const fView=$("fView"),fTrack=$("fleetTrack"),fPin=$("fleetPin");
let fIdx=-1,fCol=[0,0,0];
function buildFleet(){
  fView.innerHTML=FLEET.map((f,i)=>`<div class="fl" data-i="${i}" style="--c:${f.hue}"><div class="body"><div class="glow"></div>
   <div class="scr"><div class="in"><img src="https://images.unsplash.com/${f.img}?auto=format&fit=crop&w=1000&q=80" alt=""></div></div><div class="base"></div></div>
   <div class="lab">${esc(P.find(p=>p.id===f.pid).name)}<small>${f.k}</small></div></div>`).join("");
  $("fDots").innerHTML=FLEET.map(()=>`<i><b></b></i>`).join("");
}
function setFleetText(i){
  const f=FLEET[i],p=P.find(x=>x.id===f.pid);
  $("fK").innerHTML=`<i style="--c:${f.hue}"></i><span>${f.k}</span>`;
  $("fH").innerHTML=f.h;$("fP").textContent=f.p;
  $("fSw").innerHTML=f.cols.map((c,ci)=>`<button class="sw ${ci===fCol[i]?"on":""}" style="background:${c[1]}" data-fc="${ci}" aria-label="${c[0]}" title="${c[0]}"></button>`).join("");
  $("fPr").innerHTML=`${usd(p.price)} <s>${usd(p.old)}</s>`;
  fPin.style.setProperty("--hue",f.hue+"33");fPin.style.setProperty("--c",f.hue);
  paintFleetColor(i);
}
function paintFleetColor(i){
  const el=fView.children[i];if(!el)return;
  const hex=FLEET[i].cols[fCol[i]][1];
  el.querySelector(".base").style.background=`linear-gradient(${hex},${shade(hex,-.28)})`;
  el.querySelector(".scr").style.boxShadow=`0 0 0 2px ${shade(hex,-.1)} inset,0 50px 90px -30px ${FLEET[i].hue}`;
  el.querySelector(".scr").style.background=shade(hex,-.62);
}
function shade(hex,amt){let n=parseInt(hex.slice(1),16),r=n>>16,g=n>>8&255,b=n&255;const f=v=>Math.round(clamp(amt<0?v*(1+amt):v+(255-v)*amt,0,255));return`rgb(${f(r)},${f(g)},${f(b)})`}
function fleetFrame(){
  const r=fTrack.getBoundingClientRect(),h=r.height-innerHeight;
  const t=clamp(-r.top/h),n=FLEET.length,x=t*n,i=Math.min(n-1,Math.floor(x)),local=x-i;
  if(i!==fIdx){fIdx=i;setFleetText(i)}
  $$(".dots i b",fPin).forEach((b,k)=>b.style.transform=`scaleX(${k<i?1:k===i?local:0})`);
  FLEET.forEach((f,k)=>{
    const el=fView.children[k];if(!el)return;
    const dir=k%2===0?-1:1;                    /* alternate sides */
    let enter=0,leave=0;
    if(k===i){enter=ease(seg(local,0,.32));leave=ease(seg(local,.8,1))*(k<n-1?1:0)}
    else if(k>i){enter=0}else{leave=1}
    if(k===0&&i===0)enter=ease(seg(t*n,0,.32));
    const vis=k===i?1:0;
    const x=(1-enter)*dir*120 + leave*-dir*120;
    const ry=(1-enter)*dir*-70 + leave*dir*70 + Math.sin(local*Math.PI*2)*(k===i?10:0);
    const rx=(k===i?Math.sin(local*Math.PI)*-8:0);
    const y=(k===i?Math.sin(local*Math.PI)*-18:0);
    el.style.opacity=k===i?clamp(enter*(1-leave)):0;
    el.style.transform=`translate3d(${x}%,${y}px,0) rotateY(${ry}deg) rotateX(${rx}deg) scale(${lerp(.82,1,enter)*lerp(1,.9,leave)})`;
    el.style.pointerEvents=k===i?"auto":"none";
  });
}