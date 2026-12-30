// Architect's scale models. One description of a house gives the drawing, the
// timber frame, the finished model and the model at night, from one camera.
import {T,RB,M,V,add,cyl,box,area,tube,cove,random,at} from '/engine.js';
const C={paper:0xdcdad4,ink:0x1b1a18,orange:0xe4501b,conc:0xb9b6ae,card:0xf1eee7,ply:0xd9bd92,plyd:0xbf9a68,pine:0xe2c08e,dark:0x2b2a28,water:0x5fa9a6};
const mats=()=>({conc:M(C.conc,.85),card:M(C.card,.8),ply:M(C.ply,.75),edge:M(C.plyd,.8),pine:M(C.pine,.65),dark:M(C.dark,.55),orange:M(C.orange,.5),clad:[M(0xb47a48,.7),M(0xa86d3d,.7),M(0xc08a57,.7),M(0x9d6537,.7)],black:[M(0x2e2c29,.7),M(0x383632,.7),M(0x26241f,.7)],white:[M(0xefece5,.8)],brick:[M(0xb77f63,.9),M(0xa96f54,.9),M(0xc28d70,.9),M(0x9f674e,.9)],glass:M(0xdfeef0,.04,0,{transmission:1,thickness:.02,ior:1.12,transparent:true}),floor:M(0xd8b98d,.6),water:M(C.water,.06,0,{clearcoat:1}),pool:new T.MeshStandardMaterial({color:0x3f8f94,roughness:.1,emissive:0x2f9aa0,emissiveIntensity:.55}),leaf:[M(0x8d9a6c,.95),M(0x77865a,.95),M(0xa3ad82,.95)],stick:M(0x6d5338,.8)});

