"""Package the publication feature and 2633 Bank Sampah dependencies for cPanel."""
import sys
from pathlib import Path
from zipfile import ZIP_DEFLATED, ZipFile

root = Path(__file__).resolve().parents[1] / 'cpanel'
files = (
    'assets/cikoko-activity-public.css',
    'assets/cikoko-bank-admin-2633.css',
    'assets/js/cikoko-bank-admin-2633.js',
    'mobile-api/activity_publications.php',
    'mobile-api/activity_reports.php',
    'mobile-api/bank_sampah_2610.php',
    'site-v3/modules/portal-gateway.php',
    'site-v3/pages/activity-public.php',
    'site-v3/pages/admin-bank-sampah.php',
    'site-v3/pages/admin.php',
    'site-v3/pages/home.php',
    'site-v3/router.php',
)
target = Path(sys.argv[1])
target.parent.mkdir(parents=True, exist_ok=True)
with ZipFile(target, 'w', ZIP_DEFLATED) as archive:
    for file in files:
        archive.write(root / file, file)
with ZipFile(target) as archive:
    if tuple(archive.namelist()) != files or archive.testzip() is not None:
        raise SystemExit('Invalid cPanel overlay')
    if any(archive.read(file) != (root / file).read_bytes() for file in files):
        raise SystemExit('cPanel overlay differs from source')
print(f'{target}: {len(files)} files verified')
