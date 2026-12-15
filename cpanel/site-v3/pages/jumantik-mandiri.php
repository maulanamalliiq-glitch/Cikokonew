<?php
declare(strict_types=1);
v3_require_account();
if(is_admin()){http_response_code(403);v3_page_start('Jumantik Mandiri');echo '<main id="main" class="narrow-page"><h1>Akses tidak tersedia untuk Super Admin.</h1></main>';v3_page_end();exit;}
v3_page_start('Jumantik Mandiri');
?>
<main id="main" class="civic-inspection ckj-page"><div class="ckj-container"><div class="ckj-header"><p>PARTISIPASI MASYARAKAT</p><h1>Jumantik Mandiri</h1><span>Menu tersedia untuk semua akun selain Super Admin.</span></div><div class="ckj-card"><h2>Form Jumantik Mandiri sedang disiapkan</h2><p>Format laporan Jumantik Mandiri dan warga akan dibuat terpisah setelah formulir khusus petugas Jumantik RT/RW selesai diuji. Belum ada pengiriman laporan dari menu ini.</p><p>Form laporan petugas RT/RW tidak dapat diakses melalui menu ini.</p></div></div></main>
<?php v3_page_end();
