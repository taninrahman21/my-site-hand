"""wp.py <pngdir> <site> name[:w] ... : PNG to WebP under 195 KB."""
import sys,os
from PIL import Image
P="/Users/taninrahman/Local Sites/development-wp/app/public/wp-content/plugins/my-site-hand/starter-sites/"
d,site,*N=sys.argv[1:]; os.makedirs(P+site+'/assets',exist_ok=True); tot=0
for n in N or [f[:-4] for f in os.listdir(d) if f.endswith('.png')]:
    n,_,w=n.partition(':'); im=Image.open('%s/%s.png'%(d,n)); im=im if im.mode=='RGBA' and im.getchannel('A').getextrema()[0]<255 else im.convert('RGB')
    if w: im=im.resize((int(w),round(im.height*int(w)/im.width)),Image.LANCZOS)
    q=88; f=P+site+'/assets/%s.webp'%n
    while 1:
        im.save(f,'WEBP',quality=q,method=6)
        if os.path.getsize(f)<190*1024 or q<40: break
        q-=5
    tot+=os.path.getsize(f)
print(site,tot//1024,'KB')