/** Everything about one model: parts are kept or dropped by stage. */
function model(stage){
 const s=new T.Scene(),m=mats(),R=random(97),g=new T.Group();s.add(g);const night=stage==='night',frame=stage==='frame',shell=!frame;
 const h={s,g,m,R,stage,night};
 h.box=(a,b,mt,bv)=>box(g,a,b,mt,bv);
 // Wall along x or z. holes: [from, to, bottom, top, mullions].
 h.wall=(ax,at0,from,to,y0,y1,holes=[],skin='card',{board=.085,th=.09,glass=true,out=1}={})=>{
  const P=(u,y,d)=>ax==='x'?[u,y,at0+d]:[at0+d,y,u];
  holes=holes.slice().sort((a,b)=>a[0]-b[0]);
  if(frame){const st=.035;const S=(u0,u1,a,b)=>box(g,P(u0,a,-th*.45),P(u1,b,th*.45),m.pine,.004);
   S(from,to,y0,y0+st);S(from,to,y1-st,y1);for(let u=from;u<=to-st+.001;u+=.19){const k=holes.find(o=>u+st>o[0]&&u<o[1]);if(!k)S(u,u+st,y0+st,y1-st);else{if(k[2]>y0+.05)S(u,u+st,y0+st,k[2]);if(k[3]<y1-.05)S(u,u+st,k[3],y1-st)}}
   for(const k of holes){for(const u of [k[0]-st,k[1]])S(u,u+st,y0+st,y1-st);S(k[0],k[1],k[3]-st,k[3]+st*.6);if(k[2]>y0+.05)S(k[0],k[1],k[2]-st,k[2])}return}
  const fill=(u0,u1,a,b)=>{if(u1-u0<.004||b-a<.004)return;const col=Array.isArray(m[skin])?m[skin]:null;
   if(!col||skin==='white'){box(g,P(u0,a,-th/2),P(u1,b,th/2),col?col[0]:m[skin],.006);return}
   box(g,P(u0,a,-th/2),P(u1,b,th/2-.02),m.dark,0).userData.noline=1;
   if(skin==='brick'){const c=.075,n=Math.max(1,Math.round((b-a)/c)),q=(b-a)/n;for(let i=0;i<n;i++){let x=u0-(Math.round((a+i*q)/c)%2)*.11;while(x<u1){const p0=Math.max(u0,x),p1=Math.min(u1,x+.212);if(p1-p0>.01)box(g,P(p0+.003,a+i*q+.004,-th/2-(out>0?0:.012)),P(p1-.003,a+(i+1)*q-.004,th/2+(out>0?.012:0)),col[Math.floor(R()*col.length)],.003);x+=.22}}return}
   const n=Math.max(1,Math.round((u1-u0)/board)),w=(u1-u0)/n;for(let i=0;i<n;i++)box(g,P(u0+i*w+.004,a,out>0?th/2-.02:-th/2-.012),P(u0+(i+1)*w-.004,b,out>0?th/2+.012:-th/2+.02),col[Math.floor(R()*col.length)],.004)};
  let u=from;for(const k of holes){fill(u,k[0],y0,y1);fill(k[0],k[1],y0,k[2]);fill(k[0],k[1],k[3],y1);u=k[1];
   const f=.028;const F=(u0,u1,a,b,d=.035)=>box(g,P(u0,a,-d),P(u1,b,d),m.dark,.003);F(k[0],k[1],k[2],k[2]+f);F(k[0],k[1],k[3]-f,k[3]);F(k[0],k[0]+f,k[2],k[3]);F(k[1]-f,k[1],k[2],k[3]);const n=k[4]||0;for(let i=1;i<=n;i++){const c=k[0]+(k[1]-k[0])*i/(n+1);F(c-f/2,c+f/2,k[2],k[3])}
   if(glass&&!night)box(g,P(k[0]+f,k[2]+f,-.004),P(k[1]-f,k[3]-f,.004),m.glass,0).userData.noline=1}
  fill(u,to,y0,y1)};
 h.slab=(a,b,mt=m.card)=>{if(!frame)return box(g,a,b,mt,.01);const y=(a[1]+b[1])/2,x0=Math.min(a[0],b[0]),x1=Math.max(a[0],b[0]),z0=Math.min(a[2],b[2]),z1=Math.max(a[2],b[2]);for(let x=x0;x<x1;x+=.24)box(g,[x,y-.05,z0],[x+.035,y+.05,z1],m.pine,.004);for(const z of [z0,z1-.045])box(g,[x0,y-.055,z],[x1,y+.055,z+.045],m.pine,.004)};
 /** Stacked plywood contours. edge(i,x) = where layer i ends towards you. */
 h.land=(x0,x1,zb,n,edge,t=.14)=>{for(let i=0;i<n;i++){const sh=new T.Shape();sh.moveTo(x0,-zb);const K=60;let open=false;for(let k=0;k<=K;k++){const x=x0+(x1-x0)*k/K;sh.lineTo(x,-Math.max(zb+.02,edge(i,x)))}sh.lineTo(x1,-zb);sh.closePath();const q=add(g,new T.ExtrudeGeometry(sh,{depth:t-.006,bevelEnabled:false,curveSegments:8}),i%2?m.ply:m.edge,0,i*t-(n>99?0:0),0);q.rotation.x=-Math.PI/2;q.userData.crease=60}};
 h.tree=(x,y,z,k=1,kind=0)=>{const q=new T.Group();cyl(q,.018,.9,m.stick,0,.45,0,10);if(kind===1){for(let i=0;i<4;i++){const b=cyl(q,.3-.055*i,.36,m.leaf[i%3],0,.5+i*.24,0,24,.02);b.userData.crease=70}}else{const n=stage==='drawing'?1:46;for(let i=0;i<n;i++){const a=R()*6.28,b=Math.acos(2*R()-1),d=n===1?0:.3*Math.cbrt(R());const e=add(q,n===1?new T.SphereGeometry(.42,14,9):new T.IcosahedronGeometry(.09+.07*R(),1),m.leaf[i%3],Math.sin(b)*Math.cos(a)*d*1.1,1.02+Math.cos(b)*d*1.15,Math.sin(b)*Math.sin(a)*d*1.1);e.userData.crease=n===1?8:50;e.userData.lw=.6}}return at(g,q,x,y,z,k,R()*6)};
 h.person=(x,y,z,c=m.card)=>{const q=new T.Group();cyl(q,.05,.3,c,0,.15,0,stage==='drawing'?6:20,.035);add(q,new T.SphereGeometry(.04,20,14),c,0,.345,0);q.children.forEach(o=>o.userData.crease=80);return at(g,q,x,y,z)};
 h.lamp=(x,y,z,k=1,w=.5)=>{if(night){area(g,0xffb765,26*k,w,w,[x,y,z],[x,y-1,z]);const b=add(g,new T.SphereGeometry(.05,20,14),new T.MeshStandardMaterial({color:0xffd9a0,emissive:0xffb765,emissiveIntensity:2.5}),x,y-.09,z)}};
 h.stairs=(x0,x1,z,y,n,dz=-.1,dy=.1,mt=m.conc)=>{for(let i=0;i<n;i++)h.box([x0,y,z+i*dz],[x1,y+(i+1)*dy,z+(i+1)*dz],mt,.004)};
 h.rail=(pts,y,hh=.24)=>{if(frame)return;for(let i=0;i<pts.length-1;i++){const[a,b]=[pts[i],pts[i+1]],L=Math.hypot(b[0]-a[0],b[1]-a[1]),n=Math.round(L/.07);const q=new T.Group();box(q,[0,hh-.02,-.01],[L,hh,.01],m.dark,.003);for(let k=0;k<=n;k++)box(q,[k*L/n-.004,0,-.004],[k*L/n+.004,hh-.02,.004],m.dark,0);q.position.set(a[0],y,a[1]);q.rotation.y=-Math.atan2(b[1]-a[1],b[0]-a[0]);g.add(q)}};
 return h}

