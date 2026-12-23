<?php
declare(strict_types=1);
require_once __DIR__.'/../modules/jumantik-core.php';
v3_require_account();
$uid=(string)(portal_user()['id']??'');$role=portal_role();
$profile=ckj_profile($uid);
if(!ckj_is_staff($role) || !$profile || ($profile['role']??'')!==$role){http_response_code(403);v3_page_start('Akses Jumantik RT/RW');echo '<main class="narrow-page"><div class="ckj-card"><h1>Akses khusus petugas Jumantik RT/RW</h1><p>Form ini tidak tersedia untuk warga atau akun petugas lainnya.</p></div></main>';v3_page_end();exit;}
$error='';$success='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 require_once dirname(__DIR__,2).'/mobile-api/officer-identity.php';
 ck_identity_guard_web($role,$uid);
 if(!v3_csrf_valid())$error='Sesi formulir tidak valid. Muat ulang halaman.';
 else{try{$new=ckj_submit($profile,$_POST,$_FILES['foto1']??null);$success='Laporan berhasil diterima pada '.date('d M Y H:i',strtotime($new['waktu'])).' WIB dan menunggu pemeriksaan Super Admin.';}
 catch(InvalidArgumentException|DomainException $e){$error=$e->getMessage();}
 catch(Throwable $e){error_log('[Cikoko Jumantik web form] '.$e->getMessage());$error='Laporan belum dapat disimpan. Silakan coba lagi.';}}
}
$rw=ckj_wh((string)($profile['rw']??''));$rt=ckj_wh((string)($profile['rt']??''));$coordinator=ckj_coordinator($rw);
$chooseDate=(string)($_POST['tanggal']??date('Y-m-d'));$weekly=(string)($_POST['minggu_ke']??'');
v3_page_start('Laporan Jumantik RT/RW');
?>
<main id="main" class="civic-inspection ckj-page"><div class="ckj-container"><div class="ckj-header"><p>PEMERIKSAAN JENTIK KELURAHAN CIKOKO</p><h1>Laporan Jumantik RT/RW</h1><span>Form khusus petugas Jumantik Kelurahan Cikoko</span></div>
<?php if($error!==''):?><div class="ckj-alert error" role="alert"><?=v3_h($error)?></div><?php endif;?>
<?php if($success!==''):?><div class="ckj-alert success" role="status"><?=v3_h($success)?></div><?php endif;?>
<?php if($rt===''||$rw===''||$coordinator===''):?><div class="ckj-alert error" role="alert">RT/RW akun atau koordinator RW belum diatur. Hubungi Super Admin sebelum mengirim laporan.</div><?php endif;?>
<form class="ckj-card ckj-form" method="post" enctype="multipart/form-data"><input type="hidden" name="csrf" value="<?=v3_h(csrf())?>">
 <div class="ckj-grid">
  <label>Waktu (realtime)<input id="ckj-clock" readonly value="<?=v3_h(date('d-m-Y H:i:s'))?> WIB"></label>
  <label>Hari / tanggal pemeriksaan<input type="date" name="tanggal" required value="<?=v3_h($chooseDate)?>"></label>
  <label>Anggota<select name="anggota" required><option value="jumantik_rt" <?=$role==='jumantik_rt'?'selected':''?>>Jumantik RT</option><option value="jumantik_rw" <?=$role==='jumantik_rw'?'selected':''?>>Jumantik RW</option></select></label>
  <label>Petugas Koordinator<input readonly value="<?=v3_h($coordinator!==''?$coordinator:'Belum diatur Super Admin')?>"></label>
  <label>RT/RW akun<input readonly value="RT <?=v3_h($rt)?> / RW <?=v3_h($rw)?>"></label>
  <label>Minggu ke<input type="number" min="1" max="6" name="minggu_ke" required value="<?=v3_h($weekly)?>" placeholder="Contoh: 2"></label>
  <label class="ckj-full">Lokasi pemeriksaan<input name="lokasi" maxlength="220" required value="<?=v3_h($_POST['lokasi']??'')?>" placeholder="Contoh: lingkungan RW 03, area fasilitas umum"></label>
 </div>
 <h2>Hasil pemeriksaan</h2><div class="ckj-grid">
  <label>1. Tempat Umum Lainnya<select required name="tempat_umum_lainnya"><option value="">Pilih</option><option value="sudah" <?=($_POST['tempat_umum_lainnya']??'')==='sudah'?'selected':''?>>Sudah</option><option value="belum" <?=($_POST['tempat_umum_lainnya']??'')==='belum'?'selected':''?>>Belum</option></select></label>
  <label>2. Nama Kepala Keluarga (pemeriksaan)<select required name="nama_kepala_keluarga"><option value="">Pilih</option><option value="sudah" <?=($_POST['nama_kepala_keluarga']??'')==='sudah'?'selected':''?>>Sudah</option><option value="belum" <?=($_POST['nama_kepala_keluarga']??'')==='belum'?'selected':''?>>Belum</option></select></label>
  <label class="ckj-full">3. Alamat lengkap<input name="alamat_lengkap" maxlength="500" required value="<?=v3_h($_POST['alamat_lengkap']??'')?>" placeholder="Alamat pemeriksaan (hanya untuk admin, tidak dipublikasi)"></label>
  <label>4. Jentik<select name="jentik" required><option value="">Pilih</option><option value="ada" <?=($_POST['jentik']??'')==='ada'?'selected':''?>>Ada</option><option value="tidak" <?=($_POST['jentik']??'')==='tidak'?'selected':''?>>Tidak</option></select></label>
  <label>5. Lampiran foto 1 (kamera / galeri)<input type="file" name="foto1" accept="image/jpeg,image/png,image/webp" capture="environment" required><small>JPG, PNG, atau WebP. Maksimal 4 MB.</small></label>
 </div><p class="ckj-muted">Waktu pengiriman ditetapkan otomatis oleh server. Foto dan alamat pemeriksaan tidak ditampilkan ke publik sebelum pemeriksaan Super Admin.</p><button type="submit" class="button button-primary" <?=$coordinator===''||$rt===''||$rw===''?'disabled':''?>>Kirim laporan Jumantik</button>
</form><a class="ckj-link" href="<?=v3_h(v3_path('berita-jumantik'))?>">Lihat Berita Jumantik Cikoko →</a></div></main>
<script>(function(){const node=document.getElementById('ckj-clock');if(!node)return;const update=()=>{node.value=new Intl.DateTimeFormat('id-ID',{timeZone:'Asia/Jakarta',weekday:'long',day:'2-digit',month:'2-digit',year:'numeric',hour:'2-digit',minute:'2-digit',second:'2-digit',hour12:false}).format(new Date())+' WIB'};update();setInterval(update,1000)})();</script>
<?php v3_page_end();
