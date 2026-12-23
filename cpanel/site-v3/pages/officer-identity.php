<?php
declare(strict_types=1);

v3_require_account();
require_once __DIR__.'/../modules/portal-gateway.php';
require_once dirname(__DIR__,2).'/mobile-api/bootstrap.php';
require_once dirname(__DIR__,2).'/mobile-api/officer-identity.php';

$actor=ck_portal_actor();
if(!$actor){header('Location: '.v3_path('login'),true,303);exit;}
$db=mobile_db();
if(isset($_GET['action'])){
    $method=$_SERVER['REQUEST_METHOD']??'GET';
    if($method==='POST'){
        $token=(string)($_SERVER['HTTP_X_CIKOKO_CSRF']??$_POST['csrf']??'');
        if(!hash_equals(csrf(),$token)) mobile_error('Sesi formulir berakhir. Muat ulang halaman.',419);
    }
    ck_identity_dispatch((string)$_GET['action'],$method,$db,$actor);
}
header('Cache-Control: private, no-store');
v3_page_start('Verifikasi Petugas');
?>
<main id="main" class="ck-main narrow-page">
<section class="ck-section" id="ck-identity" data-endpoint="<?=v3_h(v3_path('verifikasi-petugas'))?>" data-csrf="<?=v3_h(csrf())?>">
<h1>Verifikasi Petugas</h1>
<p role="status" id="ck-identity-message">Memuat status…</p>
<img id="ck-identity-profile-photo" alt="Foto profil yang disetujui" width="96" hidden>
<form id="ck-identity-upload" hidden enctype="multipart/form-data">
 <p>Unggah foto KTP yang terbaca dan selfie yang akan digunakan untuk foto profil. Ukuran maksimal 2 MB per foto.</p>
 <label>Foto KTP <input type="file" name="ktp" accept="image/jpeg,image/png,image/webp"></label>
 <label>Foto selfie <input type="file" name="selfie" accept="image/jpeg,image/png,image/webp"></label>
 <button type="submit" class="button button-primary">Ajukan verifikasi</button>
</form>
<div id="ck-identity-queue" hidden><h2>Pengajuan menunggu persetujuan</h2><div id="ck-identity-items"></div></div>
</section>
</main>
<?php v3_local_script('assets/js/cikoko-officer-identity.js'); v3_page_end();
