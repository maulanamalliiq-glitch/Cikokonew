"""Prepare a disposable web build of the *same* Flutter widgets as Android 2625."""
from pathlib import Path
import os
import re
import shutil
import json

root = Path(__file__).resolve().parent.parent
project = root / 'flutter'
lib = project / 'lib'
shutil.copyfile(root / 'web-pwa/browser_files.dart', lib / 'browser_files.dart')

def replace_once(path, old, new):
    p = lib / path
    s = p.read_text()
    if s.count(old) != 1:
        raise RuntimeError(f'Unexpected source in {path}: {old[:90]}')
    p.write_text(s.replace(old, new))

# Keep role catalog, screen layout, forms, PDF builders, API contracts unchanged.
# Only adapt native file access to browser-selected blobs and bounded memory.
for p in lib.rglob('*.dart'):
    if p.name == 'browser_files.dart':
        continue
    s = p.read_text()
    orig = s
    needs_files = bool(re.search(r'\b(?:File|Directory)\s*\(|Image\.file\(|http\.MultipartFile\.fromPath\(|FlutterImageCompress\.compressWithFile\(|getTemporaryDirectory\(', s))
    if needs_files:
        if "import 'dart:io';" in s:
            s = s.replace("import 'dart:io';", "import 'dart:io' show SocketException, FileSystemException;\nimport 'browser_files.dart';")
        else:
            s = "import 'browser_files.dart';\n" + s
        s = s.replace('Image.file(', 'browserFileImage(')
        s = s.replace('http.MultipartFile.fromPath(', 'browserMultipartFromPath(')
        s = s.replace('FlutterImageCompress.compressWithFile(', 'browserCompressWithFile(')
        s = s.replace('getTemporaryDirectory()', 'browserTemporaryDirectory()')
        s = s.replace("import 'package:path_provider/path_provider.dart';\n", "")
        # Platform operations in this disposable browser target must not touch dart:io.
    s = re.sub(r'\bPlatform\.is(?:Android|IOS|Linux|MacOS|Windows|Fuchsia)\b', 'false', s)
    if s != orig:
        p.write_text(s)
        print('Browser adapted:', p.relative_to(lib))

# Android Play Store update prompt does not apply to a PWA.
replace_once('main.dart', 'home:const CikokoUpdateGate2606(child: Entry())', 'home:const Entry()')
# Google native Android credential flow is not supported in this browser release.
replace_once('main.dart', 'if(!signup)...[\n        const SizedBox(height:12),\n        OutlinedButton.icon(', 'if(false)...[\n        const SizedBox(height:12),\n        OutlinedButton.icon(')
replace_once('cikoko_google_auth_2608.dart', '    return Padding(\n      padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 6),', '    return const SizedBox.shrink();\n    /* Browser release: OAuth configuration is not included.\n    return Padding(\n      padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 6),')
p = lib / 'cikoko_google_auth_2608.dart'
s = p.read_text()
s = s.replace("      ),\n    );\n  }\n}\n", "      ),\n    ); */\n  }\n}\n")
p.write_text(s)

# Preserve inbox + foreground polling, do not initialize Android-only push plugins.
replace_once('push.dart', '    // Notifications while the app is open work even when FCM configuration', '    return; // iPhone PWA: foreground inbox polling remains enabled.\n    // Notifications while the app is open work even when FCM configuration')
# Web storage can be blocked in private mode. Never expose or log the token.
p = lib / 'api.dart'
s = p.read_text()
s = s.replace("token = await _storage.read(key:'cikoko_token');", "try { token = await _storage.read(key:'cikoko_token'); } catch (_) { token=null; }")
s = s.replace("await _storage.write(key:'cikoko_token',value:token);", "try { await _storage.write(key:'cikoko_token',value:token); } catch (_) {}")
s = s.replace("token=null;profile=null;await _storage.delete(key:'cikoko_token');", "token=null;profile=null;clearBrowserTemporaryFiles();try { await _storage.delete(key:'cikoko_token'); } catch (_) {}")
# Remove the Android device unregister call in the browser but preserve server logout.
start = s.index('      // Detach this physical device')
end = s.index("      try{await call('logout'", start)
s = s[:start] + s[end:]
# Secure download/upload headers and same production API root preserved.
p.write_text(s)

photo = lib / 'cikoko_news_photo.dart'
if photo.exists():
    source = photo.read_text()
    source = "import 'browser_files.dart';\n" + source
    source = source.replace("import 'package:flutter/services.dart';\n", '')
    source = source.replace("  static const _channel = MethodChannel('cikoko/news_photo');\n", '')
    start = source.index('      final location = await _channel')
    end = source.index('    } catch', start)
    source = source[:start] + '''
      browserDownloadJpg(jpg, 'Cikoko-Berita-${widget.articleId}-${_index + 1}.jpg');
      if (mounted) setState(() => _message = 'Unduhan JPG dimulai.');
''' + source[end:]
    photo.write_text(source)

pubspec = project / 'pubspec.yaml'
s = pubspec.read_text()
if '  http_parser:' not in s:
    s = s.replace('  http: ^1.5.0\n', '  http: ^1.5.0\n  http_parser: ^4.1.0\n')
