/* ============ one rAF-throttled scroll loop ============ */
let tick=false;
function onScroll(){if(tick)return;tick=true;requestAnimationFrame(()=>{heroFrame();fleetFrame();barTone();tick=false})}
addEventListener("scroll",onScroll,{passive:true});addEventListener("resize",onScroll);

/* ============ reveal on scroll ============ */
const io=new IntersectionObserver(es=>es.forEach(e=>{if(e.isIntersecting){e.target.classList.add("in");io.unobserve(e.target)}}),{threshold:.14,rootMargin:"0px 0px -6% 0px"});
$$(".rv,.rvl,.rvr").forEach((el,i)=>{el.style.transitionDelay=(el.classList.contains("cell")||el.classList.contains("svc-card"))?(i%3)*90+"ms":"0ms";io.observe(el)});
/* ============ start ============ */
buildFleet();renderCats();render();drawBag();onScroll();
if(REDUCE){heroFrame()}