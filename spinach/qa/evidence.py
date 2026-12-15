"""Compile the audited report, excluding raw page text, URLs and test secrets."""
from pathlib import Path
import hashlib, io, json, zipfile
from PIL import Image
from render import preview as out, root
dest = root.parent/'releases'
dest.mkdir(exist_ok=True)
pages = {k:rest for k,*rest in [s.split('|') for s in (root/'pages.txt').read_text().splitlines()]}
results = json.loads((out/'comparison.json').read_text())
assert len(results)==41 and len(pages)==74
metrics={}
boxes={}
pngs=sorted(Path('tested').glob('*/*.png'))
assert len(pngs)==414
for f in pngs:
    key=f.parent.name+'/'+f.stem
    meta=json.loads(f.with_suffix('.json').read_text())
    assert meta['status']==200 and meta['fontLoaded'] and not (meta['errors'] or meta['broken'] or meta['over']),key
    metrics[key]={a:meta[a] for a in ['role','view','status','viewport','width','height','over','fontLoaded']}
    metrics[key]['sha256']=hashlib.sha256(f.read_bytes()).hexdigest()
    boxes[key]={'elements':meta['boxes'],'outsideViewport':meta['wide']}
    with Image.open(f) as img,Image.open(out/(key+'.webp')) as shown:
        assert img.size==shown.size and img.width==meta['width']
        assert f.stem in ('A28','A29') or abs(img.height-meta['height'])<=1
    assert (out/(key+'.webp')).stat().st_mtime>=f.stat().st_mtime
data=dict(pages=pages,results=results,measure=metrics)
html=(root/'visual.html').read_text().replace('__DATA__',json.dumps(data,ensure_ascii=False,separators=(',',':')).replace('</','<\\/'))
(out/'index.html').write_text(html)
(out/'geometry.json').write_text(json.dumps(boxes,ensure_ascii=False,separators=(',',':')))
(out/'metrics.json').write_text(json.dumps(metrics,ensure_ascii=False,indent=1))
def archive(name):
    return zipfile.ZipFile(dest/name,'w',compression=zipfile.ZIP_DEFLATED,compresslevel=7)
with archive('spinach-review.zip') as z:
    fonts=root.parent/'spinach-navy/assets/fonts'
    z.write(fonts/'vazirmatn-arabic-wght-normal.woff2','font.woff2')
    z.write(fonts/'OFL.txt','OFL.txt')
    for file in sorted(out.rglob('*')):
        if file.is_file() and file.suffix in ('.webp','.png','.html','.json'):
            target = file.relative_to(out).as_posix()
            if file.parent.name == 'diff':
                # Pixelmatch emits a binary alpha channel. Store a two-color lossless
                # indexed PNG and confirm that every flagged pixel is preserved.
                with Image.open(file) as im:
                    alpha=im.getchannel('A')
                    assert not any(alpha.histogram()[1:255])
                    index=alpha.point([0]*255+[1])
                    index.putpalette([0,0,0,236,37,76])
                    b=io.BytesIO()
                    index.save(b,'PNG',bits=1,transparency=0,optimize=True)
                    assert Image.open(b).convert('RGBA').getchannel('A').tobytes()==alpha.tobytes()
                    z.writestr(target,b.getvalue())
            else:
                z.write(file,target)
with archive('spinach-captures.zip') as z:
    for f in pngs:
        if f.parent.name=='ref': z.write(f,f.name)
    z.write(out/'metrics.json','metrics.json')
for f in sorted(dest.glob('*.zip')):
    with zipfile.ZipFile(f) as z:
        assert z.testzip() is None
        print(f.name,len(z.namelist()),f.stat().st_size,hashlib.sha256(f.read_bytes()).hexdigest())
