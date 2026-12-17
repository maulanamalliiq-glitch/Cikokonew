<?php
declare(strict_types=1);
require_once __DIR__.'/../modules/service-requirements.php';
$services=array_slice(v3_content('layanan'),0,8);
$news=array_slice(v3_content('berita'),0,9);
$announcements=array_slice(v3_content('pengumuman'),0,8);
require_once __DIR__.'/../modules/innovation-catalog.php';
require_once __DIR__.'/../modules/jumantik-core.php';
$innovations=cki_list();
$accountHref=is_admin()?v3_path('admin'):(v3_logged_in()?v3_path('akun'):v3_path('login'));
$announcementCount=count($announcements);
v3_page_start('Beranda','home');
?>
<main id="main" class="ck-main">
<div id="beranda"></div>
<section class="ck-section" id="berita" aria-labelledby="news-heading">
 <div class="ck-section-heading"><div><div class="ck-overline">DARI KELURAHAN</div><h2 id="news-heading">Berita Terbaru</h2><p>Berita kegiatan dan perkembangan Cikoko. Geser kartu untuk melihat berita lainnya.</p></div><a class="ck-text-link" href="<?=v3_h(v3_path('kabar'))?>">Lihat semua berita ↗</a></div>
 <div class="ck-horizontal-cards ck-news-track" aria-label="Daftar berita terbaru">
 <?php if($news):foreach($news as $row):$id=(string)($row['id']??'');$safeId=preg_match('/^[A-Za-z0-9_-]{1,120}$/D',$id)?$id:'';?>
 <article class="ck-news-card"><div class="ck-news-cover"><?php if(!empty($row['image'])&&preg_match('~^assets/images/[a-zA-Z0-9._-]+\.(jpg|jpeg|png|webp)$~i',(string)$row['image'])):?><img src="<?=v3_h(v3_path((string)$row['image']))?>" alt="Dokumentasi <?=v3_h($row['title']??'berita')?>" loading="lazy"><?php else:?><div class="ck-empty-cover" aria-hidden="true">C</div><?php endif;?><span class="ck-news-label">BERITA</span></div><div class="ck-news-content"><small><?=v3_h(!empty($row['created_at'])&&strtotime((string)$row['created_at'])?date('d M Y',strtotime((string)$row['created_at'])):'Informasi Kelurahan')?></small><h3><?=v3_h($row['title']??'Berita Cikoko')?></h3><p><?=v3_h(excerpt((string)($row['body']??''),105))?></p><?php if($safeId!==''):?><a href="<?=v3_h(v3_path('berita/'.$safeId))?>">Lihat selengkapnya →</a><?php endif;?></div></article>
 <?php endforeach;else:?><article class="ck-news-card ck-empty-state"><b>Belum ada berita terbaru.</b><p>Publikasi admin kelurahan akan ditampilkan di sini.</p></article><?php endif;?>
 </div>
</section>
<section class="ck-section ck-announcements" id="pengumuman" aria-labelledby="announcement-heading">
 <div class="ck-section-heading"><div><div class="ck-overline">AGENDA & INFORMASI WARGA</div><h2 id="announcement-heading">Pengumuman &amp; Agenda</h2><p>Informasi terbaru yang diterbitkan oleh pengelola website.</p></div><span class="ck-caption-chip">Info resmi</span></div>
 <div class="ck-ticker" data-announcements data-interval="5000"><div class="ck-ticker-list">
 <?php if($announcements):foreach($announcements as $idx=>$item):
   $when=(string)($item['event_date']??$item['date']??$item['created_at']??'');
   $eventTime=(string)($item['time']??$item['event_time']??'');
   $eventLabel=$when!=='' && strtotime($when)!==false?date('d M Y',strtotime($when)):'Belum dijadwalkan';
   $title=(string)($item['title']??'Pengumuman');
   $safeId=(string)($item['id']??'');
   $detailLink=preg_match('/^[A-Za-z0-9_-]{1,120}$/D',$safeId)?v3_path('berita/'.$safeId):'#pengumuman';
 ?><article class="ck-ticker-item <?=$idx===0?'is-active':''?>" data-announcement-slide <?=$idx!==0?'inert':''?>><span class="ck-ticker-type">PENGUMUMAN <?=$idx+1?>/<?=$announcementCount?></span><div class="ck-ticker-row"><span><small>Tanggal</small><b><?=v3_h($eventLabel)?></b></span><span><small>Waktu</small><b><?=v3_h($eventTime!==''?$eventTime:'Lihat informasi')?></b></span><span class="ck-ticker-title"><small>Kegiatan / informasi</small><b><?=v3_h($title)?></b></span><a href="<?=v3_h($detailLink)?>" aria-label="Buka pengumuman <?=v3_h($title)?>">Baca detail ↗</a></div></article><?php endforeach;else:?>
 <article class="ck-ticker-item is-active" data-announcement-slide><span class="ck-ticker-type">PENGUMUMAN</span><div class="ck-ticker-row"><span><small>Tanggal</small><b>—</b></span><span><small>Waktu</small><b>—</b></span><span class="ck-ticker-title"><small>Kegiatan / informasi</small><b>Belum ada pengumuman baru.</b></span></div></article>
 <?php endif;?></div><div class="ck-ticker-controls"><button type="button" aria-label="Pengumuman sebelumnya" data-announcement-prev>←</button><span data-announcement-position>1 / <?=max(1,$announcementCount)?></span><button type="button" aria-label="Pengumuman berikutnya" data-announcement-next>→</button></div></div>
