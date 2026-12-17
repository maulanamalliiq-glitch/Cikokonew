<?php
declare(strict_types=1);
require_once __DIR__.'/../modules/jumantik-core.php';
$items=ckj_public_items(60);
v3_page_start('Berita Jumantik Cikoko','jumantik');
?>
<main id="main" class="civic-directory civic-jumantik">
 <header class="civic-directory-head">
  <div>
   <span class="civic-kicker">Pantauan lingkungan</span>
   <h1>Berita Jumantik Cikoko</h1>
   <p>Hasil pemeriksaan jentik RT/RW yang sudah dikonfirmasi dan diterbitkan.</p>
  </div>
  <a class="civic-action civic-action-outline" href="<?=v3_h(v3_path('publikasi-kegiatan?jenis=jumantik'))?>">Publikasi kegiatan ↗</a>
 </header>
 <section aria-label="Rekap mingguan terverifikasi">
  <h2>Berita mingguan RT/RW</h2>
  <?php $weeklyNewsLimit=60; require __DIR__.'/jumantik-weekly-news-cards.php'; ?>
 </section>
 <section aria-labelledby="civic-jumantik-results">
  <header class="civic-section-head"><h2 id="civic-jumantik-results">Arsip berita pemeriksaan</h2></header>
  <?php if(!$items):?>
   <p class="civic-empty">Belum ada hasil pemeriksaan yang diterbitkan.</p>
  <?php else:?>
   <div class="civic-results">
   <?php foreach($items as $item):
       $hasLarvae=$item['jentik']==='ada';
       $date=strtotime((string)$item['tanggal']);
   ?>
    <article class="civic-result">
     <?php if(!empty($item['photo_url'])):?>
      <img src="<?=v3_h($item['photo_url'])?>" alt="Dokumentasi lingkungan pemeriksaan Jumantik" loading="lazy">
     <?php endif;?>
     <div class="civic-result-body">
      <div class="civic-result-labels"><span class="civic-status <?=$hasLarvae?'civic-status-alert':''?>"><?=$hasLarvae?'Jentik ditemukan':'Jentik tidak ditemukan'?></span></div>
      <h3>Pemeriksaan <?=v3_h($date?date('d M Y',$date):'Jumantik')?></h3>
      <dl class="civic-facts">
       <div><dt>Wilayah</dt><dd>RT <?=v3_h($item['rt'])?> / RW <?=v3_h($item['rw'])?></dd></div>
       <div><dt>Periode</dt><dd>Minggu ke-<?= (int)$item['minggu_ke'] ?></dd></div>
       <div><dt>Tempat umum</dt><dd><?=v3_h(ucfirst((string)($item['tempat_umum_lainnya']??'Tidak dicatat')))?></dd></div>
      </dl>
     </div>
    </article>
   <?php endforeach;?>
   </div>
  <?php endif;?>
 </section>
</main>
<?php v3_page_end();
