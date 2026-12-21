/* =====================================================================
   REAL 3D LAPTOP (three.js)
   To use your own model, put a .glb file next to this page and set:
       const MODEL_URL = "laptop.glb";
   The model should have the screen lid as a separate object named "Lid"
   (or "Screen"). If there is no such part, it will still rotate fine.
   ===================================================================== */
const MODEL_URL = "";   // e.g. "laptop.glb". Leave empty to use the built-in laptop.

import * as THREE from "three";
import { RoomEnvironment } from "three/addons/environments/RoomEnvironment.js";
import { GLTFLoader } from "three/addons/loaders/GLTFLoader.js";

const canvas=document.getElementById("gl");
let renderer;
try{
  renderer=new THREE.WebGLRenderer({canvas,antialias:true,alpha:true,powerPreference:"high-performance"});
}catch(e){ renderer=null }
if(renderer){
  document.documentElement.classList.add("has-gl");
  renderer.setPixelRatio(Math.min(devicePixelRatio,2));
  renderer.outputColorSpace=THREE.SRGBColorSpace;
  renderer.toneMapping=THREE.ACESFilmicToneMapping;
  renderer.toneMappingExposure=1.05;
  renderer.shadowMap.enabled=true;
  renderer.shadowMap.type=THREE.PCFSoftShadowMap;

  const scene=new THREE.Scene();
  const pm=new THREE.PMREMGenerator(renderer);
  scene.environment=pm.fromScene(new RoomEnvironment(),0.04).texture;

  const cam=new THREE.PerspectiveCamera(32,1,0.1,100);
  cam.position.set(0,1.1,6.4);cam.lookAt(0,0.25,0);

  const key=new THREE.DirectionalLight(0xffffff,2.2);key.position.set(3,5,4);key.castShadow=true;
  key.shadow.mapSize.set(1024,1024);key.shadow.camera.left=-4;key.shadow.camera.right=4;key.shadow.camera.top=4;key.shadow.camera.bottom=-4;key.shadow.radius=6;
  scene.add(key);
  const rim=new THREE.DirectionalLight(0x7aa2ff,1.4);rim.position.set(-4,2,-3);scene.add(rim);

  const root=new THREE.Group();scene.add(root);
  const hinge=new THREE.Group();          // rotates the lid open/closed
  const body=new THREE.Group();
  root.add(body);root.add(hinge);

  /* screen texture: a canvas we draw on, so the picture on the screen changes */
  const sc=document.createElement("canvas");sc.width=1280;sc.height=800;
  const sx=sc.getContext("2d");
  const screenTex=new THREE.CanvasTexture(sc);screenTex.colorSpace=THREE.SRGBColorSpace;screenTex.anisotropy=8;
  const shots=[
    {t:"Work, without limits",s:"Easy Tech Workspace",a:"#2f6bff",b:"#0b1020"},
    {t:"Built to play",s:"Easy Tech Gaming",a:"#e11d48",b:"#14070b"},
    {t:"Made to create",s:"Easy Tech Studio",a:"#8b5cf6",b:"#0d0818"}
  ];
  let shotIdx=-1;
  function drawScreen(i,time){
    const d=shots[i];
    const g=sx.createLinearGradient(0,0,1280,800);g.addColorStop(0,d.a);g.addColorStop(.55,d.b);g.addColorStop(1,"#000");
    sx.fillStyle=g;sx.fillRect(0,0,1280,800);
    // soft moving light blobs
    for(let k=0;k<3;k++){
      const x=640+Math.cos(time*.0007+k*2.1)*380,y=400+Math.sin(time*.0009+k*1.7)*220;
      const r=sx.createRadialGradient(x,y,0,x,y,300);r.addColorStop(0,d.a+"88");r.addColorStop(1,"#0000");
      sx.fillStyle=r;sx.fillRect(0,0,1280,800);
    }
    // menu bar + dock to feel like a real desktop
    sx.fillStyle="#ffffff22";sx.fillRect(0,0,1280,34);
    sx.fillStyle="#fff";sx.beginPath();sx.arc(24,17,7,0,7);sx.fill();
    sx.font="600 15px Inter Tight, sans-serif";sx.fillText("Easy Tech",44,22);
    sx.fillStyle="#ffffff2a";const dw=330;sx.beginPath();sx.roundRect(640-dw/2,712,dw,70,22);sx.fill();
    for(let k=0;k<5;k++){sx.fillStyle=["#ffffffcc","#ffffff99","#ffffffcc","#ffffff99","#ffffffcc"][k];sx.beginPath();sx.roundRect(640-dw/2+18+k*61,726,46,46,12);sx.fill()}
    sx.fillStyle="#fff";sx.textAlign="center";
    sx.font="800 76px Inter Tight, sans-serif";sx.fillText(d.t,640,370);
    sx.font="500 28px Instrument Sans, sans-serif";sx.fillStyle="#ffffffb3";sx.fillText(d.s,640,424);
    sx.textAlign="start";
    screenTex.needsUpdate=true;
  }

  function aluminium(color){return new THREE.MeshStandardMaterial({color,metalness:.92,roughness:.32,envMapIntensity:1.2})}
  let bodyColor=new THREE.Color("#c9cbd2");
  const matAl=aluminium(bodyColor);
  const matDark=new THREE.MeshStandardMaterial({color:"#0b0b0e",metalness:.3,roughness:.5});
  const matKey=new THREE.MeshStandardMaterial({color:"#17171b",metalness:.2,roughness:.55});
  const matScreen=new THREE.MeshBasicMaterial({map:screenTex,toneMapped:false});

  function rbox(w,h,d,r){
    const s=new THREE.Shape(),x=-w/2,y=-d/2;
    s.moveTo(x+r,y);s.lineTo(x+w-r,y);s.quadraticCurveTo(x+w,y,x+w,y+r);
    s.lineTo(x+w,y+d-r);s.quadraticCurveTo(x+w,y+d,x+w-r,y+d);
    s.lineTo(x+r,y+d);s.quadraticCurveTo(x,y+d,x,y+d-r);
    s.lineTo(x,y+r);s.quadraticCurveTo(x,y,x+r,y);
    const g=new THREE.ExtrudeGeometry(s,{depth:h,bevelEnabled:true,bevelThickness:.012,bevelSize:.012,bevelSegments:4,curveSegments:10});
    g.rotateX(-Math.PI/2);g.translate(0,0,0);return g;
  }

  function buildDefault(){
    const W=3.2,D=2.15,H=.09;
    // base
    const base=new THREE.Mesh(rbox(W,H,D,.12),matAl);base.castShadow=base.receiveShadow=true;body.add(base);
    // keyboard well + keys
    const well=new THREE.Mesh(new THREE.BoxGeometry(W*.86,.01,D*.42),matDark);well.position.set(0,H+.002,-D*.12);body.add(well);
    const kg=new THREE.BoxGeometry(.17,.03,.17);
    const rows=5,cols=14,inst=new THREE.InstancedMesh(kg,matKey,rows*cols);
    const m=new THREE.Matrix4();let n=0;
    for(let r=0;r<rows;r++)for(let c=0;c<cols;c++){
      m.makeTranslation(-W*.4+c*(W*.8/(cols-1)),H+.025,-D*.3+r*.19*.98);inst.setMatrixAt(n++,m);
    }
    inst.castShadow=true;body.add(inst);
    // trackpad
    const pad=new THREE.Mesh(new THREE.BoxGeometry(W*.34,.006,D*.24),new THREE.MeshStandardMaterial({color:"#b9bbc3",metalness:.8,roughness:.25}));
    pad.position.set(0,H+.004,D*.30);body.add(pad);
    // lid group pivots on the back edge of the base
    hinge.position.set(0,H,-D/2+.02);
    const lidShell=new THREE.Mesh(rbox(W,.07,D*.96,.12),matAl);
    lidShell.rotation.x=Math.PI/2;lidShell.position.set(0,.0,D*.48);lidShell.castShadow=true;
    const lidWrap=new THREE.Group();lidWrap.add(lidShell);
    // bezel + screen on the inner face
    const bez=new THREE.Mesh(new THREE.PlaneGeometry(W*.965,D*.9),new THREE.MeshStandardMaterial({color:"#050507",roughness:.6}));
    bez.position.set(0,.0,D*.48);bez.rotation.x=0;
    const scr=new THREE.Mesh(new THREE.PlaneGeometry(W*.92,D*.9*.9*(800/1280)*(W*.92)/(D*.9*.9*(800/1280))*0+W*.92*(800/1280)),matScreen);
    // Build the lid so its screen faces +Z when the lid is "standing up"
    lidWrap.remove(lidShell);
    const shell=new THREE.Mesh(rbox(W,.07,D*.96,.12),matAl);shell.castShadow=true;
    // the lid is a thin slab standing up: rotate so thickness is along Z
    shell.rotation.x=Math.PI/2;shell.position.set(0,D*.48,-.035);
    const face=new THREE.Mesh(new THREE.PlaneGeometry(W*.965,D*.93),new THREE.MeshStandardMaterial({color:"#060608",roughness:.55}));
    face.position.set(0,D*.48,.0);
    const sw=W*.9,sh=sw*(800/1280);
    const screen=new THREE.Mesh(new THREE.PlaneGeometry(sw,sh),matScreen);screen.position.set(0,D*.48,.002);
    const logo=new THREE.Mesh(new THREE.CircleGeometry(.16,40),new THREE.MeshStandardMaterial({color:"#fff",metalness:1,roughness:.15,envMapIntensity:2}));
    logo.position.set(0,D*.48,-.072);logo.rotation.y=Math.PI;
    hinge.add(shell,face,screen,logo);
    hinge.userData.screen=screen;
  }

  function useModel(gltf){
    const m=gltf.scene;
    const box=new THREE.Box3().setFromObject(m),size=box.getSize(new THREE.Vector3()),ctr=box.getCenter(new THREE.Vector3());
    const k=3.4/Math.max(size.x,size.z||size.x);m.scale.setScalar(k);
    m.position.sub(ctr.multiplyScalar(k));m.position.y+=size.y*k*.5;
    m.traverse(o=>{if(o.isMesh){o.castShadow=o.receiveShadow=true}});
    // find a lid to animate
    let lid=null;m.traverse(o=>{if(!lid&&/lid|screen|display/i.test(o.name))lid=o});
    body.add(m);
    if(lid){hinge.userData.custom=lid;hinge.userData.base=lid.rotation.x}
    hinge.userData.model=true;
  }

  if(MODEL_URL){
    new GLTFLoader().load(MODEL_URL,useModel,undefined,()=>{console.warn("Model failed to load, using built-in laptop");buildDefault()});
  }else buildDefault();

  // floor shadow
  const floor=new THREE.Mesh(new THREE.PlaneGeometry(14,14),new THREE.ShadowMaterial({opacity:.22}));
  floor.rotation.x=-Math.PI/2;floor.position.y=-.012;floor.receiveShadow=true;root.add(floor);

  function size(){
    const w=canvas.clientWidth,h=canvas.clientHeight;if(!w||!h)return;
    renderer.setSize(w,h,false);cam.aspect=w/h;
    cam.position.z=w/h<1?9.2:6.4;               /* pull back on tall phone screens */
    cam.updateProjectionMatrix();
  }
  addEventListener("resize",size);

  /* read the same scroll progress as the page and draw */
  const clamp=(v,a=0,b=1)=>Math.min(b,Math.max(a,v)),lerp=(a,b,t)=>a+(b-a)*t;
  const ease=t=>t<.5?4*t*t*t:1-Math.pow(-2*t+2,3)/2,seg=(t,a,b)=>clamp((t-a)/(b-a));
  const track=document.getElementById("stageTrack");
  const REDUCE=matchMedia("(prefers-reduced-motion: reduce)").matches;
  let smooth=0,tgt=0,visible=true;
  new IntersectionObserver(e=>visible=e[0].isIntersecting).observe(track);

  function frame(now){
    requestAnimationFrame(frame);
    if(!visible)return;
    const r=track.getBoundingClientRect(),h=r.height-innerHeight;
    tgt=clamp(-r.top/h);
    smooth+=(tgt-smooth)*(REDUCE?1:.12);               /* a little inertia = feels premium */
    const t=smooth;
    const open=ease(seg(t,.12,.42)),turn=ease(seg(t,.42,.8)),out=ease(seg(t,.84,1));
    const intro=ease(seg(t,0,.34));

    // lid: closed = flat on the base (-90deg from upright), open = a little past upright
    const lidAngle=lerp(-Math.PI/2+.02,-.2,open);
    if(hinge.userData.custom){hinge.userData.custom.rotation.x=hinge.userData.base+lidAngle+Math.PI/2}
    else hinge.rotation.x=lidAngle;

    root.rotation.y=lerp(-.35,Math.PI*2-.35,turn)+(1-intro)*0;
    root.rotation.x=lerp(.18,-.06,open)+Math.sin(turn*Math.PI)*.12;
    root.position.y=lerp(-.55,-.15,intro)+Math.sin(turn*Math.PI)*.22-out*.6;
    const s=lerp(.74,1.02,intro)*lerp(1,.9,out);root.scale.setScalar(s);
    canvas.style.opacity=1-out;
    rim.intensity=lerp(.8,2.2,Math.sin(turn*Math.PI));

    // swap what the screen shows as it spins
    const si=t<.5?0:t<.66?1:2;
    if(si!==shotIdx){shotIdx=si}
    drawScreen(shotIdx,now);
    renderer.render(scene,cam);
  }
  size();requestAnimationFrame(frame);
}