const shot=(h,o,bg=C.paper)=>{const st=h.stage;if(st==='drawing')return{scene:h.s,...o,lines:{paper:0xe6e4de,ink:0x1b1a18,width:1.6}};
 if(st==='night'){cove(h.s,0x4d5a68,-5.5);area(h.s,0x9fbfe6,4.2,8,6,[-7,8,6],[0,1,0]);return{scene:h.s,...o,sky:[0x7b93b5,0x39424e],env:.62,exposure:1.2,bounces:8}}
 cove(h.s,bg,-5.5);area(h.s,0xfff4e4,24,2.6,2.6,[-7.5,8.5,6.5],[0,.8,0]);area(h.s,0xffffff,1.6,9,6,[7,6,8],[0,1,0]);return{scene:h.s,...o,sky:[0xffffff,0xb5b3ad],env:.62,exposure:.98}};

// ---- The hillside house: concrete below, a timber box across the top.
function hillside(stage,o){const h=model(stage),{m}=h,cs=stage==='frame';
 h.land(-4.6,4.6,-3.1,8,(i,x)=>i<3?3.1-i*.42+.22*Math.sin(x*.8+i)+(i?.12*Math.sin(x*1.7+i*2):0)-(i?0:.0):(i===3?-1.95:-2.05-(i-3)*.17)+.1*Math.sin(x*1.1+i)+(x<-2.7?Math.min(1.9,(-2.7-x)*1.5):0)+(x>3.4?Math.min(1.1,(x-3.4)*1.1):0));
 const y=.42;h.box([-2.5,y,-1.9],[3.35,y+.07,1.75],m.conc);const f=y+.07;
 h.box([1.45,f-.005,.45],[3.1,f+.012,1.5],cs?m.ply:h.night?m.pool:m.water,0);for(const a of [[[1.38,.38],[3.17,.45]],[[1.38,1.5],[3.17,1.57]],[[1.38,.45],[1.45,1.5]],[[3.1,.45],[3.17,1.5]]])h.box([a[0][0],f,a[0][1]],[a[1][0],f+.03,a[1][1]],m.card,.004);
 const t=f+1.12;
 h.wall('x',.95,-2.2,1.05,f,t,[[-1.95,.05,f+.02,t-.12,3],[.35,.8,f+.02,t-.12]],'conc');h.wall('z',-2.2,-1.7,.95,f,t,[[-.9,.2,f+.35,t-.3]],'conc');h.wall('z',1.05,-1.7,.95,f,t,[[-.75,.55,f+.02,t-.12,1]],'conc');h.wall('x',-1.7,-2.2,1.05,f,t,[],'conc');
 h.slab([-2.32,t,-1.82],[1.17,t+.1,1.07],m.conc);const u=t+.1,v=u+1.06;
 h.wall('x',.42,-1.55,3.15,u,v,[[-1.2,-.35,u+.3,v-.14],[.35,2.0,u+.06,v-.14,2],[2.3,2.9,u+.06,v-.14]],'clad');h.wall('z',3.15,-1.5,.42,u,v,[[-1.1,.1,u+.06,v-.14,1]],'clad');h.wall('z',-1.55,-1.5,.42,u,v,[],'clad',{out:-1});h.wall('x',-1.5,-1.55,3.15,u,v,[],'clad',{out:-1});
 h.slab([1.17,t+.01,-1.6],[3.22,t+.1,.5],m.card);h.slab([-1.7,v,-1.62],[3.3,v+.09,.6],m.card);
 if(stage!=='frame'){h.box([-.9,v+.09,-1.0],[-.55,v+.42,-.65],m.dark);h.box([.6,v+.09,-1.15],[1.7,v+.14,-.35],m.dark)}
 cyl(h.g,.035,t-f,cs?m.pine:m.dark,2.98,(f+t)/2,.25,stage==='drawing'?6:24);cyl(h.g,.035,t-f,cs?m.pine:m.dark,2.98,(f+t)/2,-1.35,stage==='drawing'?6:24);
 h.rail([[-2.25,.5],[-2.25,1.0],[1.1,1.0],[1.1,.5]],u);h.stairs(-1.9,-1.0,2.6,.14,3,-.28,.11);
 if(stage!=='frame'&&stage!=='drawing'){h.box([-2.1,f,-1.6],[1,f+.01,.9],m.floor,0);h.box([-1.5,u,-1.45],[3.1,u+.01,.36],m.floor,0);h.box([-1.6,f,-.2],[-.7,f+.22,.15],m.orange,.03);h.box([-1.6,f+.2,-.3],[-.7,f+.4,-.2],m.orange,.03);h.box([.0,f+.3,-.9],[.9,f+.34,-.5],m.pine);h.box([1.0,u,-.9],[1.9,u+.2,.0],m.card,.03);h.box([1.9,u,-.9],[1.97,u+.4,.0],m.pine)}
 h.lamp(-1.2,t-.03,0,.9,.9);h.lamp(.4,t-.03,-.2,.7,.5);h.lamp(1.2,v-.03,-.3,.9,.8);h.lamp(2.6,v-.03,-.4,.7,.5);h.lamp(-.8,v-.03,-.4,.6,.4);
 h.tree(-3.6,.28,.9,1.25);h.tree(-3.2,.42,-.5,1.5);h.tree(-4.0,.8,-1.9,1.2);h.tree(4.05,.42,-.4,1.35);h.tree(3.9,.9,-2.3,1.5);h.tree(2.4,.98,-2.75,1.3);h.tree(-1.4,.98,-2.8,1.35);h.tree(3.75,.14,1.9,.85);
 h.person(.5,f,1.35,m.orange);h.person(-2.1,.28,1.9);
 return shot(h,o||{from:[5.8,4.9,10.1],to:[.05,1.95,-.05],fov:36})}

