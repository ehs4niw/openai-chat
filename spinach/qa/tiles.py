from pathlib import Path
from PIL import Image
import numpy as np, json
d=Path('tested')
out=[]
for f in sorted(d.glob('*/*.png')):
 m=json.loads(f.with_suffix('.json').read_text())
 im=Image.open(f);w,h=im.size
 if w!=m['width'] or (abs(h-m['height'])>1 and f.stem not in ('A28','A29')):out.append((str(f),'size',im.size,m['height']))
 a=np.array(im.convert('L'))[::4,::4]
 for k in [96,192,288]:
  if k<a.shape[1]-30:
   l,r=a[:,:min(k,80,a.shape[1]-k)],a[:,k:k+min(k,80,a.shape[1]-k)]
   if np.mean(l==r)>.993 and np.std(l)>38:out.append((str(f),'x tile',k))
  if k<a.shape[0]-55:
   u,v=a[:min(k,80,a.shape[0]-k)],a[k:k+min(k,80,a.shape[0]-k)]
   if np.mean(u==v)>.994 and np.std(u)>38:out.append((str(f),'y tile',k))
print(len(out),out[:12])
