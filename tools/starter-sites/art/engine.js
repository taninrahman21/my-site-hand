// Shared by the scene files in the folders next to this one: materials, lights,
// a seamless backdrop, and a path-traced or line-drawn picture of a scene.
import * as T from 'three';import {RoundedBoxGeometry as RB} from 'three/addons/geometries/RoundedBoxGeometry.js';import {WebGLPathTracer,GradientEquirectTexture} from 'three-gpu-pathtracer';
import {LineSegments2} from 'three/addons/lines/LineSegments2.js';import {LineSegmentsGeometry} from 'three/addons/lines/LineSegmentsGeometry.js';import {LineMaterial} from 'three/addons/lines/LineMaterial.js';
export {T,RB};
export const M=(c,r=.5,m=0,o={})=>new T.MeshPhysicalMaterial({color:c,roughness:r,metalness:m,side:T.DoubleSide,...o});
export const V=(...a)=>new T.Vector3(...a);
export const add=(p,g,m,x=0,y=0,z=0)=>{const q=new T.Mesh(g,m);q.position.set(x,y,z);p.add(q);return q};
export const cyl=(p,r,h,m,x=0,y=0,z=0,n=64,r2=r)=>add(p,new T.CylinderGeometry(r2,r,h,n),m,x,y,z);
/** Box from corner to corner; bevel 0 for tiny parts. */
export const box=(p,a,b,m,bevel=.012)=>{const s=[0,1,2].map(i=>Math.abs(b[i]-a[i])),k=Math.min(bevel,...s.map(v=>v/3));return add(p,bevel?new RB(...s,3,k):new T.BoxGeometry(...s),m,...[0,1,2].map(i=>(a[i]+b[i])/2))};
export const area=(s,c,i,w,h,p,t)=>{const l=new T.RectAreaLight(c,i,w,h);l.position.set(...p);l.lookAt(...t);s.add(l);return l};
export const tube=(pts,r,m,n=70)=>new T.Mesh(new T.TubeGeometry(new T.CatmullRomCurve3(pts.map(p=>V(...p))),n,r,14),m);
export const lathe=(P,m,n=120)=>new T.Mesh(new T.LatheGeometry(new T.SplineCurve(P.map(p=>new T.Vector2(...p))).getPoints(100),n),m);
export const pot=(P,m,th=.045)=>{const c=new T.SplineCurve(P.map(p=>new T.Vector2(...p))).getPoints(90);const inn=c.slice().reverse().map(p=>new T.Vector2(Math.max(.001,p.x-th),Math.max(p.y,th)));return new T.Mesh(new T.LatheGeometry([new T.Vector2(.001,c[0].y),...c,...inn,new T.Vector2(.001,th)],140),m)};
export const art=(w,h,f)=>{const c=document.createElement('canvas');c.width=w;c.height=h;const x=c.getContext('2d');f(x,w,h);const t=new T.CanvasTexture(c);t.colorSpace=T.SRGBColorSpace;t.anisotropy=16;return t};
export const random=(q)=>()=>(q=(q*16807)%2147483647)/2147483647;
export const at=(s,o,x=0,y=0,z=0,k=1,ry=0)=>{o.position.set(x,y,z);o.scale.setScalar(k);o.rotation.y=ry;s.add(o);return o};
/** Floor that curves up into a wall, one colour. */
export const cove=(s,c,z=-3.4,R=2)=>{const pts=[V(0,0,16)];for(let i=0;i<=24;i++){const a=i/24*Math.PI/2;pts.push(V(0,R-R*Math.cos(a),z+R-R*Math.sin(a)))}pts.push(V(0,26,z));const v=[],ix=[],n=pts.length;pts.forEach(p=>v.push(-40,p.y,p.z,40,p.y,p.z));for(let i=0;i<n-1;i++){const k=i*2;ix.push(k,k+1,k+2,k+1,k+3,k+2)}const b=new T.BufferGeometry();b.setAttribute('position',new T.Float32BufferAttribute(v,3));b.setAttribute('uv',new T.Float32BufferAttribute(new Array(v.length/3*2).fill(0),2));b.setIndex(ix);b.computeVertexNormals();const q=new T.Mesh(b,M(c,.95));q.userData.cove=1;s.add(q);return q};
const r=new T.WebGLRenderer({antialias:true,preserveDrawingBuffer:true,alpha:true});r.toneMapping=T.ACESFilmicToneMapping;document.body.append(r.domElement);
const camera=(o,W,H)=>{const c=new T.PerspectiveCamera(o.fov,W/H,.1,100);c.position.set(...o.from);c.lookAt(...o.to);if(o.shift)c.setViewOffset(W,H,o.shift[0]*W,o.shift[1]*H,W,H);return c};
/** o: {scene, from, to, fov, sky:[top,bottom], env, exposure, lines:{paper,ink,width}} */
export async function picture(o,N,W,H,cap){
 r.setSize(W,H);r.toneMappingExposure=o.exposure||1.02;const s=o.scene,c=camera(o,W,H);
 if(o.lines){r.toneMapping=T.NoToneMapping;const L=o.lines,fill=new T.MeshBasicMaterial({color:L.paper,side:T.DoubleSide,polygonOffset:true,polygonOffsetFactor:1.5,polygonOffsetUnits:2});const res=new T.Vector2(W,H);s.background=new T.Color(L.paper);s.updateMatrixWorld(true);const all=[];s.traverse(q=>q.isMesh&&all.push(q));
  for(const q of all){if(q.userData.cove||q.userData.noline){q.visible=!q.userData.cove;q.material=fill;continue}const e=new T.EdgesGeometry(q.geometry.type==='RoundedBoxGeometry'||q.geometry instanceof RB?new T.BoxGeometry(...(()=>{q.geometry.computeBoundingBox();const z=q.geometry.boundingBox.getSize(V());return[z.x,z.y,z.z]})()):q.geometry,q.userData.crease||24);const g=new LineSegmentsGeometry().fromEdgesGeometry(e);const l=new LineSegments2(g,new LineMaterial({color:q.userData.ink??L.ink,linewidth:(q.userData.lw||1)*L.width,resolution:res}));q.add(l);q.material=fill}
  s.updateMatrixWorld(true);r.render(s,c);window.info=['lines',all.length];const u=r.domElement.toDataURL('image/png');r.toneMapping=T.ACESFilmicToneMapping;return u}
 const e=new GradientEquirectTexture(16);e.topColor.set(o.sky?.[0]??0xffffff);e.bottomColor.set(o.sky?.[1]??0x9a9a98);e.update();s.environment=e;s.environmentIntensity=o.env??.5;s.background=o.clear?null:new T.Color(0xffffff);s.updateMatrixWorld(true);
 const pt=new WebGLPathTracer(r);pt.tiles.set(4,4);pt.bounces=o.bounces||7;pt.transmissiveBounces=8;pt.filterGlossyFactor=.6;pt.renderScale=1;pt.minSamples=1;pt.fadeDuration=0;pt.dynamicLowRes=false;pt.setScene(s,c);const t0=performance.now();while(pt.samples<N&&performance.now()-t0<cap){pt.renderSample();await new Promise(k=>setTimeout(k,0))}window.info=[Math.round(pt.samples),Math.round(performance.now()-t0)];return r.domElement.toDataURL('image/png')}
