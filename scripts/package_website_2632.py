"""Package the website maintenance overlay without private files or data."""
import hashlib
import sys
from pathlib import Path
from zipfile import ZIP_DEFLATED, ZipFile

ROOT = Path(__file__).resolve().parents[1] / "cpanel"
FILES = (
    "assets/admin-chat-photo.js",
    "assets/cikoko-design-tokens.css",
    "assets/cikoko-design.css",
    "assets/cikoko-home-data.js",
    "assets/cikoko-kantor.jpg",
    "includes/cikoko-design.php",
    "index.php",
    "inovasi.php",
    "kelurahan-admin.php",
    "lib.php",
    "mobile-api/admin-chat-photo.php",
    "mobile-api/admin-panel.php",
    "site-v3/pages/portal-hub.php",
)

destination = Path(sys.argv[1])
destination.parent.mkdir(parents=True, exist_ok=True)
with ZipFile(destination, "w", compression=ZIP_DEFLATED) as package:
    for member in FILES:
        package.write(ROOT / member, member)
with ZipFile(destination) as package:
    if tuple(package.namelist()) != FILES or package.testzip() is not None:
        raise SystemExit("ZIP verification failed")
    for member in FILES:
        if package.read(member) != (ROOT / member).read_bytes():
            raise SystemExit(f"Packaged file differs: {member}")

print(f"{destination}: {hashlib.sha256(destination.read_bytes()).hexdigest()}")