// A pitched roof with standing seams, and the gable ends under it.
const pitched=(h,x0,x1,z0,z1,y,rise,skin,roof,{over=.1,seam=.24,th=.06}={})=>{const{g,m}=h,zc=(z0+z1)/2,hw=(z1-z0)/2,L=Math.hypot(hw+over,rise*(hw+over)/hw),a=Math.atan2(rise,hw);
 for(const x of [x0,x1]){const sh=new T.Shape();sh.moveTo(-hw,0);sh.lineTo(hw,0);sh.lineTo(0,rise);sh.closePath();const q=add(g,new T.ExtrudeGeometry(sh,{depth:.09,bevelEnabled:false}),Array.isArray(m[skin])?m[skin][0]:m[skin],x-.045,y,zc);q.rotation.y=Math.PI/2}
 for(const k of [-1,1]){const q=new T.Group();box(q,[x0-over,0,0],[x1+over,th,L],roof,.006);for(let x=x0-over;x<=x1+over+.001;x+=seam)box(q,[x-.008,th,0],[x+.008,th+.03,L],roof,0);q.position.set(0,y+rise,zc);q.rotation.x=a;if(k<0){const w=new T.Group();w.position.copy(q.position);w.rotation.y=Math.PI;q.position.set(x0+x1?-(0):0,0,0);const f=new T.Group();f.position.x=x0+x1;f.rotation.y=0;w.position.x=x0+x1;w.add(q);g.add(w)}else g.add(q)}};
const plinth=(h,x,z,t=.22,mt)=>h.box([-x,0,-z],[x,t,z],mt||h.m.ply,.02);

// ---- The long barn: black boards, a metal roof and one big opening.
function barn(stage,o){const h=model(stage),{m,R}=h;plinth(h,4.7,2.5,.24);h.box([-4.7,.24,-2.5],[4.7,.27,2.5],M(0xa9ab86,1),0);const f=.33;h.box([-3.7,.26,-1.15],[3.6,f,1.9],m.conc,.01);
 const y=f+1.0;h.wall('x',.95,-3.5,3.3,f,y,[[-3.1,-2.5,f+.3,y-.2],[-2.1,-1.6,f+.02,y-.12],[-1.1,1.3,f+.02,y-.05,4],[1.9,2.9,f+.3,y-.2,1]],'black',{board:.1});h.wall('z',3.3,-.95,.95,f,y,[[-.65,.65,f+.02,y-.02,2]],'black',{board:.1});h.wall('z',-3.5,-.95,.95,f,y,[],'black',{out:-1});h.wall('x',-.95,-3.5,3.3,f,y,[],'black',{out:-1});
 const ro=M(0x4a4a47,.42,.55);pitched(h,-3.5,3.3,-.95,.95,y,.86,'black',ro);h.box([-2.0,y+.5,-.35],[-1.72,y+1.25,-.07],m.brick[0],.01);
 h.box([-3.4,f,-.9],[3.2,f+.01,.9],m.floor,0);h.box([-.9,f+.3,-.35],[.7,f+.35,.15],m.pine);for(const x of [-.8,.6])h.box([x,f,-.3],[x+.05,f+.3,.1],m.pine);for(const x of [-.6,-.1,.4])h.box([x-.09,f,.25],[x+.09,f+.2,.43],m.orange,.02);h.box([2,f,-.6],[2.9,f+.22,.2],m.card,.04);
 h.box([-1.0,f,1.15],[1.2,f+.02,1.8],m.pine,0);for(let i=0;i<9;i++)h.box([-1.3+.0,f,1.05],[-1.28,f,1.06],m.dark,0);
 for(let i=0;i<4;i++)h.box([-4.4+i*.2,.27,1.5],[-4.28+i*.2,.4,2.2],m.orange&&m.pine,.01);
 h.lamp(-2.8,y,0,.7,.4);h.lamp(-.5,y,0,1,.8);h.lamp(.8,y,0,1,.8);h.lamp(2.5,y,0,.9,.6);
 h.tree(-4.1,.27,-1.6,1.5);h.tree(4.2,.27,-1.4,1.7);h.tree(3.95,.27,1.7,1.15);h.tree(-2.9,.27,-1.9,1.35);h.tree(1.5,.27,-1.95,1.6);h.person(-1.75,f,1.35,m.orange);h.person(.4,f,1.5);
 return shot(h,o||{from:[4.2,3.7,10.6],to:[.1,.95,0],fov:35},0xd6d3cc)}