</section>
<?php require __DIR__.'/jumantik-status-card.php'; ?>
<section class="ck-section" id="bank-sampah" aria-labelledby="bank-sampah-heading">
 <div class="ck-section-heading"><h2 id="bank-sampah-heading">Bank Sampah</h2>

 </div>
 <p id="ck-bank-activity">Memuat penimbangan terbaru…</p>
 <script>
 (() => {
   const el = document.getElementById('ck-bank-activity');
   const fmt = new Intl.NumberFormat('id-ID', {maximumFractionDigits: 3});
   fetch(<?=json_encode(v3_path('mobile-api/bank_sampah_2610.php?action=public_activity'),JSON_HEX_TAG|JSON_HEX_AMP)?>)
     .then(response => { if (!response.ok) throw new Error(); return response.json(); })
     .then(data => {
       const items = Array.isArray(data.items) ? data.items : [];
       if (!items.length) { el.textContent = 'Belum ada penimbangan yang diterbitkan.'; return; }
       const list = document.createElement('ul');
       for (const item of items) {
         const li = document.createElement('li');
         li.textContent = item.date + ' · ' + fmt.format(Number(item.weight_kg)) + ' kg · ' + fmt.format(Number(item.entries)) + ' setoran';
         list.append(li);
       }
       el.replaceWith(list);
     })
     .catch(() => el.textContent = 'Ringkasan Bank Sampah belum tersedia.');
 })();
 </script>
</section>
<section class="ck-section ck-civic-services" aria-labelledby="ck-civic-heading">
 <div class="ck-section-heading"><h2 id="ck-civic-heading">Layanan Warga</h2><a href="#layanan" class="ck-text-link">Katalog layanan ↗</a></div>
 <div class="ck-civic-grid">
 <?php foreach ([
    ['◉','Jumantik Mandiri',v3_path('jumantik-mandiri')],
    ['◎','Jumantik RT/RW',v3_path('jumantik-rt-rw')],
    ['✦','Kerja Bakti',v3_logged_in()&&!is_admin()?v3_path('akun?module=report-kerja_bakti'):$accountHref],
    ['▤','Laporan Warga',v3_logged_in()&&!is_admin()?v3_path('akun?module=send-report'):$accountHref],
    ['♻','Bank Sampah',$accountHref],
    ['▧','Pelayanan Surat',$accountHref],
    ['◫','Laporan Petugas',$accountHref],
 ] as [$glyph,$name,$destination]):?>
  <a href="<?=v3_h($destination)?>"><span aria-hidden="true"><?=v3_h($glyph)?></span><strong><?=v3_h($name)?></strong></a>
 <?php endforeach;?>
  <button type="button" data-open-chat><span aria-hidden="true">…</span><strong>Hubungi Petugas</strong></button>
 </div>
</section>
<section class="ck-section" aria-labelledby="publikasi-kegiatan-heading">
 <div class="ck-section-heading"><div><h2 id="publikasi-kegiatan-heading">Publikasi Kegiatan Kelurahan</h2><p>Lihat hasil Kerja Bakti, Jumantik, dan laporan kegiatan yang sudah dikonfirmasi.</p></div><a href="<?=v3_h(v3_path('publikasi-kegiatan'))?>">Lihat publikasi ↗</a></div>
