<?php
declare(strict_types=1);
require_once __DIR__.'/../modules/innovation-catalog.php';
$slug=(string)($GLOBALS['v3_innovation_slug']??'');
$innovation=cki_find($slug);
if(!$innovation){http_response_code(404);v3_page_start('Inovasi tidak ditemukan');echo '<main class="narrow-page"><div class="empty-state"><h1>Inovasi tidak ditemukan</h1><p>Halaman inovasi yang diminta belum tersedia.</p><a href="'.v3_h(v3_path()).'#inovasi">Kembali ke Inovasi</a></div></main>';v3_page_end();return;}
$photos=$innovation['images'];$extra=$innovation['extra_image'];$wa=$innovation['whatsapp'];
$waLink=$wa?'https://wa.me/'.$wa.'?text='.rawurlencode('Halo, saya ingin bertanya mengenai inovasi '.$innovation['title'].' Kelurahan Cikoko.') : '';
v3_page_start($innovation['title'].' - Inovasi Cikoko');
?><link rel="stylesheet" href="<?=v3_h(v3_path('assets/css/cikoko-innovation-detail.css'))?>">
<main class="ckin-detail" id="main">
 <nav class="ckin-breadcrumb"><a href="<?=v3_h(v3_path())?>">Beranda</a><span>›</span><a href="<?=v3_h(v3_path())?>#inovasi">Inovasi</a><span>›</span><span><?=v3_h($innovation['title'])?></span></nav>
 <article class="ckin-article">
  <div class="ckin-slideshow" data-cki-slider aria-label="Galeri foto inovasi">
   <?php if($photos):foreach($photos as $i=>$image):?><figure class="ckin-slide <?=$i===0?'is-active':''?>" data-cki-slide <?=$i!==0?'hidden':''?>><img src="<?=v3_h(v3_path($image))?>" alt="Foto <?=($i+1)?> - <?=v3_h($innovation['title'])?>" <?=$i===0?'fetchpriority="high"':'loading="lazy"'?>><figcaption>Dokumentasi <?=v3_h($innovation['title'])?></figcaption></figure><?php endforeach;?>
   <?php else:?><div class="ckin-slide ckin-placeholder is-active"><span aria-hidden="true">✧</span><p>Dokumentasi foto belum ditambahkan.</p></div><?php endif;?>
   <?php if(count($photos)>1):?><div class="ckin-slider-controls"><button type="button" data-cki-prev aria-label="Foto sebelumnya">‹</button><span data-cki-counter aria-live="polite">1 / <?=count($photos)?></span><button type="button" data-cki-next aria-label="Foto berikutnya">›</button></div><div class="ckin-dots"><?php foreach($photos as $i=>$v):?><button type="button" data-cki-dot="<?=$i?>" aria-label="Tampilkan foto <?=($i+1)?>" <?=$i===0?'aria-current="true"':''?>></button><?php endforeach;?></div><?php endif;?>
  </div>
  <div class="ckin-contents"><span class="ckin-eyebrow">INOVASI KELURAHAN CIKOKO</span><h1><?=v3_h($innovation['title'])?></h1>
   <?php if($innovation['summary']):?><p class="ckin-lead"><?=nl2br(v3_h($innovation['summary']))?></p><?php endif;?>
   <?php if($innovation['body']):?><div class="ckin-copy"><?=nl2br(v3_h($innovation['body']))?></div><?php endif;?>
   <?php if($extra):?><figure class="ckin-secondary"><img src="<?=v3_h(v3_path($extra))?>" loading="lazy" alt="Dokumentasi tambahan <?=v3_h($innovation['title'])?>"></figure><?php endif;?>
   <?php if($innovation['extra_text']):?><div class="ckin-copy"><?=nl2br(v3_h($innovation['extra_text']))?></div><?php endif;?>
   <section class="ckin-contact"><h2>Informasi dan Lokasi</h2><?php if($innovation['address']):?><div class="ckin-address"><strong>Alamat Lengkap</strong><p><?=nl2br(v3_h($innovation['address']))?></p></div><?php else:?><p>Alamat akan dilengkapi pengelola inovasi.</p><?php endif;?>
   <?php if($waLink):?><a class="ckin-whatsapp" href="<?=v3_h($waLink)?>" target="_blank" rel="noopener noreferrer" aria-label="Hubungi WhatsApp inovasi"><svg xmlns="http://www.w3.org/2000/svg" width="23" height="23" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20.4 11.2a8.4 8.4 0 0 1-12.5 7.4L3.5 20l1.4-4.4a8.4 8.4 0 1 1 15.5-4.4Z"/><path d="M8.5 8.2c.1 3.2 4.1 7.1 7.1 7.3l1.5-1.6-2.2-1.3-1.1 1c-1.4-.7-2.2-1.5-2.9-2.9l1-1.1-1.4-2.2-2 0.8Z"/></svg> Hubungi melalui WhatsApp</a><?php else:?><p>Nomor WhatsApp belum ditambahkan pengelola.</p><?php endif;?></section>
  </div>
 </article>
</main>
<script src="<?=v3_h(v3_path('assets/js/cikoko-innovation-detail.js'))?>" defer></script>
<?php v3_page_end(); ?>