// ---- The courtyard house: brick, one floor, everything looks at one tree.
function court(stage,o){const h=model(stage),{m}=h;plinth(h,3.5,3.2,.24);const f=.3,y=f+.92;h.box([-3.2,.24,-2.9],[3.2,f,2.9],m.conc,.01);const W=(a,b,c,d,e,k)=>h.wall(a,b,c,d,f,y,e||[],k||'brick',{board:.13});
 W('x',2.4,-2.8,2.8,[[-2.4,-1.8,f+.25,y-.2],[-.35,.35,f+.02,y-.1],[1.2,2.4,f+.25,y-.2,1]]);W('x',-2.5,-2.8,2.8,[[-1,1,f+.3,y-.15,2]]);W('z',2.8,-2.5,2.4,[[-1.6,-.6,f+.25,y-.2,1],[.9,1.5,f+.25,y-.2]]);W('z',-2.8,-2.5,2.4,[]);
 W('x',1.05,-1.25,1.25,[[-1.15,1.15,f+.02,y-.06,3]],'card');W('x',-1.15,-1.25,1.25,[[-1.15,1.15,f+.02,y-.06,3]],'card');W('z',1.25,-1.15,1.05,[[-1.0,.9,f+.02,y-.06,2]],'card');W('z',-1.25,-1.15,1.05,[[-1.0,.9,f+.02,y-.06,2]],'card');
 const c=m.card;h.box([-2.95,y,1.0],[2.95,y+.1,2.55],c);h.box([-2.95,y,-2.65],[2.95,y+.1,-1.1],c);h.box([1.2,y,-1.1],[2.95,y+.1,1.0],c);h.box([-2.95,y,-1.1],[-1.2,y+.1,1.0],c);
 h.box([1.7,y+.1,1.4],[2.4,y+.17,2.1],m.dark);h.box([-2.4,y+.1,-2.2],[-1.2,y+.17,-1.6],m.dark);h.box([-2.3,y+.1,1.5],[-2.05,y+.42,1.75],m.brick[0]);
 h.box([-1.2,f,-1.1],[1.2,f+.02,1.0],M(0x9aa078,1),0);h.box([-1.2,f,.35],[1.2,f+.04,1.0],m.pine,0);h.tree(-.15,f,-.3,1.75);h.box([.55,f+.04,.5],[.95,f+.16,.85],m.orange,.03);
 for(const[x,z]of[[0,1.7],[-2,1.7],[2,1.7],[0,-1.8],[2,-1.8],[2,0],[-2,0],[-2,-1.8]])h.lamp(x,y-.02,z,.55,.5);
 h.tree(-3.15,.24,2.85,.8);h.tree(3.1,.24,-2.8,1.3);h.person(.1,f,2.75,m.orange);
 return shot(h,o||{from:[5.2,6.9,7.6],to:[0,.62,.05],fov:33},0xdcd5cc)}