</section>
<section class="ck-section ck-services-section" id="layanan" aria-labelledby="services-heading">
 <div class="ck-section-heading"><div><div class="ck-overline">SATU PINTU UNTUK WARGA</div><h2 id="services-heading">Layanan Masyarakat Terpadu</h2><p>Pilih layanan yang Anda perlukan. Logo dan tautan mengikuti data resmi aplikasi.</p></div><a href="<?=v3_h($accountHref)?>" class="ck-text-link">Buka akun ↗</a></div>
 <div class="ck-api-message" id="ck-services-status" role="status">Memuat katalog layanan terbaru…</div>
 <div class="ck-service-grid" id="ck-api-services" data-api-services></div>
 <?php if(is_admin()): ?><p class="cksr-manage-shortcut"><a href="<?=v3_h(v3_path('admin?section=layanan#cksr-admin'))?>">⚙ Kelola pelayanan dan link persyaratan (Super Admin) →</a></p><?php endif; ?>
 <?php if($services):?><div class="ck-subheading"><b>Layanan administrasi kelurahan</b><small>Informasi yang dikelola oleh CMS website</small></div><div class="ck-local-services">
 <?php foreach($services as $idx=>$row):$id=(string)($row['id']??'');$safeId=preg_match('/^[A-Za-z0-9_-]{1,120}$/D',$id)?$id:'';?><a class="ck-local-service" data-ck-service-id="<?=v3_h('cms:'.$id)?>" href="<?=$safeId!==''?v3_h(v3_path('berita/'.$safeId)):v3_h($accountHref)?>"><span class="ck-local-icon" aria-hidden="true"><?=v3_h(['▤','⌂','◉','♧','▧','✦','▦','◷'][$idx%8])?></span><b><?=v3_h($row['title']??'Layanan Cikoko')?></b><small><?=v3_h(excerpt((string)($row['body']??''),75))?></small><i aria-hidden="true">↗</i></a><?php endforeach;?></div><?php endif;?>
</section>
<section class="ck-section" id="kos" aria-labelledby="kos-heading"><div class="ck-section-heading"><div><div class="ck-overline">PENDATAAN WILAYAH</div><h2 id="kos-heading">Rumah Kos Terverifikasi</h2><p>Hanya rumah kos yang telah dinyatakan terverifikasi dan dipublikasikan oleh petugas.</p></div><a class="ck-text-link" href="<?=v3_h(v3_path('kos'))?>">Lihat semua kos ↗</a></div>
<div class="ck-api-message" id="ck-kos-status" role="status">Memuat data kos terverifikasi…</div><div class="ck-horizontal-cards ck-kos-track" id="ck-kos-preview" data-kos-list data-limit="4"></div>
</section>

