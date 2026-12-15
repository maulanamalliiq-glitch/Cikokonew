<?php
$id=(string)($GLOBALS['v3_news_id']??'');$item=null;foreach(v3_content() as $r)if(($r['id']??'')===$id)$item=$r;
if(!$item){http_response_code(404);v3_page_start('Informasi tidak ditemukan');echo '<main id="main" class="narrow-page"><div class="empty-state"><h1>Informasi tidak ditemukan</h1><a class="button button-primary" href="'.v3_h(v3_path()).'">Kembali ke beranda</a></div></main>';v3_page_end();return;}
$type=(string)($item['type']??'berita');
$backSection=match($type){'layanan'=>'layanan','pengumuman'=>'pengumuman',default=>'berita'};
$backLabel=match($type){'layanan'=>'layanan','pengumuman'=>'pengumuman',default=>'berita'};
$gallery=[];
if($type==='berita'){
  $paths=is_array($item['images']??null)?$item['images']:[];
  if(is_string($item['image']??null)) $paths[]=$item['image'];
  foreach($paths as $path){
    if(!is_string($path))continue;
    if(str_starts_with($path,'https://datawebs.my.id/'))$path=substr($path,strlen('https://datawebs.my.id/'));
    if(!preg_match('~^assets/images/(?:[A-Za-z0-9_-]+/)*[A-Za-z0-9._-]+\.(?:jpe?g|png|webp)$~iD',$path))continue;
    $gallery[$path]=v3_path($path);
    if(count($gallery)===5)break;
  }
}
v3_page_start((string)($item['title']??'Informasi'));
?><main id="main" class="detail-page"><a class="back-link" href="<?=v3_h(v3_path().'#'.$backSection)?>">← Kembali ke <?=v3_h($backLabel)?></a><article class="detail-article"><p class="eyebrow"><?=v3_h(strtoupper((string)($item['type']??'INFORMASI')))?></p><h1><?=v3_h($item['title']??'')?></h1><p class="detail-date"><?=v3_h(date('d F Y',strtotime($item['created_at']??'now')))?></p><?php if($gallery):?>
 <div class="civic-photo-gallery" data-civic-gallery>
 <?php foreach(array_values($gallery) as $index=>$url):?>
  <a href="<?=v3_h($url)?>" aria-label="Buka foto berita <?=$index+1?>">
   <img src="<?=v3_h($url)?>" alt="Foto berita <?=$index+1?>"><span aria-hidden="true">Lihat foto ⤢</span>
  </a>
 <?php endforeach;?>
 </div>
 <dialog class="civic-photo-dialog" data-civic-photo aria-labelledby="civic-photo-title">
  <div class="civic-photo-toolbar"><strong id="civic-photo-title">Foto berita</strong><button type="button" data-photo-close>Tutup</button></div>
  <div class="civic-photo-viewport"><img alt="Foto berita ukuran penuh"></div>
  <div class="civic-photo-toolbar">
   <button type="button" data-photo-prev>Sebelumnya</button>
   <button type="button" data-photo-next>Berikutnya</button>
   <button type="button" data-photo-zoom aria-pressed="false">Perbesar</button>
   <button type="button" data-photo-download>Unduh JPG</button>
   <button type="button" data-photo-share hidden>Bagikan</button>
  </div>
  <p role="status"></p>
 </dialog>
 <?php v3_local_script('assets/js/cikoko-news-photo-2636.js'); ?>
 <?php elseif(!empty($item['image'])):?><img src="<?=v3_h(v3_path((string)$item['image']))?>" alt="Foto informasi" class="detail-image"><?php endif;?><div class="detail-copy"><?=nl2br(v3_h($item['body']??''))?></div><?php if(!empty($item['link'])):?><a class="button button-primary" href="<?=v3_h($item['link'])?>" target="_blank" rel="noopener">Buka tautan terkait ↗</a><?php endif;?></article></main><?php v3_page_end();