// ---- The narrow house: four metres wide, between two old neighbours.
function row(stage,o){const h=model(stage),{m}=h;plinth(h,3.6,1.9,.22,m.conc);h.box([-3.6,.22,1.0],[3.6,.26,1.9],m.dark,.005);h.box([-3.6,.22,.8],[3.6,.3,1.25],m.card,.005);const f=.3;
 for(const k of [-1,1]){const x0=k<0?-3.3:.82,x1=k<0?-.82:3.3,H=k<0?2.5:2.85;const hs=[];for(let c=0;c<3;c++)hs.push([x0+.28+c*.76,x0+.66+c*.76]);for(let l=0;l<3;l++){const a=f+l*H/3,b=f+(l+1)*H/3;h.wall('x',.7,x0,x1,a,b,hs.map(q=>[q[0],q[1],a+(l?.2:.12),b-.18,1]),'card',{glass:false})}h.wall('z',k<0?x0:x1,-1.3,.7,f,f+H,[],'card');h.wall('x',-1.3,x0,x1,f,f+H,[],'card');h.wall('z',k<0?x1:x0,-1.3,.7,f,f+H,[],'card');h.box([x0-.05,f+H,-1.36],[x1+.05,f+H+.1,.8],m.card);h.box([x0-.02,f+H-.16,.7],[x1+.02,f+H-.1,.8],m.card,.004)}
 const a=-.74,b=.74,L=.98;for(let l=0;l<3;l++){const y=f+l*L;h.wall('x',.62,a,b,y,y+L,l===0?[[-.6,-.2,y+.02,y+.8],[0,.62,y+.02,y+.8,1]]:l===1?[[-.6,.6,y+.12,y+.84,2]]:[[-.6,.12,y+.12,y+.84,1],[.32,.6,y+.12,y+.84]],'clad',{board:.074});h.box([a,y+L-.05,-1.25],[b,y+L,.6],m.pine,.004);h.lamp(0,y+L-.07,0,.8,.7);h.lamp(0,y+L-.07,-.7,.5,.5);if(l)h.box([-.3,y,-.4],[.4,y+.25,.1],l===1?m.orange:m.card,.04)}
 h.wall('x',-1.25,a,b,f,f+3*L,[],'card');h.box([a-.04,f+3*L,-1.3],[b+.04,f+3*L+.08,.76],m.dark);h.box([-.4,f+3*L+.08,-.9],[.35,f+3*L+.16,-.2],m.glass);h.tree(-2.2,.3,1.1,1.15);h.tree(2.5,.3,1.12,1.3);h.person(-.35,.3,1.0,m.orange);h.person(1.3,.26,1.55);
 return shot(h,o||{from:[2.9,2.7,9.8],to:[0,1.72,0],fov:32},0xd9d7d1)}

