<?php
declare(strict_types=1);
require __DIR__.'/lib.php';
require_once __DIR__.'/app-designer-schema-2620.php';
$layout = cikoko_ui_published_2620();
$home = $layout['pages']['Dashboard'] ?? cikoko_ui_default_page_2620('Dashboard');
$sections = [];
// Public homepage reuses the existing CMS and account routes, never a second database.
$news=array_slice(entries('berita'),0,3);
$announcements=array_slice(entries('pengumuman'),0,2);
$services=array_slice(entries('layanan'),0,6);
$slides=[];
foreach(db_read('cikoko_home_slides') as $row){
 $name=is_array($row)?(string)($row['name']??''):'';
 if(preg_match('/^[a-f0-9]{40}\.(jpg|png|webp)$/D',$name))$slides[]=url('mobile-api/index.php?action=home_slide_photo&name='.rawurlencode($name));
 if(count($slides)>=5)break;
}
$logo=ap_logo();
$accountPath='login.php';
$accountLabel='Masuk Akun';
if(is_admin()){
    $accountPath='admin.php';
    $accountLabel='Dashboard Admin';
}elseif(!empty($_SESSION['portal_uid']) && !empty($_SESSION['portal_role'])){
    $accountPath='portal.php';
    $accountLabel='Buka Akun';
}
header('Content-Type: text/html; charset=utf-8');
?><!doctype html>
<html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#12366f"><meta name="description" content="Layanan dan informasi resmi Kelurahan Cikoko, Kecamatan Pancoran, Jakarta Selatan.">
<title>Cikoko SmartAPP — Kelurahan Cikoko</title>
<link rel="stylesheet" href="<?=esc(url('assets/cikoko-smartapp-home-2546.css'))?>"><?=cikoko_design_styles(url())?></head>
<body class="cs-app" data-ck-role="warga"><a class="cs-skip" href="#cs-main">Langsung ke isi</a>
<header class="cs-topbar"><div class="cs-topbar-inner">
<a class="cs-brand" href="<?=esc(url())?>"><img src="<?=esc($logo)?>" width="46" height="46" alt="Logo Kelurahan Cikoko"><span><strong>Cikoko SmartAPP</strong><small>Portal Kelurahan Cikoko</small></span></a>
<nav class="cs-desktop-nav" aria-label="Navigasi utama"><a href="<?=esc(url())?>" aria-current="page">Beranda</a><a href="<?=esc(url('page.php?p=profil'))?>">Tentang Kami</a><a href="<?=esc(url('listing.php?type=layanan'))?>">Layanan</a><a href="<?=esc(url('informasi.php'))?>">Informasi</a><a href="<?=esc(url('inovasi.php'))?>">Inovasi</a></nav>
<a class="cs-login" href="<?=esc(url($accountPath))?>"><?=esc($accountLabel)?> ↗</a>
</div></header>
<main id="cs-main" class="cs-shell" data-layout-revision="<?=(int)$layout['revision']?>">
<?php if ($home['title'] !== '' || $home['description'] !== '' || $home['blocks']): ?>
<section class="cs-section">
  <?php if ($home['title'] !== ''): ?><h2><?=esc($home['title'])?></h2><?php endif; ?>
  <?php if ($home['description'] !== ''): ?><p><?=esc($home['description'])?></p><?php endif; ?>
  <?php foreach ($home['blocks'] as $block): ?>
    <?php if (!$block['visible']) continue; ?>
    <?php if ($block['type'] === 'heading'): ?>
      <h2 style="color:<?=esc($home['accent'])?>"><?=esc($block['title'])?></h2>
    <?php elseif ($block['type'] === 'text'): ?>
      <p><?=esc($block['body'])?></p>
    <?php elseif ($block['type'] === 'card'): ?>
      <article class="cs-news"><?php if ($block['title'] !== ''): ?><h3><?=esc($block['title'])?></h3><?php endif; ?>
        <p><?=esc($block['body'])?></p>
      </article>
    <?php elseif ($block['type'] === 'spacer'): ?>
      <div aria-hidden="true" style="height:<?=max(8,min(100,(int)($block['height']??16)))?>px"></div>
    <?php endif; ?>
  <?php endforeach; ?>
