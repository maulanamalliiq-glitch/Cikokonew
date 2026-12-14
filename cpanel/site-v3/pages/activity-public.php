<?php
declare(strict_types=1);

$manage=($_GET['kelola']??'')==='1';
if($manage) need_admin();
require_once dirname(__DIR__,2).'/mobile-api/bootstrap.php';
require_once dirname(__DIR__,2).'/mobile-api/permissions.php';
require_once dirname(__DIR__,2).'/mobile-api/governance_review.php';
require_once dirname(__DIR__,2).'/mobile-api/activity_publications.php';
if($manage) header('Cache-Control: private, no-store');

$category='';
$error='';
$saved=false;
$items=[];$offset=0;$hasMore=false;
$jumantikMandiri=[];
$labels=ck_activity_categories();
try {
    $category=ck_activity_category((string)($_GET['jenis']??''));
    $db=mobile_db();
    if(($_SERVER['REQUEST_METHOD']??'GET')==='POST'){
        if(!$manage){http_response_code(405);exit;}
        csrf_check();
        ck_activity_decide($db,['user_id'=>'admin','user_role'=>'admin'],$_POST);
        header('Location: '.v3_path('publikasi-kegiatan?kelola=1&tersimpan=1&jenis='.rawurlencode($category)),true,303);
        exit;
    }
    $saved=$manage&&($_GET['tersimpan']??'')==='1';
    $offset=ck_activity_offset($_GET['offset']??0);
    $items=$manage?ck_activity_list($db,$category,null,$offset):ck_activity_public($db,$category,$offset);
    $hasMore=count($items)>50;
    $items=array_slice($items,0,50);
    if(!$manage&&($category===''||$category==='jumantik')){
        try{
            $jumantikMandiri=$db->query('SELECT waktu,kegiatan,published_at FROM mobile_jumantik_mandiri_2607
                WHERE status="published" AND published_at IS NOT NULL
                ORDER BY published_at DESC,id DESC LIMIT 30')->fetchAll(PDO::FETCH_ASSOC);
        }catch(PDOException $exception){
            error_log('[Cikoko publikasi Jumantik Mandiri] '.$exception->getMessage());
        }
    }
}catch(InvalidArgumentException $exception){
    $error=$exception->getMessage();
}catch(Throwable $exception){
    error_log('[Cikoko publikasi web] '.$exception->getMessage());
    $error='Daftar belum dapat dimuat. Silakan coba lagi.';
}
$title=$manage?'Konfirmasi Publikasi Laporan':'Publikasi Kegiatan Kelurahan';
v3_page_start($title);
?>
<link rel="stylesheet" href="<?=v3_h(v3_path('assets/cikoko-activity-public.css'))?>">
<main id="main" class="ck-pub">
    <header class="ck-pub-hero">
        <h1><?=v3_h($title)?></h1>
        <p><?=$manage?'Periksa laporan pada modul asal. Tulis dan tinjau ringkasan sebelum mengonfirmasi publikasi.':'Hasil kegiatan warga dan petugas yang sudah dikonfirmasi Admin Utama.'?></p>
        <?php if($manage):?><a href="<?=v3_h(v3_path('admin?section=laporan'))?>">Kembali ke panel laporan</a><?php endif;?>
    </header>
    <nav class="ck-pub-tabs" aria-label="Jenis kegiatan">
        <?php foreach([''=>'Semua modul']+$labels as $key=>$label):
            $query=http_build_query(($manage?['kelola'=>'1']:[])+['jenis'=>$key]);?>
        <a <?=$category===$key?'aria-current="page"':''?> href="<?=v3_h(v3_path('publikasi-kegiatan?'.$query))?>"><?=v3_h($label)?></a>
        <?php endforeach;?>
    </nav>
    <?php if($saved):?><p role="status" class="ck-pub-note">Perubahan status laporan tersimpan.</p><?php endif;?>
    <?php if($error):?><p role="alert" class="ck-pub-note"><?=v3_h($error)?></p><?php endif;?>
    <?php if($category===''||$category==='jumantik'):?>
    <div class="ck-pub-links">
        <a href="<?=v3_h(v3_path($manage?'admin?section=jumantik':'berita-jumantik'))?>">
            <?=$manage?'Verifikasi Jumantik RT/RW':'Berita Jumantik RT/RW'?> →
        </a>
        <?php if(!$manage):?><a href="#jumantik-mandiri-publik">Jumantik Mandiri →</a><?php endif;?>
    </div>
    <?php endif;?>
    <section class="ck-pub-list" aria-label="Daftar laporan">
        <?php if(!$items&&!$error):?><p class="ck-pub-note">Belum ada laporan pada modul ini.</p><?php endif;?>
        <?php foreach($items as $row):?>
        <article class="ck-pub-card">
            <p class="ck-pub-meta"><?=v3_h($labels[$row['category']]??'Laporan kegiatan')?></p>
            <?php if($manage):?>
                <h2>Laporan #<?=(int)$row['id']?></h2>
                <p class="ck-pub-meta"><?=v3_h($row['created_at'])?> · <?=v3_h($row['published_at']?'Terbit':$row['status'])?></p>
                <?php if($row['report_text']!==null):?><p><?=v3_h($row['report_text'])?></p><?php endif;?>
                <details>
                    <summary>Tinjau ringkasan dan keputusan</summary>
                    <form method="post" class="ck-pub-form">
                        <input type="hidden" name="csrf" value="<?=v3_h(csrf())?>">
                        <input type="hidden" name="source" value="<?=v3_h($row['source'])?>">
                        <input type="hidden" name="id" value="<?=(int)$row['id']?>">
                        <label>Judul publik<input name="title" maxlength="140" value="<?=v3_h($row['title']??'')?>"></label>
                        <label>Ringkasan publik<textarea name="summary" maxlength="1500" rows="4"><?=v3_h($row['summary']??'')?></textarea></label>
                        <p class="ck-pub-meta">Jangan masukkan identitas, alamat rumah, nomor HP, atau data pribadi warga.</p>
                        <label>Alasan jika ditolak<textarea name="reason" maxlength="800" rows="2"></textarea></label>
                        <div class="ck-pub-actions">
                            <button class="button button-primary" name="decision" value="publish">Konfirmasi &amp; terbitkan</button>
                            <button class="button button-outline" name="decision" value="reject">Tolak</button>
                            <?php if($row['published_at']):?><button class="button button-outline" name="decision" value="withdraw">Tarik publikasi</button><?php endif;?>
                        </div>
                    </form>
                </details>
            <?php else:?>
                <h2><?=v3_h($row['title'])?></h2>
                <p><?=v3_h($row['summary'])?></p>
                <p class="ck-pub-meta">Diterbitkan <?=v3_h($row['published_at'])?></p>
            <?php endif;?>
        </article>
        <?php endforeach;?>
    </section>
    <?php if($offset>0||$hasMore):?>
    <nav class="ck-pub-tabs" aria-label="Halaman laporan">
        <?php $base=($manage?['kelola'=>'1']:[])+['jenis'=>$category];?>
        <?php if($offset>0):?><a href="<?=v3_h(v3_path('publikasi-kegiatan?'.http_build_query($base+['offset'=>max(0,$offset-50)])))?>">← Sebelumnya</a><?php endif;?>
        <?php if($hasMore):?><a href="<?=v3_h(v3_path('publikasi-kegiatan?'.http_build_query($base+['offset'=>$offset+50])))?>">Berikutnya →</a><?php endif;?>
    </nav>
    <?php endif;?>
    <?php if(!$manage&&($category===''||$category==='jumantik')):?>
    <section id="jumantik-mandiri-publik">
        <h2>Jumantik Mandiri Warga</h2>
        <?php if(!$jumantikMandiri):?><p>Belum ada hasil Jumantik Mandiri yang dipublikasikan.</p><?php endif;?>
        <div class="ck-pub-list">
            <?php foreach($jumantikMandiri as $row):?>
            <article class="ck-pub-card"><h3>Pemeriksaan Jumantik Mandiri</h3>
                <p>Kegiatan <?=$row['kegiatan']==='sudah_terlaksana'?'sudah terlaksana':'belum terlaksana'?>.</p>
                <p class="ck-pub-meta">Pemeriksaan <?=v3_h($row['waktu'])?> WIB</p>
            </article>
            <?php endforeach;?>
        </div>
    </section>
    <?php endif;?>
</main>
<?php v3_page_end(); ?>
