<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/roles-lib.php';

function v3_h(mixed $value): string { return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function v3_path(string $path=''): string { return url($path); }
function v3_content(string $type=''): array {
    $rows=db_read('content');
    if($type!=='') $rows=array_values(array_filter($rows,static fn($r)=>($r['type']??'')===$type));
    usort($rows,static fn($a,$b)=>strcmp((string)($b['created_at']??''),(string)($a['created_at']??'')));
    return $rows;
}
function v3_logged_in(): bool { return is_admin() || portal_role()!==''; }
function v3_display_name(): string { return is_admin()?'Administrator':(string)($_SESSION['portal_name']??'Pengguna Cikoko'); }
function v3_require_account(): void { if(!v3_logged_in()){header('Location: '.v3_path('login'),true,303);exit;} }
function v3_flash(string $kind,string $message): void { $_SESSION['v3_flash']=['kind'=>$kind,'message'=>$message]; }
function v3_take_flash(): ?array { $v=$_SESSION['v3_flash']??null;unset($_SESSION['v3_flash']);return is_array($v)?$v:null; }
function v3_page_start(string $title,string $active=''): void {
    $accountHref=is_admin()?v3_path('admin'):(v3_logged_in()?v3_path('kantor'):v3_path('login'));
    $accountLabel=is_admin()?'Super Admin':(v3_logged_in()?'Dashboard Saya':'Masuk');
    $home=v3_path();
    $logo=v3_path('assets/images/logo-cikoko-keren.jpg');
    $isAdmin=is_admin();
    ?>
<!doctype html><html lang="id"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="theme-color" content="#084840">
<link rel="manifest" href="<?=v3_h(v3_path('cikoko.webmanifest'))?>">
<link rel="apple-touch-icon" href="<?=v3_h(v3_path('assets/images/cikoko-icon-192.png'))?>">
<meta name="description" content="Kelurahan Cikoko, Kecamatan Pancoran. Layanan warga, berita, rumah kos terverifikasi, inovasi, dan informasi Cikoko Smart.">
<title><?=v3_h($title)?> · Cikoko Smart · Kelurahan Cikoko</title>
<?php // Website komplet: CSS dibaca langsung dari filesystem (tidak bergantung URL/static routing).
    $v3CompleteCss = dirname(__DIR__).'/assets/css/cikoko-website-complete.css';
    if (is_file($v3CompleteCss) && is_readable($v3CompleteCss)) {
        echo '<style id="cikoko-website-complete">';
        echo str_ireplace('</style', '<\/style', (string)file_get_contents($v3CompleteCss));
        echo '</style>';
    } else {
        error_log('[Cikoko Website] Stylesheet utama tidak ada: '.$v3CompleteCss);
    }
?>
<?php $ckjCss=dirname(__DIR__).'/assets/css/cikoko-jumantik-2605.css';
 if(is_file($ckjCss)&&is_readable($ckjCss)){echo '<style id="ckj-2605">'.str_ireplace('</style','<\/style',(string)file_get_contents($ckjCss)).'</style>';}
?>
<?php foreach ([
    'cikoko-design-tokens.css','cikoko-design.css',
    'cikoko-bank-admin-2633.css','cikoko-activity-public.css','cikoko-redesign-2636.css',
    'cikoko-public-layout-2636.css','cikoko-web-refresh.css',
] as $themeAsset) {
    $themeFile=dirname(__DIR__).'/assets/'.$themeAsset;
    if (is_readable($themeFile)) {
        echo '<style>'.str_ireplace('</style','<\/style',(string)file_get_contents($themeFile)).'</style>';
    }
} ?>
</head><body class="v3-site ck-sync civic-layout ck-web-refresh<?=$active==='home'?' ck-web-home':''?>" data-api="<?=v3_h(v3_path('mobile-api/index.php'))?>" data-site-root="<?=v3_h($home)?>" data-logged-in="<?=v3_logged_in()?'1':'0'?>">
<a class="skip-link" href="#main">Lewati navigasi</a>
<header class="masthead ck-header">
 <a class="brand" href="<?=v3_h($home)?>" aria-label="Beranda Cikoko Smart"><img src="<?=v3_h($logo)?>" alt="Logo Kelurahan Cikoko" width="44" height="44"><span><b>CIKOKO <em>SMART</em></b><small>Kelurahan Cikoko · Kecamatan Pancoran</small></span></a>
 <button class="menu-toggle" type="button" aria-label="Tampilkan menu" aria-expanded="false" data-menu-toggle>☰</button>
 <nav class="site-nav" aria-label="Navigasi utama">
  <a <?=$active==='home'?'aria-current="page"':''?> href="<?=v3_h($home)?>#beranda">Beranda</a>
  <a href="<?=v3_h($home)?>#layanan">Layanan</a>
  <a href="<?=v3_h(v3_path('publikasi-kegiatan'))?>">Laporan</a>
  <a href="<?=v3_h($home)?>#inovasi">Inovasi</a>
  <details class="ck-web-more">
    <summary>Informasi</summary>
    <div>
      <a href="<?=v3_h(v3_path('kabar'))?>">Berita &amp; agenda</a>
      <a href="<?=v3_h(v3_path('berita-jumantik'))?>">Berita Jumantik</a>
      <a href="<?=v3_h(v3_path('kos'))?>">Rumah kos</a>
      <a href="<?=v3_h($home)?>#profil">Profil Kelurahan</a>
      <a href="<?=v3_h($home)?>#ppid">Informasi publik</a>
      <a href="<?=v3_h($home)?>#kontak">Kontak</a>
      <?php if($isAdmin||in_array(portal_role(),['jumantik_rt','jumantik_rw','lurah','asn','pejabat'],true)):?>
        <a href="<?=v3_h(v3_path('jumantik-mingguan'))?>">Jumantik Mingguan</a>
      <?php endif; ?>
    </div>
  </details>
  <?php if(v3_logged_in() && !in_array(portal_role(),['warga','lurah'],true)):?>
    <a href="<?=v3_h(v3_path('verifikasi-petugas'))?>">Verifikasi Petugas</a>
  <?php endif;?>
  <a class="nav-login" href="<?=v3_h($accountHref)?>"><?=v3_h($accountLabel)?></a>
 </nav>
</header>
<?php
}
function v3_local_script(string $asset): void {
    if (!preg_match('~^assets/js/[a-zA-Z0-9_-]+\.js$~D', $asset)) return;
    $file=dirname(__DIR__).'/'.$asset;
    if (!is_file($file) || !is_readable($file)) { error_log('[Cikoko Website] JS hilang: '.$file); return; }
    echo '<script>';
    echo str_ireplace('</script', '<\/script', (string)file_get_contents($file));
    echo '</script>';
}
function v3_page_end(): void {
    $home=v3_path();$logged=v3_logged_in();$label=v3_display_name();
    ?>
<footer class="site-footer ck-footer" id="kontak"><div><a class="brand footer-brand" href="<?=v3_h($home)?>"><img src="<?=v3_h(v3_path('assets/images/logo-cikoko-keren.jpg'))?>" alt="Logo Cikoko"><span><b>Cikoko Smart</b><small>Kelurahan Cikoko · Pancoran</small></span></a><p>Informasi wilayah, pelayanan masyarakat, dan inovasi kelurahan dalam satu sumber data yang terhubung.</p></div><div><b>Informasi</b><a href="<?=v3_h($home)?>#ppid">Informasi publik</a><a href="<?=v3_h(v3_path('ulasan'))?>">Ulasan aplikasi</a></div><div><b>Kelurahan Cikoko</b><p>Kecamatan Pancoran, Jakarta Selatan</p><p>Senin–Kamis 07.30–16.00 WIB<br>Jumat 07.30–16.30 WIB</p><a href="https://www.google.com/maps/search/?api=1&amp;query=Kantor+Kelurahan+Cikoko+Jakarta+Selatan" target="_blank" rel="noopener noreferrer">Lihat peta kantor ↗</a></div></footer>
<div class="copyright">© <?=date('Y')?> Kelurahan Cikoko · Cikoko Smart</div>
<nav class="ck-bottom-nav" aria-label="Navigasi aplikasi versi website">
 <a href="<?=v3_h($home)?>#layanan"><span aria-hidden="true">▦</span>Layanan</a>
 <a href="<?=v3_h($home)?>#inovasi"><span aria-hidden="true">✧</span>Inovasi</a>
 <a class="ck-bottom-home" href="<?=v3_h($home)?>#beranda"><span aria-hidden="true">⌂</span>Beranda</a>
 <a href="<?=v3_h(v3_path('publikasi-kegiatan'))?>"><span aria-hidden="true">▤</span>Laporan</a>
 <a href="<?=v3_h($logged?v3_path('kantor'):v3_path('login'))?>"><span aria-hidden="true">◉</span>Akun</a>
</nav>
<button type="button" class="ck-chat-floating" data-open-chat aria-label="Buka chat dengan petugas">☏ <span>Hubungi Kami</span></button>
<div class="ck-chat-overlay" id="ck-chat-overlay" hidden>
 <section class="ck-chat-dialog" role="dialog" aria-modal="true" aria-labelledby="ck-chat-title" data-chat-api="<?=v3_h(v3_path('mobile-api/web_chat.php'))?>">
 <header><div><b id="ck-chat-title">Pesan Kelurahan Cikoko</b><small>Chat website • petugas membalas pada jam kerja</small></div><button type="button" aria-label="Tutup chat" data-close-chat>✕</button></header>
 <div class="ck-chat-messages" id="ck-chat-messages" role="log" aria-live="polite"><p class="ck-muted">Riwayat chat akan ditampilkan di sini.</p></div>
 <form class="ck-chat-compose" id="ck-chat-form"><input name="name" maxlength="120" required placeholder="Nama pengirim" value="<?=v3_h($logged?$label:'')?>" <?=$logged?'readonly':''?>><input name="contact" maxlength="120" placeholder="Kontak (opsional)" autocomplete="off"><textarea name="message" minlength="5" maxlength="2500" required rows="3" placeholder="Tulis pesan minimal 5 karakter…"></textarea><input type="text" name="website" tabindex="-1" autocomplete="off" aria-hidden="true" class="ck-honeypot"><p class="ck-chat-status" id="ck-chat-status" role="status"></p><button type="submit" class="button button-primary">Kirim pesan →</button></form>
 </section>
</div>
<?php v3_local_script('assets/js/site.js');
      v3_local_script('assets/js/cikoko-sync.js');
      v3_local_script('assets/js/cikoko-web-refresh.js');
      if(!empty($GLOBALS['v3_admin_workspace'])) {
          v3_local_script('assets/js/cikoko-admin-workspace.js');
          v3_local_script('assets/js/cikoko-admin-chat.js');
      }
?>
</body></html>
<?php
}
function v3_flash_html(): void { $f=v3_take_flash();if($f)echo '<div class="notice notice-'.v3_h($f['kind']??'info').'" role="status">'.v3_h($f['message']??'').'</div>'; }
function v3_csrf_valid(): bool { return isset($_POST['csrf'])&&hash_equals(csrf(),(string)$_POST['csrf']); }
