"""Assemble the 2636 cPanel overlay with the report publication dependencies."""

from pathlib import Path
import sys
from zipfile import ZIP_DEFLATED, ZipFile

cpanel = Path(__file__).resolve().parents[1] / 'cpanel'
paths = (
    'assets/cikoko-redesign-2636.css',
    'assets/cikoko-public-layout-2636.css',
    'assets/cikoko-design-tokens.css',
    'assets/cikoko-design.css',
    'assets/images/cikoko-icon-192.png',
    'assets/images/cikoko-icon-512.png',
    'assets/cikoko-activity-public.css',
    'assets/cikoko-bank-admin-2633.css',
    'assets/js/cikoko-bank-admin-2633.js',
    'assets/js/cikoko-news-photo-2636.js',
    'assets/js/cikoko-portal.js',
    'cikoko.webmanifest',
    'mobile-api/activity_publications.php',
    'mobile-api/activity_reports.php',
    'mobile-api/bank_sampah_2610.php',
    'site-v3/bootstrap.php',
    'site-v3/modules/portal-gateway.php',
    'site-v3/pages/activity-public.php',
    'site-v3/pages/admin-bank-sampah.php',
    'site-v3/pages/admin.php',
    'site-v3/pages/detail.php',
    'site-v3/pages/home.php',
    'site-v3/pages/kos.php',
    'site-v3/pages/kabar.php',
    'site-v3/pages/ulasan.php',
    'site-v3/pages/innovation-detail.php',
    'site-v3/pages/login.php',
    'site-v3/pages/register.php',
    'site-v3/pages/berita-jumantik.php',
    'site-v3/pages/jumantik-report.php',
    'site-v3/pages/jumantik-mandiri.php',
    'site-v3/pages/account.php',
    'site-v3/pages/integrasi.php',
    'site-v3/pages/portal-hub.php',
    'site-v3/router.php',
)
target = Path(sys.argv[1])
target.parent.mkdir(parents=True, exist_ok=True)
with ZipFile(target, 'w', ZIP_DEFLATED) as archive:
    for path in paths:
        archive.write(cpanel / path, path)
with ZipFile(target) as archive:
    assert tuple(archive.namelist()) == paths and archive.testzip() is None
    for path in paths:
        assert archive.read(path) == (cpanel / path).read_bytes()
print(f'{target}: {len(paths)} files verified')