// ---- Inside: the same models with the roof lifted off.
function inside(stage,o){const h=model(stage),{m,R}=h,B=h.box;plinth(h,4.4,2.5,.2);const f=.22,y=f+1.05;B([-4.1,.2,-2.2],[4.1,f,2.2],m.floor,0);
 for(let z=-2.2;z<2.2;z+=.2)B([-4.1,f,z],[4.1,f+.003,z+.19],R()>.5?m.floor:m.pine,0);
 const W=(a,b,c,d,e)=>h.wall(a,b,c,d,f,y,e||[],'card',{glass:false});W('x',-2.2,-4.1,4.1,[[-3.4,-1.9,f+.4,y-.15,2],[-.6,.9,f+.45,y-.15,1],[2.2,3.4,f+.4,y-.15,1]]);W('z',-4.1,-2.2,2.2,[[-.9,1.2,f+.02,y-.1,2]]);W('z',4.1,-2.2,2.2,[[-1.4,-.3,f+.4,y-.15,1]]);W('z',1.35,-2.2,.1,[[-.75,-.2,f+.01,y-.1]]);W('x',.1,2.1,4.1,[]);
 // Kitchen
 B([-.95,f,-2.12],[1.2,f+.36,-1.7],m.card,.01);B([-.95,f+.36,-2.12],[1.2,f+.39,-1.68],m.pine,.004);B([.2,f+.385,-2.0],[.6,f+.395,-1.78],m.dark,0);B([-.7,f,-.95],[1.0,f+.38,-.45],m.orange,.015);B([-.76,f+.38,-1.0],[1.06,f+.42,-.4],m.card,.006);for(const x of [-.45,.15,.75]){cyl(h.g,.1,.03,m.pine,x,f+.27,-.2,24);cyl(h.g,.012,.26,m.dark,x,f+.13,-.2,10)}cyl(h.g,.09,.06,m.leaf[0],-.4,f+.45,-.7,20);
 // Table
 B([-.75,f+.31,.75],[1.0,f+.35,1.4],m.pine,.01);for(const[x,z]of[[-.68,.8],[.9,.8],[-.68,1.3],[.9,1.3]])B([x,f,z],[x+.05,f+.31,z+.05],m.pine,.004);for(const x of [-.5,.0,.5])for(const k of [0,1]){const z=k?1.5:.5;B([x,f+.17,z],[x+.24,f+.2,z+.2],m.dark,.004);B([x,f+.2,k?z+.18:z],[x+.24,f+.42,k?z+.2:z+.02],m.dark,.004);for(const q of [x,x+.22])for(const w of [z,z+.18])B([q,f,w],[q+.02,f+.17,w+.02],m.dark,0)}
 // Sofa corner
 B([-3.7,f,-1.0],[-1.5,f+.012,1.4],M(0xd6cfc0,1),.004);const so=M(0x7d8a6b,.95);B([-3.6,f+.05,-1.55],[-1.6,f+.24,-.9],so,.05);B([-3.6,f+.2,-1.65],[-1.6,f+.5,-1.42],so,.05);B([-3.7,f+.05,-1.6],[-3.5,f+.36,-.9],so,.05);B([-1.7,f+.05,-1.6],[-1.5,f+.36,-.9],so,.05);B([-3.3,f+.24,-1.4],[-2.95,f+.46,-1.25],m.orange,.05);cyl(h.g,.36,.03,m.pine,-2.6,f+.2,-.1,48);for(const q of [0,2.1,4.2])cyl(h.g,.014,.2,m.dark,-2.6+.24*Math.cos(q),f+.1,-.1+.24*Math.sin(q),8);B([-2.0,f+.05,.5],[-1.5,f+.25,1.0],m.orange,.05);B([-1.58,f+.05,.5],[-1.5,f+.5,1.0],m.orange,.03);
 // Shelves, stove
 for(let i=0;i<4;i++)B([-3.3,f+.1+i*.25,2.0],[-1.7,f+.12+i*.25,2.17],m.pine,.002);
 cyl(h.g,.16,.5,m.dark,-3.75,f+.3,1.75,32);cyl(h.g,.04,1.0,m.dark,-3.75,f+1.0,1.75,20);
 // Bedroom
 B([2.0,f+.06,-2.05],[3.3,f+.2,-.55],m.pine,.02);B([2.05,f+.2,-2.0],[3.25,f+.34,-.6],m.card,.05);B([2.03,f+.3,-1.45],[3.27,f+.37,-.58],M(0xb9a894,1),.03);for(const x of [2.15,2.72])B([x,f+.33,-1.95],[x+.42,f+.43,-1.65],m.card,.05);B([1.98,f,-2.13],[3.32,f+.55,-2.06],m.pine,.01);cyl(h.g,.13,.24,m.orange,3.65,f+.12,-1.85,32);
 // Bath
 const tq=M(0x9db7ad,.6);B([1.45,f,.16],[4.05,f+.006,2.1],tq,0);B([2.6,f,1.35],[3.85,f+.33,2.0],m.card,.09);B([2.7,f+.3,1.43],[3.75,f+.335,1.92],m.water,.02);B([2.3,f,.18],[3.5,f+.34,.5],m.pine,.01);cyl(h.g,.15,.07,m.card,2.65,f+.38,.34,32);cyl(h.g,.15,.07,m.card,3.15,f+.38,.34,32);
 h.tree(-3.75,f,-1.85,.62);h.tree(1.1,f,1.95,.55);h.person(.55,f,-1.35,m.orange);h.person(-2.2,f,.25,m.card);
 return shot(h,o||{from:[1.9,7.2,7.1],to:[0,.12,.12],fov:35},0xd3d0c8)}

