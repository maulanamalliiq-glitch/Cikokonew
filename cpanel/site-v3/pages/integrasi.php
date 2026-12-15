<?php
declare(strict_types=1);
need_admin();
v3_page_start('Status Integrasi Website & Aplikasi');
?><main id="main" class="civic-office ck-main ck-inner-page">
 <div class="ck-inner-hero"><div class="ck-overline">KHUSUS ADMINISTRATOR</div><h1>Status <em>Integrasi</em></h1><p>Ringkasan konektivitas dan ketersediaan layanan digital Kelurahan Cikoko.</p><a class="ck-text-link" href="<?=v3_h(v3_path('admin?section=integrasi'))?>">← Kembali ke panel admin</a></div>
 <section class="ck-integration-admin"><div class="ck-section-heading"><div><h2>Diagnostik API Publik</h2><p>Informasi berikut menunjukkan status layanan utama yang digunakan pada website dan aplikasi.</p></div><button type="button" class="button button-primary" data-check-integration>Periksa ulang ↻</button></div>
 <div class="ck-integrity-grid" data-integration-status><p>Menyiapkan pemeriksaan…</p></div>
 <div class="ck-note"><b>Informasi:</b> hasil pemeriksaan digunakan sebagai indikator kondisi layanan dan pemeliharaan sistem.</div></section>
</main><?php v3_page_end();