build_name = os.getenv('RELEASE_NAME', '2.6.31')
build_number = os.getenv('RELEASE_CODE', '2631')
if not re.fullmatch(r'\d+\.\d+\.\d+',build_name) or not build_number.isdigit():
    raise ValueError('Invalid Flutter web version')
s = re.sub(r'^version:.*$', f'version: {build_name}+{build_number}', s, flags=re.M)
pubspec.write_text(s)

# The exact role and review/PDF flows must remain present.
leave = (lib/'cikoko_ppsu_leave.dart').read_text()
for required in ['pjlp_review','pjlp_preview','pjlp_pdf','bool get lurah','pjlp_me','pjlp_list']:
    if required not in leave: raise RuntimeError('Missing leave contract: '+required)
main = (lib/'main.dart').read_text()
for required in ['V6BottomNavigation','V6Home','CikokoPpsuLeaveHub','Persetujuan Cuti PPSU']:
    if required not in main: raise RuntimeError('Missing original widget: '+required)

# PWA branding uses the original Android icon and logo.
web = project / 'web'
(web/'icons').mkdir(parents=True, exist_ok=True)
from PIL import Image
image = Image.open(project/'android/app/src/main/res/mipmap-xxxhdpi/ic_launcher.png').convert('RGBA')
for size in [180,192,512]:
    image.resize((size,size),Image.Resampling.LANCZOS).save(web/'icons'/f'Icon-{size}.png')
shutil.copyfile(web/'icons/Icon-192.png', web/'favicon.png')
manifest = {
  "name": "Cikoko Smart", "short_name":"Cikoko Smart", "id":"/app/",
  "start_url":"/app/", "scope":"/app/", "display":"standalone",
  "background_color":"#F4F9F6", "theme_color":"#084840",
  "lang":"id", "description":"Layanan digital Kelurahan Cikoko",
  "icons":[{"src":f"icons/Icon-{size}.png","sizes":f"{size}x{size}","type":"image/png","purpose":"any"} for size in [192,512]]
}
(web/'manifest.json').write_text(json.dumps(manifest, indent=2))
(web/'index.html').write_text('''<!DOCTYPE html>
<html lang="id">
<head>
  <base href="$FLUTTER_BASE_HREF">
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
  <meta name="theme-color" content="#084840">
  <meta name="apple-mobile-web-app-capable" content="yes">
  <meta name="apple-mobile-web-app-status-bar-style" content="default">
  <meta name="apple-mobile-web-app-title" content="Cikoko Smart">
  <meta name="referrer" content="same-origin">
  <link rel="apple-touch-icon" href="icons/Icon-180.png">
  <link rel="icon" href="favicon.png">
  <link rel="manifest" href="manifest.json">
  <title>Cikoko Smart</title>
  <style>body{margin:0;background:#F4F9F6;color:#0C1A48;font:14px -apple-system,BlinkMacSystemFont,sans-serif}#boot{position:fixed;inset:0;display:flex;align-items:center;justify-content:center;flex-direction:column;gap:12px;text-align:center;padding:24px}#boot img{width:88px;height:88px;border-radius:22px}#boot button{padding:11px 18px;border:0;border-radius:10px;background:#084840;color:white;font:inherit}</style>
</head>
<body>
  <div id="boot"><img src="icons/Icon-192.png" alt=""><strong>Cikoko Smart</strong><span id="boot-note">Memuat aplikasi…</span><button id="retry" hidden onclick="location.reload()">Coba lagi</button></div>
  <noscript>Aktifkan JavaScript untuk membuka Cikoko Smart.</noscript>
  <script>
    window.addEventListener('flutter-first-frame',()=>{document.getElementById('boot')?.remove();window.__cikokoReady=true;});
    setTimeout(()=>{if(!window.__cikokoReady){document.getElementById('boot-note').textContent='Aplikasi belum selesai dimuat. Periksa jaringan atau coba lagi.';document.getElementById('retry').hidden=false;}},25000);
    // Network-only worker. Never cache private API responses, photos or PDF.
    if('serviceWorker' in navigator){
      navigator.serviceWorker.register('sw.js',{scope:'/app/'}).catch(()=>{});
    }
  </script>
  <script src="flutter_bootstrap.js" async></script>
</body></html>
''')
(web/'flutter_bootstrap.js').write_text('''{{flutter_js}}
{{flutter_build_config}}
_flutter.loader.load({config:{canvasKitBaseUrl:"canvaskit/"}});
''')
worker = '''// Network-only service worker scoped to /app/. No private data caching.
self.addEventListener('install',()=>self.skipWaiting());
self.addEventListener('activate',e=>e.waitUntil(self.clients.claim()));
'''
(web/'sw.js').write_text(worker)
(web/'service-worker.js').write_text(worker)
(web/'.htaccess').write_text('''DirectoryIndex index.html
<IfModule mod_rewrite.c>
RewriteEngine Off
</IfModule>
<IfModule mod_headers.c>
Header always set X-Content-Type-Options "nosniff"
Header always set Referrer-Policy "same-origin"
Header always set Cache-Control "no-cache, must-revalidate"
</IfModule>
<IfModule mod_mime.c>
AddType application/wasm .wasm
AddType application/manifest+json .webmanifest
</IfModule>
''')
print('Ready: shared Flutter web source, no root site or mobile API changes.')
