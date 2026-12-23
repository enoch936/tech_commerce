/* ============ HERO: scroll-driven laptop ============ */
const stageTrack=$("stageTrack"),rig=$("rig"),laptop=$("laptop"),lid=$("lid"),deck=$("deck"),shadow=$("shadow");
const c1=$("copy1"),c2=$("copy2"),c3=$("copy3"),hint=$("hint"),slides=$$(".slide");
const heroTurnTag=$("heroTurnTag");
const heroSideImage=$("heroSideImage");
const wordmark=$("easytechWordmark"),wordLetters=wordmark ? $$("span",wordmark) : [];
let lastSlide=0;
function heroFrame(){
  const r=stageTrack.getBoundingClientRect(),h=r.height-innerHeight;
  const t=clamp(-r.top/h);                       /* 0 → 1 across the hero */
  if(heroSideImage&&rig){
    const stage=$("stage"),stageTop=stage?stage.getBoundingClientRect().top:0;
    const pc=rig.getBoundingClientRect();
    const target=(pc.top+pc.height/2)-(stageTop+64+heroSideImage.offsetHeight/2);
    const align=ease(seg(t,.14,.42));
    const descend=ease(seg(t,.42,1));
    const endOffset=innerHeight-heroSideImage.offsetHeight-stageTop-64;
    const offset=t<.42?target*align:target+descend*(endOffset-target);
    heroSideImage.style.setProperty("--hero-image-offset",`${offset}px`);
    const white=ease(seg(t,.34,.42))*(1-ease(seg(t,.42,.56)));
    heroSideImage.style.setProperty("--hero-image-white",String(white));
  }
  /* beat 1: headline up, laptop closed & small, 0-.16 */
  const a=ease(seg(t,0,.16));
  if(c1){c1.style.opacity=1-a;c1.style.transform=`translateY(${-a*60}px) scale(${1-a*.05})`}
  if(wordmark){
    const intro=ease(seg(t,0,.34));
    const turn=ease(seg(t,.42,.8));
    const out=ease(seg(t,.84,1));
    // The title follows the laptop timeline, but counter-rotates to remain billboard upright.
    wordmark.style.transform=`translate(-50%,-50%) translateY(${lerp(34,-4,intro)+Math.sin(turn*Math.PI)*-20-out*60}px) scale(${lerp(.62,1,intro)*lerp(1,.9,out)}) rotateX(${lerp(0,-Math.sin(turn*Math.PI)*4,turn)}deg) rotateY(${-Math.sin(turn*Math.PI)*0}deg)`;
    wordmark.style.opacity=1-out;
    wordLetters.forEach((letter,index)=>{
      if(REDUCE){letter.style.opacity="1";letter.style.transform="none";return}
      const delay=index*(.09);
      const letterIntro=ease(seg(t,0,.34));
      const stagger=ease(seg(t,delay,delay+.12));
      letter.style.opacity=1;
      letter.style.transform=`translateY(${lerp(10,0,stagger)}px)`;
    });
  }
  if(heroTurnTag){
    const tagIn=ease(seg(t,.44,.58))*(1-ease(seg(t,.72,.84)));
    heroTurnTag.style.opacity=tagIn;
    heroTurnTag.style.transform=`translate(-50%,${(1-tagIn)*12}px)`;
  }
  /* beat 2: lid opens, laptop rises, .12-.4 */
  const open=ease(seg(t,.12,.42));
  /* beat 3: turns round, floats, .42-.78 */
  const turn=ease(seg(t,.42,.8));
  /* beat 4: settles & fades out, .8-1 */
  const out=ease(seg(t,.84,1));
  lid.style.transform=`rotateX(${lerp(-90,-4,open)}deg)`;
  deck.style.transform=`rotateX(${lerp(88,70,open)}deg)`;
  const yaw=lerp(0,360,turn),pitch=lerp(8,-12,Math.sin(turn*Math.PI))+lerp(0,6,open);
  laptop.style.transform=`rotateX(${pitch}deg) rotateY(${yaw}deg)`;
  const sc=lerp(.62,1,ease(seg(t,0,.34)))*lerp(1,.9,out);
  const rise=lerp(70,-4,ease(seg(t,0.05,.4)))+Math.sin(turn*Math.PI)*-26-out*80;
  rig.style.transform=`translate(-50%,-50%) translateY(${rise}px) scale(${sc})`;
  rig.style.opacity=1-out;
  shadow.style.opacity=lerp(.2,1,open)*(1-Math.sin(turn*Math.PI)*.5);
  shadow.style.transform=`scaleX(${lerp(.7,1,open)-Math.sin(turn*Math.PI)*.15})`;
  /* copy for beats 2 & 3 */
  const in2=ease(seg(t,.14,.26))*(1-ease(seg(t,.4,.5)));
  if(c2){c2.style.opacity=in2;c2.style.transform=`translateY(${(1-in2)*30}px)`;c2.style.alignItems="start";c2.style.paddingTop="13vh"}
  const in3=ease(seg(t,.56,.68))*(1-ease(seg(t,.8,.9)));
  if(c3){c3.style.opacity=in3;c3.style.transform=`translateY(${(1-in3)*30}px)`;c3.style.alignItems="start";c3.style.paddingTop="12vh"}
  /* floating spec tags appear while it's open and facing front */
  $("tagA").classList.toggle("show",t>.34&&t<.5);
  $("tagB").classList.toggle("show",t>.36&&t<.5);
  $("tagC").classList.toggle("show",t>.38&&t<.5);
  /* the screen changes picture as it turns */
  const si=t<.5?0:t<.66?1:2;
  if(si!==lastSlide){slides.forEach((s,i)=>s.classList.toggle("on",i===si));lastSlide=si}
  hint.style.opacity=t<.03?1:0;
}