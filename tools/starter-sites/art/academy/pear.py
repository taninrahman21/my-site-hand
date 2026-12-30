"""Four pencil drawings of a pear, each one further than the last (transparent PNG)."""
import math,random,sys
import numpy as np
from PIL import Image,ImageDraw,ImageFilter
random.seed(5);rng=np.random.default_rng(3);S=2;W=H=1000*S
def spline(p,n=26):
    p=[p[-1]]+p+p[:2];o=[]
    for i in range(1,len(p)-2):
        a,b,c,d=p[i-1:i+3]
        for k in range(n):
            t=k/n;o.append(tuple(.5*(2*b[j]+(c[j]-a[j])*t+(2*a[j]-5*b[j]+4*c[j]-d[j])*t*t+(-a[j]+3*b[j]-3*c[j]+d[j])*t**3) for j in(0,1)))
    return o
PEAR=spline([(505,205),(585,235),(628,330),(660,440),(738,560),(762,690),(705,810),(590,868),(500,858),(405,868),(292,815),(236,690),(262,560),(340,440),(378,330),(425,235)])
grain=np.asarray(Image.fromarray((rng.random((H//2,W//2))*255).astype('uint8')).resize((W,H),Image.BILINEAR).filter(ImageFilter.GaussianBlur(.8)),float)/255
class Layer:
    def __init__(s): s.a=np.zeros((H,W)); s.c=np.zeros((H,W,3))
    def ink(s,mask,col,op,g=.55):
        m=np.asarray(mask,float)/255*op*np.clip((grain-.5)*g*4+.85,0,1); k=m[...,None]; s.c=s.c*(1-k)+np.array(col)*k*1.0+0*s.c if False else (s.c*s.a[...,None]*(1-k)+np.array(col)*k)/np.maximum(s.a[...,None]*(1-k)+k,1e-6); s.a=s.a*(1-m)+m
    def copy(s): o=Layer();o.a=s.a.copy();o.c=s.c.copy();return o
    def save(s,f): Image.fromarray(np.dstack([s.c,s.a*255]).clip(0,255).astype('uint8'),'RGBA').resize((1000,1000),Image.LANCZOS).save(f)
def stroke(d,pts,w,j=1.6,passes=2):
    for _ in range(passes):
        ox,oy=random.gauss(0,j),random.gauss(0,j);ph=random.random()*6
        q=[((x+ox+1.5*math.sin(i*.09+ph))*S,(y+oy+1.5*math.cos(i*.07+ph))*S) for i,(x,y) in enumerate(pts)]
        for i in range(len(q)-1): d.line([q[i],q[i+1]],fill=255,width=max(1,int((w+.7*math.sin(i*.05+ph))*S)))
def pen(fn):
    im=Image.new('L',(W,H));fn(ImageDraw.Draw(im));return im.filter(ImageFilter.GaussianBlur(.9))
circ=lambda x,y,rx,ry,t=0:[(x+rx*math.cos(a/60*2*math.pi+t),y+ry*math.sin(a/60*2*math.pi+t)) for a in range(66)]
GR,CB,NA=(70,72,86),(27,63,214),(20,28,77)
L=Layer()
def s1(d):
    for k in range(3): stroke(d,circ(500+random.gauss(0,4),655+random.gauss(0,4),262,212,k),2.2,2,1); stroke(d,circ(502+random.gauss(0,3),340+random.gauss(0,3),122,132,k*2),2.2,2,1)
    stroke(d,[(500,130+i*8) for i in range(98)],1.6,1,1)
L.ink(pen(s1),GR,.62);L.save(sys.argv[1]+'/pear1.png')
A=L.copy();A.a*=.42
def s2(d):
    stroke(d,PEAR+PEAR[:4],4.6,1.8,3); stem=[(505+14*math.sin(i/9),212-i*3.6) for i in range(28)]; stroke(d,stem,8,1.5,3); stroke(d,[(470+i*2.4,222+10*math.sin(i/9)) for i in range(28)],3,1,2)
    leaf=[(515+i*5.4,150-52*math.sin(i/38*math.pi)-i*.9) for i in range(39)]; stroke(d,leaf,4,1.4,2); stroke(d,[(515+i*5.4,150+22*math.sin(i/38*math.pi)-i*.9) for i in range(39)],4,1.4,2); stroke(d,[(515+i*5,150-i*1.1) for i in range(34)],2,1,1)
o2=pen(s2);B=A.copy();B.ink(o2,NA,.92);B.save(sys.argv[1]+'/pear2.png')
mask=Image.new('L',(W,H));ImageDraw.Draw(mask).polygon([(x*S,y*S) for x,y in PEAR],fill=255);M=np.asarray(mask,float)/255
yy,xx=np.mgrid[0:H,0:W]/S;lx,ly=(xx-425)/300,(yy-560)/330;shade=np.clip((lx*.95+ly*.55),0,1)**.9
def hatch(ang,gap,w,lo,hi):
    im=Image.new('L',(W,H));d=ImageDraw.Draw(im);c,s=math.cos(ang),math.sin(ang)
    for k in range(-900,900,gap):
        pts=[(500+c*t-s*(k+random.gauss(0,1.2))+3*math.sin(t*.01),560+s*t+c*k) for t in range(-900,900,30)]; d.line([(x*S,y*S) for x,y in pts],fill=255,width=int(w*S))
    return Image.fromarray((np.asarray(im.filter(ImageFilter.GaussianBlur(1)),float)*M*np.clip((shade-lo)/(hi-lo),0,1)).astype('uint8'))
C=B.copy();C.ink(hatch(-.95,11,3.4,.18,.62),NA,.75);C.ink(hatch(-.35,12,3.2,.5,.95),NA,.7)
gs=Image.new('L',(W,H));d=ImageDraw.Draw(gs)
for k in range(24): y=846+k*2.2; d.line([((420+k*7+random.gauss(0,8))*S,y*S),((850-k*5+random.gauss(0,12))*S,(y-6)*S)],fill=255,width=int(3*S))
C.ink(gs.filter(ImageFilter.GaussianBlur(1)),NA,.6);C.save(sys.argv[1]+'/pear3.png')
def crayon(ang,gap,w,wt):
    im=Image.new('L',(W,H));d=ImageDraw.Draw(im);c,s=math.cos(ang),math.sin(ang)
    for k in range(-900,900,gap): d.line([((500+c*t-s*(k+random.gauss(0,3))+5*math.sin(t*.013+k))*S,(560+s*t+c*k)*S) for t in range(-900,900,30)],fill=255,width=int(w*S))
    return Image.fromarray((np.asarray(im.filter(ImageFilter.GaussianBlur(1.6)),float)*M*wt).astype('uint8'))
E=A.copy();E.ink(crayon(.6,15,15,np.ones((H,W))),(255,205,40),.95,.8);E.ink(crayon(-.7,17,13,np.clip(shade*1.5-.25,0,1)),(240,120,50),.85,.9);E.ink(crayon(.9,16,9,np.clip(1.15-3.2*np.hypot((xx-395)/300,(yy-600)/330),0,1)),(255,240,170),.8,.9)
lf=Image.new('L',(W,H));ImageDraw.Draw(lf).polygon([((515+i*5.4)*S,(150-52*math.sin(i/38*math.pi)-i*.9)*S) for i in range(39)]+[((515+i*5.4)*S,(150+22*math.sin(i/38*math.pi)-i*.9)*S) for i in range(38,-1,-1)],fill=255)
E.ink(lf,CB,.85,.9);E.ink(o2,NA,.92);E.ink(hatch(-.95,13,3,.35,.9),NA,.55);E.ink(gs.filter(ImageFilter.GaussianBlur(1)),NA,.55);E.save(sys.argv[1]+'/pear4.png')
