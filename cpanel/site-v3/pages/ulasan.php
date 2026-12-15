<?php
declare(strict_types=1);
v3_page_start('Ulasan Pengguna');
?><main id="main" class="ck-main ck-inner-page civic-reviews">
 <div class="ck-inner-hero"><div class="ck-overline">ASPIRASI & PELAYANAN</div><h1>Ulasan <em>Cikoko Smart</em></h1><p>Penilaian pengguna aplikasi yang sudah tersimpan di server. Identitas sensitif seperti nomor telepon, email, dan ID pengguna tidak ditampilkan ke publik.</p><a class="ck-text-link" href="<?=v3_h(v3_path())?>#ulasan">← Kembali ke beranda</a></div>
 <div class="ck-review-layout ck-review-full"><div class="ck-review-total" id="ck-review-summary"><span class="ck-api-message">Mengambil penilaian terbaru…</span></div><div class="ck-review-list" data-reviews-list data-limit="30"></div></div>
 <div class="ck-note">Memberi ulasan dilakukan melalui aplikasi Cikoko Smart menggunakan akun yang sudah login. Setiap akun memiliki satu ulasan aktif, dan dapat memperbarui ulasannya.</div>
</main><?php v3_page_end();
