<?php
declare(strict_types=1);
require_once __DIR__.'/../modules/jumantik-core.php';
$items=ckj_public_items(60);
v3_page_start('Berita Jumantik Cikoko');
?>
<main id="main" class="ckj-page"><div class="ckj-container"><div class="ckj-header"><p>PANTAUAN LINGKUNGAN · KELURAHAN CIKOKO</p><h1>Berita Jumantik Cikoko</h1><span>Hasil pemeriksaan Jumantik RT/RW yang telah diperiksa dan dipublikasikan Super Admin.</span></div>
<?php if(!$items):?><div class="ckj-card"><h2>Belum ada berita Jumantik yang diterbitkan</h2><p>Laporan masuk diperiksa terlebih dahulu untuk melindungi data warga.</p></div><?php else:?><div class="ckj-tiles">
<?php foreach($items as $item):?><article class="ckj-card ckj-story">
 <img src="<?=v3_h($item['photo_url'])?>" alt="Dokumentasi lingkungan pemeriksaan Jumantik" loading="lazy">
 <div><small>RT <?=v3_h($item['rt'])?> / RW <?=v3_h($item['rw'])?> · Minggu ke-<?= (int)$item['minggu_ke'] ?></small>
  <h2>Pemeriksaan Jentik <?=v3_h(date('d M Y',strtotime((string)$item['tanggal'])))?></h2>
  <p>Hasil pemeriksaan: <strong>Jentik <?=v3_h($item['jentik']==='ada'?'ada':'tidak ditemukan')?></strong>.</p>
  <p>Tempat umum: <?=v3_h(ucfirst((string)($item['tempat_umum_lainnya']??'Tidak dicatat')))?></p>
 </div>
</article><?php endforeach;?></div><?php endif;?>
<p class="ckj-muted">Nama dan alamat lengkap kepala keluarga tidak dipublikasikan. Laporan resmi disimpan pada sistem petugas.</p></div></main>
<?php v3_page_end();
