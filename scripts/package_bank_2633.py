"""Package the Bank Sampah web and API overlay for the existing cPanel site."""
import sys
from pathlib import Path
from zipfile import ZIP_DEFLATED, ZipFile

root = Path(__file__).resolve().parents[1] / "cpanel"
files = (
    "assets/cikoko-bank-admin-2633.css",
    "assets/js/cikoko-bank-admin-2633.js",
    "mobile-api/bank_sampah_2610.php",
    "site-v3/modules/portal-gateway.php",
    "site-v3/pages/admin-bank-sampah.php",
)
out = Path(sys.argv[1])
out.parent.mkdir(parents=True, exist_ok=True)
with ZipFile(out, "w", compression=ZIP_DEFLATED) as archive:
    for path in files:
        archive.write(root / path, path)
with ZipFile(out) as archive:
    if tuple(archive.namelist()) != files or archive.testzip() is not None:
        raise SystemExit("ZIP cPanel failed integrity verification")
    for path in files:
        if (root / path).read_bytes() != archive.read(path):
            raise SystemExit(f"ZIP contains different bytes: {path}")
print(f"{out}: {len(files)} files verified")
