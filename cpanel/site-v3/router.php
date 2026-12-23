<?php
declare(strict_types=1);
require_once __DIR__.'/bootstrap.php';
$path=trim((string)parse_url($_SERVER['REQUEST_URI']??'/',PHP_URL_PATH),'/');
if($path==='cikoko.webmanifest'){
 header('Content-Type: application/manifest+json; charset=utf-8');
 header('Cache-Control: public, max-age=3600');
 readfile(dirname(__DIR__).'/cikoko.webmanifest');
 exit;
}
$aliases=['index.php'=>'home','login.php'=>'login','masuk'=>'login','daftar.php'=>'daftar','register'=>'daftar','logout.php'=>'keluar','logout'=>'keluar','keluar'=>'keluar','portal.php'=>'akun','akun'=>'akun','admin.php'=>'admin','admin'=>'admin','ahli-waris/index.php'=>'waris','profil'=>'profil','layanan'=>'layanan','berita'=>'berita','informasi'=>'berita','pengumuman'=>'berita','inovasi'=>'inovasi','kontak'=>'kontak','kabar'=>'kabar','kos'=>'kos','ulasan'=>'ulasan','status-integrasi'=>'status-integrasi','dashboard'=>'akun','kantor'=>'kantor','kantor-api'=>'kantor-api'];
if(isset($aliases[$path])){
 $target=$aliases[$path];
 if(in_array($target,['profil','layanan','berita','inovasi','kontak'],true)){header('Location: '.v3_path().'#'.$target,true,302);exit;}
 if($target==='keluar'){$token=$_POST['csrf']??'';if($_SERVER['REQUEST_METHOD']==='POST'&&hash_equals(csrf(),(string)$token)){$_SESSION=[];session_regenerate_id(true);}header('Location: '.v3_path(),true,303);exit;}
 if($target==='home')$path='';else $path=$target;
}
if(preg_match('~^berita/([A-Za-z0-9_-]{1,120})$~',$path,$m)){$GLOBALS['v3_news_id']=$m[1];$path='berita-detail';}
if(preg_match('~^inovasi/([A-Za-z0-9_-]{1,120})$~',$path,$m)){$GLOBALS['v3_innovation_slug']=$m[1];$path='inovasi-detail';}
if($path===''||$path==='home'){require __DIR__.'/pages/home.php';exit;}
// Alias tanpa .php. Untuk alamat .php, .htaccess mengizinkan file langsung.
if($path==='editor-aplikasi'||$path==='editor-aplikasi.php'){require dirname(__DIR__).'/editor-aplikasi.php';exit;}
// Legacy /kantor bookmarks are routed to the same canonical account workspace.
// Redirect without changing sessions, API method rules or permissions.
if($path==='kantor'){
 if(!v3_logged_in()){header('Location: '.v3_path('login'),true,302);exit;}
 header('Location: '.v3_path(is_admin()?'admin?section=laporan':'akun'),true,302);exit;
}
if($path==='verifikasi-petugas'){require __DIR__.'/pages/officer-identity.php';exit;}
if($path==='kantor-api'){require __DIR__.'/pages/portal-api.php';exit;}
if($path==='login'){require __DIR__.'/pages/login.php';exit;}
if($path==='daftar'){require __DIR__.'/pages/register.php';exit;}
if($path==='akun' && is_admin()){
 header('Location: '.v3_path('admin?section=laporan'),true,302);exit;
}
if($path==='akun' && !isset($_GET['tab'])){
 // All non-admin roles use the same Mobile API portal, without the /kantor page.
 require __DIR__.'/pages/portal-hub.php';exit;
}
if($path==='akun'||$path==='waris'){require __DIR__.'/pages/account.php';exit;}
if($path==='penugasan-asn'){require __DIR__.'/pages/asn-assignments.php';exit;}
if($path==='admin'){require __DIR__.'/pages/admin.php';exit;}
if($path==='kabar'){require __DIR__.'/pages/kabar.php';exit;}
if($path==='kos'){require __DIR__.'/pages/kos.php';exit;}
if($path==='publikasi-kegiatan'){require __DIR__.'/pages/activity-public.php';exit;}
if($path==='berita-jumantik'){require __DIR__.'/pages/berita-jumantik.php';exit;}
if($path==='jumantik-mingguan'){require __DIR__.'/pages/jumantik-weekly.php';exit;}
if($path==='jumantik-rt-rw'){require __DIR__.'/pages/jumantik-report.php';exit;}
if($path==='jumantik-mandiri'){require __DIR__.'/pages/jumantik-mandiri.php';exit;}
if($path==='ulasan'){require __DIR__.'/pages/ulasan.php';exit;}
if($path==='status-integrasi'){require __DIR__.'/pages/integrasi.php';exit;}
if($path==='berita-detail'){require __DIR__.'/pages/detail.php';exit;}
if($path==='inovasi-detail'){require __DIR__.'/pages/innovation-detail.php';exit;}
if($path==='lampiran'){require __DIR__.'/pages/attachment.php';exit;}
http_response_code(404);v3_page_start('Halaman tidak ditemukan');echo '<main id="main" class="narrow-page"><div class="empty-state"><span>404</span><h1>Halaman tidak ditemukan</h1><p>Alamat yang Anda buka tidak tersedia.</p><a class="button button-primary" href="'.v3_h(v3_path()).'">Kembali ke beranda</a></div></main>';v3_page_end();
