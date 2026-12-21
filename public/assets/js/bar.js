/* ============ top bar tone ============ */
function barTone(){
  const bar=$("bar"),y=scrollY,fl=$("fleet").getBoundingClientRect(),hero=stageTrack.getBoundingClientRect();
  const overFleet=fl.top<56&&fl.bottom>56;
  bar.classList.toggle("dark",overFleet);
  bar.classList.toggle("solid",!overFleet&&y>20);
}