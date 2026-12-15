"""Prepare offline previews. Pixelmatch always reads the lossless PNGs first."""
from pathlib import Path
from concurrent.futures import ThreadPoolExecutor
import json
from PIL import Image
from hashlib import sha256

root = Path(__file__).resolve().parent
preview = Path('proof-current')
refs = json.loads((root/'references.json').read_text())
def render(pair):
    path, target = pair
    if target.exists() and target.stat().st_mtime >= path.stat().st_mtime:
        return
    target.parent.mkdir(parents=True,exist_ok=True)
    with Image.open(path) as im:
        if target.parent.name == 'original':
            assert sha256(path.read_bytes()).hexdigest() == refs[target.stem]['sha256']
            im.thumbnail((1056,4096))
        im.save(target, quality=86 if target.parent.name in ('ref','original') else 79, method=3)
if __name__=='__main__':
    pairs = [(Path('ref' if k[0]=='F' else 'parts')/v['file'],preview/'original'/(k+'.webp')) for k,v in refs.items()]
    pairs.extend((f,preview/f.parent.name/(f.stem+'.webp')) for f in sorted(Path('tested').glob('*/*.png')))
    with ThreadPoolExecutor(max_workers=2) as workers:
        list(workers.map(render,pairs))
    print('Compressed views',len(pairs))
