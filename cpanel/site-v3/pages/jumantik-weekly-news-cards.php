<?php
require_once dirname(__DIR__,2).'/mobile-api/jumantik-public-summary.php';
require_once dirname(__DIR__,2).'/mobile-api/jumantik-weekly-news-core.php';
try {
    $weeklyNews=ckjw_public_news(ckj_summary_db(),$weeklyNewsLimit??2);
} catch (Throwable $e) {
    error_log('[Berita mingguan Jumantik] '.get_class($e));
    $weeklyNews=null;
}
?>
<style>
.ck-weekly-news-grid { display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,330px),1fr));gap:1rem; }
.ck-weekly-news { border:1px solid #d5e5e1;border-radius:14px;overflow:hidden;background:white;color:#163a36;min-width:0; }
.ck-weekly-news-gallery { display:flex;overflow:auto;scroll-snap-type:x mandatory; }
.ck-weekly-news-gallery figure { margin:0;flex:0 0 100%;scroll-snap-align:start; }
.ck-weekly-news-gallery img { width:100%;height:clamp(180px,24vw,260px);object-fit:cover;display:block; }
.ck-weekly-news-gallery figcaption { padding:.35rem .75rem; }
.ck-weekly-news-body { padding:1rem; }
.ck-weekly-news-body h3 { margin:0 0 .5rem; }
</style>
<?php if($weeklyNews===null):?><p>Berita mingguan belum tersedia.</p>
<?php elseif(!$weeklyNews):?><p>Belum ada rekap mingguan yang diterbitkan.</p>
<?php else:?><div class="ck-weekly-news-grid">
<?php foreach($weeklyNews as $news):?>
 <article class="ck-weekly-news">
  <?php if($news['photos']):?>
  <div class="ck-weekly-news-gallery" tabindex="0" aria-label="Galeri foto Jumantik, geser ke samping">
   <?php foreach($news['photos'] as $index=>$id):?><figure>
    <img src="<?=v3_h(v3_path('mobile-api/jumantik-weekly-news.php?foto='.rawurlencode($id)))?>" alt="Foto dokumentasi pemeriksaan <?=($index+1)?>" loading="lazy">
    <figcaption><?=($index+1)?> / <?=count($news['photos'])?><?=count($news['photos'])>1?' · Geser untuk melihat foto lainnya':''?></figcaption>
   </figure><?php endforeach;?>
  </div><?php endif;?>
  <div class="ck-weekly-news-body">
   <h3>Pemeriksaan Jumantik RT <?=sprintf('%02d',$news['rt'])?>/RW <?=sprintf('%02d',$news['rw'])?></h3>
   <p><?=v3_h($news['monday'])?> – <?=v3_h($news['sunday'])?> · Terverifikasi Kasipem</p>
   <p><?=$news['checked']?> bangunan diperiksa · <?=$news['positive']?> positif jentik · ABJ <?=$news['abj']===null?'—':number_format($news['abj'],2,',','.').'%'?></p>
  </div>
 </article>
<?php endforeach;?>
</div><?php endif;?>
