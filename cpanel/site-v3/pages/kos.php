<?php
declare(strict_types=1);
v3_page_start('Rumah Kos Terverifikasi','kos');
?>
<main id="main" class="civic-directory civic-kos">
 <header class="civic-directory-head">
  <div>
   <span class="civic-kicker">Direktori wilayah</span>
   <h1>Rumah Kos Terverifikasi</h1>
   <p>Cari rumah kos yang sudah diperiksa dan diizinkan tampil untuk publik.</p>
  </div>
  <a class="civic-action civic-action-outline" href="<?=v3_h(v3_path())?>#kos">Kembali ke beranda</a>
 </header>
 <section aria-label="Pencarian dan daftar rumah kos">
  <div class="civic-directory-tools">
   <div class="civic-search">
    <label for="ck-kos-search">Cari nama kos, RT, atau RW</label>
    <input id="ck-kos-search" type="search" placeholder="Contoh: RW 03" autocomplete="off">
   </div>
   <div class="ck-kos-statistics" id="ck-kos-statistics" aria-label="Ringkasan rumah kos"></div>
  </div>
  <div class="ck-api-message" id="ck-kos-status" role="status">Memuat data rumah kos terverifikasi…</div>
  <div class="ck-all-kos civic-results" data-kos-list data-limit="300"></div>
 </section>
</main>
<?php v3_page_end();
