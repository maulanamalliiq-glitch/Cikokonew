<?php
require __DIR__.'/lib.php';
$defaults=[
 ['slug'=>'eco-edu-wisata-ciliwung','title'=>'ECO EDU WISATA CILIWUNG','summary'=>'Edukasi lingkungan dan wisata berbasis masyarakat di bantaran Sungai Ciliwung.','body'=>'','image'=>''],
 ['slug'=>'cikoko-bio-farm-education','title'=>'CIKOKO BIO FARM EDUCATION','summary'=>'Edukasi pertanian perkotaan di Kelurahan Cikoko.','body'=>'','image'=>''],
 ['slug'=>'kampung-inggris','title'=>'KAMPUNG INGGRIS','summary'=>'Pembelajaran bahasa Inggris bagi masyarakat Cikoko.','body'=>'','image'=>''],
];
$rows=db_read('cikoko_innovations');$by=[];foreach($rows as $r)if(isset($r['slug']))$by[$r['slug']]=$r;$items=array_map(fn($r)=>array_merge($r,$by[$r['slug']]??[]),$defaults);
function innovation_image_url($image):string {
 $image=(string)$image;
 if(preg_match('~^https://[^\\s]+$~',$image))return $image;
 if(preg_match('~^assets/images/inovasi-[a-f0-9]{32}\\.(jpg|png|webp)$~',$image))return '/'.$image;
 return '';
}
$slug=(string)($_GET['id']??'');$selected=null;foreach($items as $row)if($row['slug']===$slug)$selected=$row;
?><!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Inovasi Kelurahan Cikoko</title><style>*{box-sizing:border-box}body{margin:0;background:#f2f7fc;font:14px system-ui,sans-serif;color:#12365b}header{padding:20px;background:#11365c;color:#fff}header a{color:#fff}main{max-width:1000px;margin:20px auto;padding:0 16px}h1{font-size:24px}h2{font-size:19px}.grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(275px,1fr));gap:16px}.card{background:white;border:1px solid #deebf4;border-radius:14px;overflow:hidden;padding:18px}.card img{width:100%;height:180px;object-fit:cover;border-radius:10px}.desc{color:#536b80;line-height:1.6;white-space:pre-wrap}.btn{background:#236bd7;color:#fff;padding:10px 14px;border-radius:9px;display:inline-block;text-decoration:none}</style><?=cikoko_design_styles(url())?></head><body data-ck-role="warga"><header><b>Kelurahan Cikoko · Inovasi</b> <a style="float:right" href="index.php">Beranda</a></header><main><?php if($selected):?><a href="inovasi.php">← Semua Inovasi</a><article class="card" style="margin-top:16px"><?php if(innovation_image_url($selected['image']??'')!==''):?><img src="<?=esc(innovation_image_url($selected['image']))?>" alt="Sampul inovasi"><?php endif;?><h1><?=esc($selected['title'])?></h1><p class="desc"><?=esc($selected['body']?:$selected['summary'])?></p></article><?php else:?><h1>Inovasi Kelurahan Cikoko</h1><p class="desc">Program inovasi pelayanan masyarakat dan lingkungan Kelurahan Cikoko.</p><div class="grid"><?php foreach($items as $r):?><article class="card"><?php if(innovation_image_url($r['image']??'')!==''):?><img src="<?=esc(innovation_image_url($r['image']))?>" alt="Sampul inovasi"><?php endif;?><h2><?=esc($r['title'])?></h2><p class="desc"><?=esc($r['summary'])?></p><a class="btn" href="inovasi.php?id=<?=urlencode($r['slug'])?>">Lihat Selengkapnya</a></article><?php endforeach;?></div><?php endif;?></main></body></html>
