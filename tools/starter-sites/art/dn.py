"""dn.py <in.png>... : denoise in place with oidnDenoise (keeps alpha)."""
import sys,glob,subprocess,os,tempfile,numpy as np
from PIL import Image
B=glob.glob(os.path.dirname(os.path.abspath(__file__))+'/oidn/rel/*/bin/oidnDenoise')[0]
for f in sys.argv[1:]:
    im=Image.open(f); a=im.getchannel('A') if im.mode=='RGBA' else None; x=np.asarray(im.convert('RGB'),np.float32)/255; h,w=x.shape[:2]
    with tempfile.TemporaryDirectory() as d:
        with open(d+'/a.pfm','wb') as q: q.write(b'PF\n%d %d\n-1.0\n'%(w,h)); q.write(x[::-1].tobytes())
        r=subprocess.run([B,'--ldr',d+'/a.pfm','--srgb','-o',d+'/b.pfm'],capture_output=True,text=True)
        if r.returncode: print(r.stdout[-300:],r.stderr[-300:]); sys.exit(1)
        b=open(d+'/b.pfm','rb').read(); y=np.frombuffer(b[-w*h*12:],np.float32).reshape(h,w,3)[::-1]
    o=Image.fromarray((np.clip(y,0,1)*255+.5).astype('uint8'))
    if a: o.putalpha(a)
    o.save(f)