</section>
<?php endif; ?>
<?php ob_start(); ?>
<section class="cs-hero"><div class="cs-hero-text">
<span class="cs-kicker"><span class="cs-dot"></span> Informasi dan pelayanan masyarakat</span>
<h1>Kelurahan Cikoko</h1>
<p>Akses informasi kelurahan, layanan administrasi dan kegiatan warga melalui portal yang terhubung dengan layanan resmi.</p>
<div class="cs-hero-actions"><a class="cs-btn cs-primary" href="<?=esc(url('listing.php?type=layanan'))?>">Ajukan Layanan →</a><a class="cs-btn cs-outline" href="<?=esc(url('portal.php'))?>">Akun Warga</a></div>
</div><div class="cs-hero-media" data-gallery>
<?php if($slides):foreach($slides as $i=>$src):?><img class="cs-hero-slide<?=$i===0?' is-active':''?>" src="<?=esc($src)?>" alt="Dokumentasi Cikoko <?=($i+1)?>" data-slide loading="<?=$i===0?'eager':'lazy'?>">
<?php endforeach;else:?><img class="cs-hero-slide is-active" src="<?=esc(url('assets/cikoko-kantor.jpg'))?>" alt="Kantor Kelurahan Cikoko" fetchpriority="high"><?php endif;?>
<div class="cs-hero-caption"><b>◆</b><div><strong>Kelurahan Cikoko</strong><small>Kecamatan Pancoran, Jakarta Selatan</small></div></div></div></section>
<?php $sections['hero'] = ob_get_clean(); ob_start(); ?>
<section class="cs-section" id="surat">
  <div class="cs-heading"><div><h2>Status Pelayanan Surat</h2></div></div>
  <div class="cs-account-status">
    <p>Lihat status pengajuan surat dalam akun Anda.</p>
    <a class="cs-more" href="<?=esc(url($accountPath))?>"><?=esc($accountLabel)?></a>
  </div>
</section>
<?php $sections['letters'] = ob_get_clean(); ob_start(); ?>
<section class="cs-section" data-cs-bank="<?=esc(url('mobile-api/bank_sampah_public_2618.php'))?>">
  <div class="cs-heading"><div><h2>Total Tahunan Bank Sampah Cikoko</h2></div></div>
  <div class="cs-bank">
    <p data-cs-bank-status role="status">Rekap tahunan sedang dimuat.</p>
    <dl class="cs-bank-values" hidden></dl>
  </div>
