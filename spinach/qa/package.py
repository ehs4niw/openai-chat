"""Create reproducible installation archives from the two source directories."""
from pathlib import Path
from zipfile import ZIP_DEFLATED, ZipFile, ZipInfo
from hashlib import sha256
import re

source = Path(__file__).resolve().parent.parent
targets = [("spinach-navy", "style.css"), ("spinach-system", "spinach-system.php")]
dest = source / "releases"
dest.mkdir(exist_ok=True)
for slug, header in targets:
    tree = source / slug
    version = re.search(r"Version:\s*([\d.]+)", (tree / header).read_text()).group(1)
    path = dest / f"{slug}-{version}.zip"
    files = sorted(item for item in tree.rglob("*") if item.is_file())
    with ZipFile(path, "w") as archive:
        for item in files:
            assert not item.is_symlink()
            name = item.relative_to(source)
            assert all(not part.startswith(".") for part in name.parts)
            assert item.suffix.lower() not in {".zip", ".log", ".sql", ".bak", ".map"}
            info = ZipInfo(name.as_posix(), date_time=(2026, 1, 1, 0, 0, 0))
            info.create_system = 3
            info.external_attr = 0o100644 << 16
            archive.writestr(info, item.read_bytes(), compress_type=ZIP_DEFLATED, compresslevel=9)
    with ZipFile(path) as archive:
        assert archive.testzip() is None
        assert f"{slug}/{header}" in archive.namelist()
        for name in archive.namelist():
            assert (source / name).read_bytes() == archive.read(name)
    print(path.name, len(files), sha256(path.read_bytes()).hexdigest())
