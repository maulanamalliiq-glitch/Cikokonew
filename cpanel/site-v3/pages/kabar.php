<?php
declare(strict_types=1);
$news=v3_content('berita');
$announcements=v3_content('pengumuman');
$all=array_merge(array_map(static fn($x)=>$x+['label'=>'PENGUMUMAN'],$announcements),array_map(static fn($x)=>$x+['label'=>'BERITA'],$news));
usort($all,static fn($a,$b)=>strcmp((string)($b['created_at']??''),(string)($a['created_at']??'')));
v3_page_start('Berita & Pengumuman');
?><main id="main" class="civic-directory civic-news">
 <header class="civic-directory-head">
  <div><span class="civic-kicker">Informasi kelurahan</span><h1>Berita dan Pengumuman</h1><p>Informasi terbaru yang diterbitkan Kelurahan Cikoko.</p></div>
  <a class="civic-action civic-action-outline" href="<?=v3_h(v3_path())?>#berita">Kembali ke beranda</a>
 </header>
 <section class="ck-news-list-page civic-news-grid" aria-label="Daftar berita dan pengumuman">
 <?php if($all):foreach($all as $row):
  $id=(string)($row['id']??'');$safeId=preg_match('/^[A-Za-z0-9_-]{1,120}$/D',$id)?$id:'';
  $image=(string)($row['image']??'');$safeImage=preg_match('~^assets/images/[a-zA-Z0-9._-]+\.(jpg|jpeg|png|webp)$~i',$image)?$image:'';
 ?><article class="ck-news-card"><div class="ck-news-cover"><?php if($safeImage!==''):?><img src="<?=v3_h(v3_path($safeImage))?>" alt="Dokumentasi <?=v3_h($row['title']??'informasi')?>" loading="lazy"><?php else:?><div class="ck-empty-cover" aria-hidden="true">C</div><?php endif;?><span class="ck-news-label"><?=v3_h($row['label'])?></span></div><div class="ck-news-content"><small><?=v3_h(!empty($row['created_at'])&&strtotime((string)$row['created_at'])?date('d M Y',strtotime((string)$row['created_at'])):'Informasi kelurahan')?></small><h3><?=v3_h($row['title']??'Informasi Cikoko')?></h3><p><?=v3_h(excerpt((string)($row['body']??''),155))?></p><?php if($safeId!==''):?><a href="<?=v3_h(v3_path('berita/'.$safeId))?>">Baca selengkapnya →</a><?php endif;?></div></article>
 <?php endforeach;else:?><div class="ck-blank-panel">Belum ada berita atau pengumuman yang diterbitkan.</div><?php endif;?></section>
</main><?php v3_page_end();