</section>
<?php $sections['bank_annual'] = ob_get_clean(); ob_start(); ?>
<section class="cs-section" id="layanan"><div class="cs-heading"><div><span class="cs-eyebrow">AKSES LAYANAN</span><h2>Layanan Masyarakat Terpadu</h2><p>Pilih layanan dan ikuti persyaratan yang tercantum.</p></div><a class="cs-more" href="<?=esc(url('listing.php?type=layanan'))?>">Seluruh Layanan ↗</a></div><div class="cs-service-grid" data-cs-services="<?=esc(url('mobile-api/index.php?action=integrated_services_public'))?>">
<?php if($services):foreach($services as $i=>$item):
$id=(string)($item['id']??'');
$href=$id!==''&&preg_match('/^[A-Za-z0-9_-]{1,120}$/D',$id)?url('detail.php?id='.rawurlencode($id)):url('listing.php?type=layanan');
$icons=['▣','▤','◇','♧','◉','▦'];?>
<a class="cs-service" href="<?=esc($href)?>"><span class="cs-service-icon"><?=esc($icons[$i%6])?></span><strong><?=esc((string)($item['title']??'Layanan Kelurahan'))?></strong><small><?=esc(excerpt((string)($item['body']??''),95))?></small><span class="cs-service-arrow">→</span></a>
<?php endforeach;else:?><a class="cs-service" href="<?=esc(url('listing.php?type=layanan'))?>"><span class="cs-service-icon">▣</span><strong>Daftar Pelayanan</strong><small>Informasi terbaru dari Kelurahan Cikoko.</small>→</a><?php endif;?>
</div></section>
<?php $sections['integrated_services'] = ob_get_clean(); ob_start(); ?>
<section class="cs-section" id="berita">
<div class="cs-heading"><div><h2>Berita Terbaru</h2></div><a class="cs-more" href="<?=esc(url('informasi.php?type=berita'))?>">Lihat Semua ↗</a></div>
<div class="cs-news-grid">
<?php foreach($news as $item): ?><article class="cs-news"><h3><?=esc((string)($item['title']??'Berita Kelurahan'))?></h3><p><?=esc(excerpt((string)($item['body']??''),135))?></p></article><?php endforeach; ?>
<?php if(!$news): ?><div class="cs-news">Belum ada berita yang dipublikasikan.</div><?php endif; ?>
</div></section>
<?php $sections['news'] = ob_get_clean(); ob_start(); ?>
<section class="cs-section" id="informasi">
<div class="cs-heading"><div><h2>Pengumuman &amp; Agenda</h2></div><a class="cs-more" href="<?=esc(url('informasi.php'))?>">Lihat Semua ↗</a></div>
<div class="cs-news-grid">
<?php foreach($announcements as $item): ?><article class="cs-news"><h3><?=esc((string)($item['title']??'Pengumuman'))?></h3><p><?=esc(excerpt((string)($item['body']??''),135))?></p></article><?php endforeach; ?>
<?php if(!$announcements): ?><div class="cs-news">Belum ada pengumuman terbaru.</div><?php endif; ?>
</div></section>
<?php $sections['announcement'] = ob_get_clean(); ob_start(); ?>
<section class="cs-section" id="inovasi"><div class="cs-heading"><div><h2>Inovasi Kelurahan</h2></div><a class="cs-more" href="<?=esc(url('inovasi.php'))?>">Lihat Semua ↗</a></div></section>
<?php $sections['innovation'] = ob_get_clean();
foreach ($home['sections'] as $section) {
    $key = $section['key'];
    if (isset($sections[$key]) && ($section['visible'] || $key === 'letters')) {
        echo $sections[$key];
    }
}
?>
<section class="cs-help"><div class="cs-help-icon">♧</div><div><h2>Butuh Bantuan Pelayanan?</h2><p>Petugas kelurahan dapat membantu Anda menggunakan aplikasi dan layanan masyarakat.</p></div><a href="<?=esc(url('page.php?p=kontak'))?>">Hubungi Kelurahan ↗</a></section></main>
<footer class="cs-footer"><span><img src="<?=esc($logo)?>" width="30" height="30" alt=""> Kelurahan Cikoko · Kecamatan Pancoran</span><small>© <?=date('Y')?> Cikoko SmartAPP</small></footer>
<nav class="cs-mobile-nav" aria-label="Navigasi bawah">
<a href="<?=esc(url('listing.php?type=layanan'))?>"><span>▦</span>Layanan</a>
<a href="<?=esc(url('inovasi.php'))?>"><span>✧</span>Inovasi</a>
<a class="cs-center" href="<?=esc(url())?>" aria-current="page"><span>⌂</span>Beranda</a>
<a href="<?=esc(url('portal.php'))?>"><span>▤</span>Laporan</a>
<a href="<?=esc(url($accountPath))?>"><span>♙</span>Profil</a>
</nav>
<script src="<?=esc(url('assets/cikoko-smartapp-home-2546.js'))?>" defer></script>
<script src="<?=esc(url('assets/cikoko-home-data.js'))?>" defer></script>
</body></html>