<section class="ck-section" id="berita-jumantik" aria-labelledby="jumantik-heading"><div class="ck-section-heading"><div><div class="ck-overline">LINGKUNGAN SEHAT</div><h2 id="jumantik-heading">Berita Jumantik RT/RW</h2><p>Hasil pemantauan jentik Jumantik RT/RW yang sudah diperiksa oleh Super Admin.</p></div><a class="ck-text-link" href="<?=v3_h(v3_path('berita-jumantik'))?>">Lihat semua berita Jumantik ↗</a></div>
<div class="ckj-tiles"><?php foreach(ckj_public_items(3) as $item):?><article class="ckj-card ckj-story"><img src="<?=v3_h($item['photo_url'])?>" alt="Dokumentasi Jumantik Cikoko" loading="lazy"><div><small>RT <?=v3_h($item['rt'])?> / RW <?=v3_h($item['rw'])?></small><h2>Pemeriksaan Jumantik <?=v3_h(date('d M Y',strtotime((string)$item['tanggal'])))?></h2><p>Jentik: <?=v3_h($item['jentik']==='ada'?'Ada':'Tidak')?></p></div></article><?php endforeach;?></div>
<?php if(!ckj_public_items(1)):?><div class="ckj-card"><p>Belum ada Berita Jumantik yang diterbitkan.</p></div><?php endif;?></section>
<section class="ck-section ck-profile-section" id="profil"><div class="ck-profile-copy"><div class="ck-overline">PROFIL WILAYAH</div><h2>Kenali Kelurahan Cikoko</h2><p>Kelurahan Cikoko merupakan bagian dari Kecamatan Pancoran, Kota Administrasi Jakarta Selatan. Temukan informasi wilayah, struktur pelayanan, dan program yang dikelola oleh kelurahan.</p><a href="https://www.google.com/maps/search/?api=1&amp;query=Kelurahan+Cikoko+Jakarta+Selatan" target="_blank" rel="noopener noreferrer" class="button ck-button-light">Lihat lokasi di peta ↗</a></div><div class="ck-profile-location"><span class="ck-map-symbol">⌖</span><b>Kantor Kelurahan Cikoko</b><small>Kecamatan Pancoran · Jakarta Selatan</small><span class="ck-location-pill">Peta lokasi tersedia ↗</span></div></section>
<section class="ck-section ck-help-section ck-ppid" id="ppid"><div><span class="ck-overline">INFORMASI PUBLIK</span><h2>PPID & Informasi Pelayanan</h2><p>Permohonan informasi dan pengaduan layanan dapat disampaikan melalui saluran resmi kelurahan. Dokumen hanya dipublikasikan setelah diverifikasi admin; jangan mengirim data identitas melalui kolom publik.</p></div><div class="ck-help-actions"><a class="button ck-button-light" href="<?=v3_h($accountHref)?>">Akun Layanan →</a><button class="button button-primary" type="button" data-open-chat>Hubungi Petugas ↗</button></div></section>
<section class="ck-section" id="inovasi"><div class="ck-section-heading"><div><div class="ck-overline">TERUS BERINOVASI</div><h2>Inovasi Kelurahan</h2><p>Program dan kegiatan yang dibagikan pengelola kelurahan.</p></div></div>
<div class="ck-innovation-grid"><?php if($innovations):foreach($innovations as $idx=>$item):?><?php $inovasiPhoto=(string)($item['image']??'');$inovasiSafe=preg_match('~^assets/images/[A-Za-z0-9._-]+\.(?:jpg|jpeg|png|webp)$~iD',$inovasiPhoto)?$inovasiPhoto:'';?><article class="ck-innovation-card"><?php if($inovasiSafe!==''):?><img class="ck-innovation-image" src="<?=v3_h(v3_path($inovasiSafe))?>" alt="Dokumentasi <?=v3_h($item['title']??'inovasi')?>" loading="lazy"><?php endif;?><span class="ck-innovation-number">INOVASI <?=str_pad((string)($idx+1),2,'0',STR_PAD_LEFT)?></span><div class="ck-innovation-decoration" aria-hidden="true">✧</div><h3><?=v3_h($item['title']??'Inovasi Kelurahan')?></h3><p><?=v3_h(excerpt((string)($item['summary']??$item['description']??$item['body']??''),170))?></p><a class="ck-innovation-action" href="<?=v3_h(v3_path('inovasi/'.(string)($item['slug']??'')))?>">Lihat Selengkapnya →</a></article><?php endforeach;else:?><div class="ck-blank-panel">Belum ada inovasi yang dipublikasikan admin.</div><?php endif;?></div></section>
<section class="ck-section ck-help-section" id="bantuan"><div><span class="ck-overline">BANTUAN & FAQ</span><h2>Butuh bantuan pelayanan?</h2><p>Anda dapat bertanya melalui chat website atau masuk ke akun untuk melihat informasi pengajuan. Chat pada website menggunakan penyimpanan pesan server, bukan pesan tiruan.</p></div><div class="ck-help-actions"><button class="button button-primary" type="button" data-open-chat>Hubungi Kami ↗</button><a class="button ck-button-light" href="<?=v3_h($accountHref)?>">Akun Cikoko Smart →</a></div></section>
<section class="ck-section ck-reviews-section" id="ulasan"><div class="ck-section-heading"><div><div class="ck-overline">PENILAIAN PENGGUNA</div><h2>Ulasan Cikoko Smart</h2><p>Ringkasan penilaian yang sama dengan aplikasi Android, diperbarui dari API publik.</p></div><a class="ck-text-link" href="<?=v3_h(v3_path('ulasan'))?>">Lihat seluruh ulasan ↗</a></div>
<div class="ck-review-layout"><div class="ck-review-total" id="ck-review-summary"><span class="ck-api-message">Mengambil data ulasan…</span></div><div class="ck-review-list" data-reviews-list data-limit="3"></div></div><div class="ck-review-help">Untuk memberikan atau memperbarui ulasan, masuk melalui aplikasi Cikoko Smart. Penilaian hanya dihitung sekali per akun; pembaruan tidak menambah jumlah akun pengulas.</div></section>
</main>
<script type="application/json" id="cksr-public-data"><?=json_encode(cksr_read(), JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT)?></script>
<?php v3_local_script('assets/js/cikoko-service-submenu.js'); ?>
<?php v3_page_end();