// ---- The bench: samples, a pencil, a half built frame.
const pencil=(g,c,L=2.2)=>{const q=new T.Group();const b=new T.Mesh(new T.CylinderGeometry(.07,.07,L,6),M(c,.35));b.position.y=L/2;q.add(b);const w=new T.Mesh(new T.CylinderGeometry(.018,.07,.26,6),M(0xe2c08e,.8));w.position.y=L+.13;q.add(w);const t=new T.Mesh(new T.CylinderGeometry(.001,.018,.07,12),M(0x1b1a18,.5));t.position.y=L+.295;q.add(t);q.rotation.z=Math.PI/2;const o=new T.Group();o.add(q);g.add(o);return o};
function bench(){const h=model('day'),{m,R,g}=h;const tile=(x,z,w,d,mt,t=.09,ry=0,y=0)=>{const q=box(g,[-w/2,0,-d/2],[w/2,t,d/2],mt,.012);q.position.set(x,y+t/2,z);q.rotation.y=ry};
 const plan=art=>0;const c=document.createElement('canvas');c.width=1800;c.height=1200;const x=c.getContext('2d');x.fillStyle='#f3f0e8';x.fillRect(0,0,1800,1200);x.strokeStyle='#1b1a18';x.lineWidth=9;x.strokeRect(260,220,1180,620);x.beginPath();x.moveTo(760,220);x.lineTo(760,560);x.moveTo(760,700);x.lineTo(760,840);x.moveTo(1080,840);x.lineTo(1080,470);x.lineTo(1300,470);x.stroke();x.lineWidth=3;for(let i=0;i<12;i++)x.strokeRect(300+i*34,740,34,100);x.beginPath();x.arc(760,700,140,-Math.PI/2,0);x.stroke();x.strokeStyle='#e4501b';x.lineWidth=4;x.beginPath();x.moveTo(260,960);x.lineTo(1440,960);x.moveTo(260,930);x.lineTo(260,990);x.moveTo(760,930);x.lineTo(760,990);x.moveTo(1440,930);x.lineTo(1440,990);x.moveTo(1560,220);x.lineTo(1560,840);x.moveTo(1530,220);x.lineTo(1590,220);x.moveTo(1530,840);x.lineTo(1590,840);x.stroke();const tx=new T.CanvasTexture(c);tx.colorSpace=T.SRGBColorSpace;tx.anisotropy=16;const pl=add(g,new T.PlaneGeometry(5.4,3.6),new T.MeshPhysicalMaterial({map:tx,roughness:.9}),-.6,.012,.2);pl.rotation.x=-Math.PI/2;pl.rotation.z=.12;
 tile(2.75,-1.3,1.2,1.2,m.brick[0],.16,.1);tile(3.05,.15,1.2,1.2,m.conc,.12,-.06);tile(2.6,1.5,1.2,1.2,m.pine,.08,.16);tile(2.72,1.42,1.0,1.0,M(0x7d8a6b,.9),.06,-.12,.08);tile(4.3,-.6,1.2,1.2,M(0x4a4a47,.4,.5),.05,.04);tile(4.4,.9,1.2,1.2,m.card,.1,-.1);
 for(let i=0;i<6;i++)tile(-3.9+i*.13,-1.4,.1,2.2,m.pine,.1,.02*i);
 const p1=at(g,pencil(g,C.orange),1.2,.085,1.75,1,.5);const roll=new T.Mesh(new T.CylinderGeometry(.17,.17,3.6,48),M(0xf3f0e8,.9));roll.rotation.z=Math.PI/2;roll.rotation.y=.35;roll.position.set(-2.1,.17,-2.05);g.add(roll);for(const k of [-.7,.7]){const b=new T.Mesh(new T.TorusGeometry(.176,.012,10,60),m.orange);b.position.set(-2.1+k*Math.cos(.35),.17,-2.05-k*Math.sin(.35));b.rotation.y=Math.PI/2+.35;g.add(b)}
 const f=new T.Group(),S=(a,b)=>box(f,a,b,m.pine,.004);for(let i=0;i<=6;i++){for(const z of [0,1.0])S([i*.25,0,z],[i*.25+.04,.7,z+.04]);const L=.72;for(const k of [-1,1]){const q=box(f,[-.02,-.02,0],[.02,.02,L],m.pine,.003);q.position.set(i*.25+.02,.7+.24,.52+k*.27);q.rotation.x=k*.74}}for(const z of [0,1.0])for(const y of [0,.68])S([0,y,z],[1.54,y+.04,z+.04]);S([0,1.16,.5],[1.54,1.2,.54]);at(g,f,-1.55,.02,-.55,1.05,.16);
 return shot(h,{from:[.6,6.9,6.9],to:[.55,.1,.0],fov:36},0xc9c5bc)}

const S=(size,make)=>({size,make});
export const SCENES={
 'hill-drawing':S([1920,1080],()=>hillside('drawing')),'hill-frame':S([1920,1080],()=>hillside('frame')),'hill-day':S([1920,1080],()=>hillside('day')),'hill-night':S([1920,1080],()=>hillside('night')),
 'hill-2':S([1000,1250],()=>hillside('day',{from:[6.6,2.5,5.6],to:[1.55,1.35,.2],fov:33})),
 'barn':S([1600,1067],()=>barn('day')),'barn-2':S([1000,1250],()=>barn('night',{from:[3.6,1.9,7.4],to:[.75,.95,.2],fov:33})),
 'court':S([1600,1067],()=>court('day')),'court-2':S([1000,1250],()=>court('day',{from:[2.4,4.1,5.4],to:[-.1,.85,-.1],fov:33})),
 'row':S([1600,1067],()=>row('day')),'row-2':S([1000,1250],()=>row('night',{from:[1.9,2.5,7.8],to:[0,1.8,0],fov:32})),
 'inside':S([1920,1080],()=>inside('day')),'inside-2':S([1000,1250],()=>inside('day',{from:[-.6,4.4,4.6],to:[-1.2,.25,-.2],fov:34})),
 'bench':S([1600,1067],bench),
};
