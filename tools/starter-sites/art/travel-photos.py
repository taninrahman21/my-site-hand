import numpy as np
from PIL import Image,ImageOps,ImageFilter
def load(n): return ImageOps.exif_transpose(Image.open(f'ph/{n}.jpg')).convert('RGB')
def grade(m,sat=.86,warm=.035,lift=.02,blue=.72):
    a=np.asarray(m).astype(float)/255; g=a.mean(-1,keepdims=True)
    b=np.clip((a[...,2:3]-np.maximum(a[...,0:1],a[...,1:2]*.92))*3,0,1)   # calm the electric blues
    a=g+(a-g)*(sat*(1-b)+blue*b); a[...,0]*=1+warm; a[...,2]*=1-warm*.9; a=lift+a*(1-lift)
    return Image.fromarray((a.clip(0,1)*255).astype('uint8'))
def crop(m,w,h,cx=.5,cy=.5,z=1):
    W,H=m.size;k=min(W/w,H/h)/z;cw,ch=w*k,h*k;x=max(0,(W-cw)*cx);y=max(0,(H-ch)*cy);cw=min(cw,W-x);ch=min(ch,H-y)
    return m.resize((w,h),3,box=(x,y,x+cw,y+ch))
def save(n,m,q=74,cap=190):
    f=P+n+'.webp'
    while 1:
        m.save(f,'WEBP',quality=q,method=6)
        import os
        if os.path.getsize(f)<cap*1024 or q<35: break
        q-=5
    print(n,m.size,os.path.getsize(f)//1024,q)
P="/Users/taninrahman/Local Sites/development-wp/app/public/wp-content/plugins/my-site-hand/starter-sites/travel/assets/"
import os;os.makedirs(P,exist_ok=True)
if __name__=='__main__':
    # mountain without its sky
    m=load('w1_59').resize((2200,1238),3);a=np.asarray(m).astype(float)/255
    sky=(a[...,2]-a[...,0]>.30)&(a[...,2]>.55)
    s=np.asarray(m.filter(ImageFilter.GaussianBlur(1))).astype(float)/255;edge=np.zeros(2200,int)
    for x in range(2200):
        c=s[:,x];r=c[:6].mean(0)
        for y in range(6,1200):
            if abs(c[y]-r).max()>.055: break
            r=r*.88+c[y]*.12
        edge[x]=y
    e=np.array([np.median(edge[max(0,x-3):x+4]) for x in range(2200)])
    mask=np.arange(1238)[:,None]<e[None]-1; mi=Image.fromarray((mask*255).astype('uint8'))
    blur=lambda im,r:np.asarray(im.filter(ImageFilter.GaussianBlur(r))).astype(float)/255
    al=1-blur(mi.filter(ImageFilter.MaxFilter(3)),.9)
    g=np.asarray(grade(m,.9,.05,.0,.45)).astype(float)
    # remove the blue rim on the ridge
    rim=blur(mi,7)[...,None].clip(0,.5)*2;gray=g.mean(-1,keepdims=True);g=g*(1-rim*.7)+gray*np.array([1.03,1,.97])*rim*.7
    o=np.dstack([g.clip(0,255),al*255]).astype('uint8');im=Image.fromarray(o,'RGBA')
    ys=np.where((al>.5).any(1))[0][0];im=im.crop((0,max(0,ys-6),2200,1238)).resize((1720,int(1720*(1238-max(0,ys-6))/2200)),3);save('mountain',im,80,198)
    t=Image.new('RGB',im.size,(242,170,110));t.paste(im,(0,0),im);t.save('t4/mt.png')
    G=lambda n,**k:grade(load(n),**k)
    J={'tea':('w4_36',750,1000,.5,.6,1),'tea-wide':('w4_38',1600,800,.5,.8,1),'tea-road':('w4_41',760,950,.5,.8,1),'tea-cup':('w3_54',760,950,.5,.7,1),'window':('w2_60',760,950,.2,.6,1),
    'desert':('w4_19',750,1000,.38,.3,1),'desert-wide':('w4_19',1600,800,.5,.3,1),'arch':('w4_14',760,950,.5,.5,1),'spices':('w4_17',760,950,.5,.5,1),
    'cabins':('w4_20',750,1000,.5,1,1),'cabins-wide':('w4_20',1600,800,.5,.88,1),'snow':('w4_22',760,950,.6,.6,1),
    'boots':('w1_35',750,1000,.5,.5,1),'ridge':('w1_37',760,950,.5,.9,1),'peak-wide':('w1_59',1600,800,.5,.4,1),
    'boats':('w2_57',750,1000,.5,1,1),'boats-wide':('w1_61',1600,800,.8,.75,1),'sun':('w3_39',760,950,.5,.55,1),
    'engine':('w2_61',750,1000,.2,.5,1),'engine-wide':('w2_62',1600,800,.5,.55,1),'lake':('w1_41',760,950,.97,.4,1),'stars':('w2_15',1600,800,.5,1,1),'street':('w4_53',760,950,.5,.7,1)}
    for n,(f,w,h,x,y,z) in J.items(): save(n,crop(G(f,sat=.92 if n[:3] in('boo','des') else .86),w,h,x,y,z),68,150 if w>1000 else 105)
