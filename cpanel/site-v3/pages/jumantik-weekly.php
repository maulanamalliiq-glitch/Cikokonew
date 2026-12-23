<?php
declare(strict_types=1);

require_once dirname(__DIR__,2).'/mobile-api/jumantik-weekly-core.php';
$native=defined('CKJW_NATIVE_API');
if ($native) {
    require_once dirname(__DIR__,2).'/mobile-api/bootstrap.php';
    $session=mobile_auth();
    $role=(string)$session['user_role'];
    $admin=$role==='admin';
    $uid=(string)$session['user_id'];
} else {
    v3_require_account();
    $admin=is_admin();
    $role=portal_role();
    $uid=(string)(portal_user()['id']??'');
}
$monitor=!$admin&&ckjw_can_monitor($role);
if (!$admin&&!$monitor && !in_array($role,['jumantik_rt','jumantik_rw'],true)) {
    if ($native) mobile_error('Akses khusus petugas Jumantik dan pejabat pemantau.',403);
    http_response_code(403);
    exit('Akses khusus petugas Jumantik dan pejabat pemantau.');
}
require_once dirname(__DIR__,2).'/mobile-api/bootstrap.php';
require_once dirname(__DIR__,2).'/mobile-api/jumantik-weekly-pdf.php';
header('Cache-Control: private, no-store');
header('X-Content-Type-Options: nosniff');
$db=mobile_db();
require_once dirname(__DIR__,2).'/mobile-api/jumantik-weekly-news-core.php';
ckjw_schema($db);
ckjw_news_schema($db);
require_once dirname(__DIR__,2).'/mobile-api/asn-assignment-core.php';
cikoko_asn_schema($db);
$actor=($admin||$monitor)?null:ckjw_assignment($db,$uid);
$asnProfile=$role==='asn'?cikoko_asn_assignment($db,$uid):null;
if ($role==='asn' && !in_array($asnProfile,['lurah','sekkel','kasikesra','staf_kesra'],true)) {
    if ($native) mobile_error('Akun ini belum memiliki akses pemantauan Jumantik.',403);
    http_response_code(403);
    exit('Akun ini belum memiliki akses pemantauan Jumantik.');
}
$kasikesra=cikoko_asn_holder($db,'kasikesra');
$isKasikesra=$role==='asn' && $kasikesra && (string)$kasikesra['id']===$uid;
$date=(string)($_GET['tanggal']??(new DateTimeImmutable('today',new DateTimeZone('Asia/Jakarta')))->format('Y-m-d'));
$action=(string)($_POST['action']??'');
$error='';
$current='jumantik-mingguan';
try {
    [$monday,$sunday,$thursday]=ckjw_range($date);
    $rw=($admin||$monitor)?ckjw_integer($_GET['rw']??1,1,5):($actor['rw']??0);
    $rows=$rw?ckjw_rows($db,$rw,$monday):[];
    $lock=$db->prepare('SELECT document FROM ckjw_periods WHERE rw=? AND monday=?');
    $lock->execute([$rw,$monday]);
    $document=$lock->fetchColumn();
    $review=ckjw_review($db,$rw,$monday);
    $status=is_string($document) && $review['status']==='draft'?'archive':$review['status'];
    $coordinator=ckjw_coordinator($db,$rw);
    $canRecap=$admin||$monitor||($actor['role']??'')==='jumantik_rw';
    $scope=$admin||$actor?ckjw_case_scope($admin,$actor):null;

    if (isset($_GET['bukti'])) {
        if (!$scope) { http_response_code(403); exit; }
        [$where,$params]=$scope;
        $q=$db->prepare("SELECT image FROM ckjw_dbd WHERE id=? AND ($where)");
        $q->execute([ckjw_integer($_GET['bukti'],1,PHP_INT_MAX),...$params]);
        $bytes=$q->fetchColumn();
        if (!is_string($bytes)) { http_response_code(404); exit; }
        $info=getimagesizefromstring($bytes);
        header('Content-Type: '.$info['mime']);
        header('Content-Disposition: attachment; filename="Bukti-DBD.'.($info[2]===IMAGETYPE_JPEG?'jpg':'png').'"');
        echo $bytes; exit;
    }
    if (isset($_GET['foto_pratinjau'])) {
        $id=$_GET['foto_pratinjau'];
        if (!$isKasikesra || !is_string($id) || !preg_match('/^[a-f0-9]{32}$/D',$id)) {
            http_response_code(403); exit;
        }
        $q=$db->prepare('SELECT photo FROM ckjw_inspection_details WHERE photo_id=? AND rw=? AND monday=?');
        $q->execute([$id,$rw,$monday]);
        $image=$q->fetchColumn();
        if (!is_string($image)) { http_response_code(404); exit; }
        header('Content-Type: image/jpeg');
        echo $image; exit;
    }

    if (isset($_GET['pdf'])) {
        if (!$canRecap || $status!=='verified' || !is_string($document)) {
            if ($native) mobile_error('PDF tersedia setelah diverifikasi Kasikesra.',403);
            http_response_code(403);
            exit('PDF tersedia setelah diverifikasi Kasikesra.');
        }
        $pdf=$document;
        header('Content-Type: application/pdf');
        header(sprintf('Content-Disposition: inline; filename="Jumantik-RW%02d-%s.pdf"',$rw,$monday));
        echo $pdf; exit;
    }
    if (($_SERVER['REQUEST_METHOD']??'GET')==='POST') {
        if ($monitor && !($isKasikesra && in_array($action,['approve','return'],true))) { if ($native) mobile_error('Akses hanya untuk pemantauan.',403); http_response_code(403); exit('Akses akun ini hanya untuk pemantauan.'); }
        if (!$native && !v3_csrf_valid()) throw new DomainException('Sesi formulir berakhir. Muat ulang halaman.');
        if ($actor && in_array($action,['inspection','dbd','finalize'],true)) {
            require_once dirname(__DIR__,2).'/mobile-api/officer-identity.php';
            if ($native && !ck_identity_report_allowed($db,['user_role'=>$role,'user_id'=>$uid]))
                mobile_json(['ok'=>false,'code'=>'officer_identity_required','error'=>'Lengkapi verifikasi petugas di Profil.'],403);
            if (!$native) ck_identity_guard_web($role,$uid);
        }
        if ($action==='assign' && $admin) {
            $target=(string)($_POST['uid']??'');
            $account=ckjw_accounts()[$target]??null;
            if (!$account||!in_array($account['role'],['jumantik_rw','jumantik_rt'],true)||
                trim((string)($account['name']??''))==='') throw new DomainException('Pilih akun Jumantik aktif yang memiliki nama.');
            $newRw=ckjw_integer($_POST['assign_rw']??null,1,5);
            $rt=$account['role']==='jumantik_rw'?0:ckjw_integer($_POST['assign_rt']??null,1,99);
            $db->beginTransaction();
            try {
                ckjw_set_assignment($db,$target,['rw'=>$newRw,'rt'=>$rt]);
                $db->commit();
            } catch (Throwable $e) { $db->rollBack(); throw $e; }
        } elseif ($actor && $action==='inspection' && $actor['role']==='jumantik_rt') {
            $building=mobile_text($_POST['building']??'',160);
            if ($building==='') throw new DomainException('Isi kode atau alamat bangunan.');
            $setting=ckjw_integer($_POST['setting_id']??null,0,count(CKJW_SETTINGS)-1);
            $points=null;
            if (isset($_POST['points'])) {
                [$points,$inspected,$positive]=ckjw_point_results($_POST['points']);
            } else {
                $inspected=ckjw_integer($_POST['inspected']??null,0,1);
                $positive=$inspected?ckjw_integer($_POST['positive']??null,0,1):0;
            }
            $photo=($_FILES['photo']['error']??UPLOAD_ERR_NO_FILE)===UPLOAD_ERR_NO_FILE
                ? null : ckjw_publication_photo($_FILES['photo']);
            if ($photo!==null && !$inspected) throw new DomainException('Pilih hasil pemeriksaan sebelum menambahkan foto.');
            $key=hash('sha256',mb_strtolower(preg_replace('/\s+/u',' ',trim($building)),'UTF-8'),true);
            $db->beginTransaction();
            try {
                if (ckjw_lock($db,$rw,$monday)!==null || ckjw_review($db,$rw,$monday)['status']==='pending') {
                    throw new DomainException('Rekap sedang diperiksa atau sudah dikunci.');
                }
                $existing=ckjw_inspections($db,$rw,$monday,$actor['rt']);
                if (!$existing) {
                    $q=$db->prepare('SELECT 1 FROM ckjw_reports WHERE rw=? AND monday=? AND rt=?');
                    $q->execute([$rw,$monday,$actor['rt']]);
                    if ($q->fetchColumn()) throw new DomainException('Minggu ini sudah memiliki laporan format lama. Gunakan format per bangunan mulai minggu berikutnya.');
                }
                $db->prepare('INSERT INTO ckjw_inspections(rw,monday,rt,building_key,building,setting_id,inspected,positive,inspected_on) VALUES(?,?,?,?,?,?,?,?,?)
                    ON DUPLICATE KEY UPDATE building=VALUES(building),setting_id=VALUES(setting_id),inspected=VALUES(inspected),positive=VALUES(positive),inspected_on=VALUES(inspected_on)')
                    ->execute([$rw,$monday,$actor['rt'],$key,$building,$setting,$inspected,$positive,$date]);
                if ($points!==null) {
                    $db->prepare('INSERT INTO ckjw_inspection_details(rw,monday,rt,building_key,points,photo_id,photo)
                      VALUES(?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE points=VALUES(points),
                        photo_id=COALESCE(VALUES(photo_id),photo_id),photo=COALESCE(VALUES(photo),photo)')
                      ->execute([$rw,$monday,$actor['rt'],$key,json_encode($points,JSON_THROW_ON_ERROR),
                          $photo!==null?bin2hex(random_bytes(16)):null,$photo]);
                } else {
                    $q=$db->prepare('SELECT 1 FROM ckjw_inspection_details WHERE rw=? AND monday=? AND rt=? AND building_key=?');
                    $q->execute([$rw,$monday,$actor['rt'],$key]);
                    if ($q->fetchColumn()) throw new DomainException('Gunakan versi terbaru untuk mengubah rincian pemeriksaan ini.');
                }
                $counts=ckjw_inspection_totals(ckjw_inspections($db,$rw,$monday,$actor['rt']));
                $db->prepare('INSERT INTO ckjw_reports(rw,monday,rt,uid,officer,counts) VALUES(?,?,?,?,?,?)
                    ON DUPLICATE KEY UPDATE uid=VALUES(uid),officer=VALUES(officer),counts=VALUES(counts)')
                    ->execute([$rw,$monday,$actor['rt'],$uid,$actor['name'],json_encode($counts,JSON_THROW_ON_ERROR)]);
                $db->commit();
            } catch (Throwable $e) { $db->rollBack(); throw $e; }
        } elseif ($actor && $action==='signature' && $actor['role']==='jumantik_rw') {
            if (isset($_POST['signature_drawn'])) {
                $encoded=(string)$_POST['signature_drawn'];
                $signature=strlen($encoded)<=699052 ? base64_decode($encoded,true) : false;
                if (!is_string($signature) || strlen($signature)>512*1024) throw new DomainException('Ukuran tanda tangan melebihi batas.');
            } else {
                $signature=ckjw_image($_FILES['signature']??[],512*1024);
            }
            $info=@getimagesizefromstring($signature);
            if (($info[2]??null)!==IMAGETYPE_JPEG || ($info[0]??0)>2048 || ($info[1]??0)>2048) throw new DomainException('Unggah tanda tangan dalam format JPG.');
            $db->prepare('INSERT INTO ckjw_signatures(uid,image) VALUES(?,?) ON DUPLICATE KEY UPDATE image=VALUES(image)')
                ->execute([$uid,$signature]);
        } elseif ($actor && $action==='finalize' && $actor['role']==='jumantik_rw') {
            $db->beginTransaction();
            try {
                if (ckjw_lock($db,$rw,$monday)!==null || ckjw_review($db,$rw,$monday)['status']==='pending') {
                    throw new DomainException('Rekap sedang diperiksa atau sudah dikunci.');
                }
                if (!$kasikesra) throw new DomainException('Admin Utama perlu menunjuk ASN Kasikesra.');
                $q=$db->prepare('SELECT image FROM ckjw_signatures WHERE uid=?');
                $q->execute([$uid]);
                $signature=$q->fetchColumn();
                if (!is_string($signature)) throw new DomainException('Unggah tanda tangan Anda terlebih dahulu.');
                $received=ckjw_rows($db,$rw,$monday);
                $q=$db->prepare('SELECT uid,rt FROM ckjw_assignments WHERE rw=? AND rt>0');
                $q->execute([$rw]);
                $accounts=ckjw_accounts();
                $required=[];
                foreach($q->fetchAll(PDO::FETCH_ASSOC) as $place){
                    if(($accounts[$place['uid']]['role']??null)==='jumantik_rt')$required[]=(int)$place['rt'];
                }
                $complete=array_filter($received,static fn($row)=>array_sum(array_column($row['counts'],0))>=CKJW_MIN_BUILDINGS);
                if (!$required || array_diff($required,array_column($complete,'rt'))) {
                    throw new DomainException('Tunggu laporan mingguan dari seluruh RT yang ditetapkan di RW ini.');
                }
                $db->prepare("INSERT INTO ckjw_reviews(rw,monday,status,coordinator,signature) VALUES(?,?,'pending',?,?)
                    ON DUPLICATE KEY UPDATE status='pending',coordinator=VALUES(coordinator),signature=VALUES(signature)")
                    ->execute([$rw,$monday,$actor['name'],$signature]);
                $db->commit();
            } catch (Throwable $e) { $db->rollBack(); throw $e; }
        } elseif (($action==='approve' && $isKasikesra) || ($action==='return' && ($isKasikesra || ($actor['role']??null)==='jumantik_rw'))) {
            $db->beginTransaction();
            try {
                $designated=(string)(cikoko_asn_holder($db,'kasikesra',true)['id']??'');
                if ($isKasikesra && $designated!==$uid) throw new DomainException('Penetapan Kasikesra sudah berubah.');
                if (ckjw_lock($db,$rw,$monday)!==null) throw new DomainException('Dokumen sudah dikunci.');
                $currentReview=ckjw_review($db,$rw,$monday);
                if ($currentReview['status']!=='pending') throw new DomainException('Belum ada rekap yang diajukan.');
                if ($action==='approve') {
                    $verifiedRows=ckjw_rows($db,$rw,$monday);
                    $selection=$_POST['publish_photos']??[];
                    if (!is_array($selection) || count($selection)>5000) throw new DomainException('Pilihan foto tidak valid.');
                    foreach ($selection as $id) {
                        if (!is_string($id) || !preg_match('/^[a-f0-9]{32}$/D',$id)) throw new DomainException('Pilihan foto tidak valid.');
                    }
                    ckjw_publish_news($db,$rw,$monday,$verifiedRows,$selection);
                    $pdf=ckjw_pdf($verifiedRows,$rw,$thursday,$currentReview['coordinator'],$currentReview['signature'],(string)$kasikesra['name']);
                    $db->prepare('UPDATE ckjw_periods SET document=? WHERE rw=? AND monday=?')->execute([$pdf,$rw,$monday]);
                    $db->prepare("UPDATE ckjw_reviews SET status='verified',verifier=?,verified_at=UTC_TIMESTAMP() WHERE rw=? AND monday=?")
                        ->execute([$kasikesra['name'],$rw,$monday]);
                } else {
                    $db->prepare("UPDATE ckjw_reviews SET status='returned' WHERE rw=? AND monday=?")->execute([$rw,$monday]);
                }
                $db->commit();
            } catch (Throwable $e) { $db->rollBack(); throw $e; }
        } elseif ($actor && $action==='dbd') {
            $patient=mobile_text($_POST['patient']??'',160);
            $address=mobile_text($_POST['address']??'',500);
            $age=ckjw_integer($_POST['age']??null,0,130);
            $rt=$actor['rt']?:ckjw_integer($_POST['case_rt']??null,1,99);
            if ($patient===''||$address==='') throw new DomainException('Isi nama dan alamat pasien.');
            $letter=ckjw_image($_FILES['letter']??[],2*1024*1024);
            $db->beginTransaction();
            try {
                $db->prepare('INSERT INTO ckjw_dbd(uid,rw,rt,patient,address,age,image) VALUES(?,?,?,?,?,?,?)')
                    ->execute([$uid,$rw,$rt,$patient,$address,$age,$letter]);
                $q=$db->prepare("INSERT INTO mobile_events(category,title,message,audience,recipient)
                    VALUES('jumantik_dbd','Pemberitahuan Jumantik','Ada laporan kasus baru untuk diketahui.','personal',?)");
                foreach (ckjw_accounts() as $id=>$account) if ($account['role']==='asn') $q->execute([$id]);
                $db->commit();
            } catch (Throwable $e) { $db->rollBack(); throw $e; }
        } else {
            http_response_code(403);
            throw new DomainException('Akun ini tidak dapat melakukan tindakan tersebut.');
        }
        if ($native) mobile_json(['ok'=>true]);
        v3_flash('success','Perubahan tersimpan.');
        header('Location: '.v3_path($current).'?'.http_build_query(['rw'=>$rw?:1,'tanggal'=>$date]),true,303);
        exit;
    }
} catch (DomainException $e) {
    $error=$e->getMessage();
} catch (Throwable $e) {
    error_log('[Jumantik mingguan] '.get_class($e));
    $error='Layanan belum dapat menyimpan atau membuka data. Coba lagi.';
}
if ($native) {
    if ($error!=='') mobile_error($error,422);
    if (!$admin&&!$monitor&&!$actor) mobile_error('Wilayah akun belum ditetapkan. Hubungi Admin Utama.',403);
    $caseCount=$db->prepare('SELECT COUNT(*) FROM ckjw_dbd WHERE rw=? AND submitted_at>=? AND submitted_at<DATE_ADD(?,INTERVAL 1 DAY)');
    $caseCount->execute([$rw,$monday,$sunday]);
    mobile_json([
        'ok'=>true,'rw'=>$rw,'rt'=>$actor['rt']??0,'monday'=>$monday,'sunday'=>$sunday,
        'locked'=>is_string($document),'coordinator'=>$coordinator['name']??null,
        'settings'=>CKJW_SETTINGS,'can_recap'=>$canRecap,'status'=>$status,
        'can_verify'=>$isKasikesra && $status==='pending',
        'points'=>CKJW_POINTS,
        'photo_candidates'=>$isKasikesra&&$status==='pending'?ckjw_photo_candidates($db,$rw,$monday):[],
        'inspections'=>($actor['role']??null)==='jumantik_rt'?ckjw_detail_rows($db,$rw,$monday,$actor['rt']):[],

        'rows'=>$canRecap?$rows:array_values(array_filter($rows,static fn($r)=>$r['rt']===$actor['rt'])),
        'dbd_count'=>$canRecap?(int)$caseCount->fetchColumn():null,
    ]);
}
$csrf='<input type="hidden" name="csrf" value="'.v3_h(csrf()).'">';
v3_page_start('Jumantik Mingguan');
?>
<main id="main" class="civic-directory">
 <header class="civic-directory-head"><div><h1>Jumantik Mingguan</h1><p>Rekap tujuh tatanan dan laporan kasus DBD.</p></div></header>
 <?php v3_flash_html(); ?>
 <?php if($error!==''):?><p role="alert"><?=v3_h($error)?></p><?php endif; ?>
 <?php if($admin): ?>
 <p>Kasikesra: <?=v3_h($kasikesra['name']??'Belum ditetapkan')?> · <a href="<?=v3_h(v3_path('penugasan-asn'))?>">Penugasan ASN</a></p>
 <section class="workspace-card"><h2>Penetapan akun</h2>
 <p>Pilih akun aktif yang sudah diberi peran Jumantik RT atau Kordinator JRW. Penetapan baru pada wilayah yang sama menggantikan petugas sebelumnya.</p>
 <form method="post"><?=$csrf?><input type="hidden" name="action" value="assign">
 <label>Nama petugas <select name="uid" required><option value="">Pilih akun</option>
 <?php foreach(ckjw_accounts() as $id=>$account):if(!in_array($account['role'],['jumantik_rt','jumantik_rw'],true))continue; ?>
 <option value="<?=v3_h($id)?>"><?=v3_h($account['name']??$id)?> · <?=v3_h(portal_roles()[$account['role']]??$account['role'])?></option>
 <?php endforeach; ?></select></label>
 <label>RW <select name="assign_rw"><?php for($i=1;$i<=5;$i++):?><option value="<?=$i?>">RW <?=sprintf('%02d',$i)?></option><?php endfor;?></select></label>
 <label>RT khusus petugas RT <input name="assign_rt" type="number" min="1" max="99"></label><button class="button button-primary">Tetapkan akun</button>
 </form>
 <ul><?php foreach($db->query('SELECT uid FROM ckjw_assignments ORDER BY rw,rt')->fetchAll(PDO::FETCH_COLUMN) as $id): $entry=ckjw_assignment($db,(string)$id);if(!$entry)continue;?>
 <li><?=v3_h($entry['name'])?> · RW <?=sprintf('%02d',$entry['rw'])?> · <?=$entry['rt']?'RT '.sprintf('%02d',$entry['rt']):'Kordinator JRW'?></li>
 <?php endforeach;?></ul></section>
 <?php endif;?>
 <?php if(!$admin&&!$monitor&&!$actor):?><p>Admin Utama belum menetapkan akun Anda.</p><?php endif;?>
 <?php if(($admin||$monitor||$actor)&&isset($monday,$sunday,$rw,$rows)):?>
 <section class="workspace-card"><h2>Periode pemeriksaan</h2>
 <?php if($actor):?><p><?=v3_h($actor['name'])?> · RW <?=sprintf('%02d',$rw)?><?=$actor['rt']?' · RT '.sprintf('%02d',$actor['rt']):' · Kordinator JRW'?></p><?php endif;?>
 <form method="get">
 <label>Tanggal dalam minggu <input name="tanggal" type="date" value="<?=v3_h($date)?>" required></label>
 <?php if($admin||$monitor):?><label>RW <select name="rw"><?php for($i=1;$i<=5;$i++):?><option value="<?=$i?>" <?=$rw===$i?'selected':''?>>RW <?=sprintf('%02d',$i)?></option><?php endfor;?></select></label><?php endif;?>
 <button class="button">Tampilkan</button></form>
 <p><?=v3_h($monday)?> sampai <?=v3_h($sunday)?> · <?=v3_h(['draft'=>'Draf','pending'=>'Menunggu Kasikesra','returned'=>'Dikembalikan untuk revisi','verified'=>'Terverifikasi','archive'=>'Arsip ditandatangani'][$status])?></p>
 <?php if($canRecap || ($actor['role']??'')==='jumantik_rt'):
 $shown=$canRecap?$rows:array_values(array_filter($rows,static fn($row)=>$row['rt']===$actor['rt']));
 $totals=array_fill(0,7,[0,0]);
 ?>
 <?php if($canRecap&&$status==='verified'):?>
 <p><a class="button" download href="<?=v3_h(v3_path($current.'?'.http_build_query(['rw'=>$rw,'tanggal'=>$date,'pdf'=>1])))?>">Unduh PDF terverifikasi</a></p>
 <?php endif;?>
 <p><button type="button" id="ckjw-zoom-out" aria-label="Perkecil rekap">−</button>
 <button type="button" id="ckjw-zoom-in" aria-label="Perbesar rekap">+</button></p>
 <div class="civic-table-scroll" style="overflow:auto;max-height:70vh">
 <table id="ckjw-preview-table" style="min-width:1100px"><caption>Rekapitulasi Kegiatan Pemantauan Jentik di 7 Tatanan</caption>
 <thead><tr><th rowspan="2">RT</th><th rowspan="2">Nama Jumantik</th>
 <?php foreach(CKJW_SETTINGS as $name):?><th colspan="2"><?=v3_h($name)?></th><?php endforeach;?>
 <th rowspan="2">Total diperiksa</th><th rowspan="2">Total Jentik (+)</th><th rowspan="2">Total Jentik (−)</th><th rowspan="2">ABJ</th></tr>
 <tr><?php foreach(CKJW_SETTINGS as $_):?><th>Diperiksa</th><th>Jentik (+)</th><?php endforeach;?></tr></thead><tbody>
 <?php foreach($shown as $r):$n=array_sum(array_column($r['counts'],0));$p=array_sum(array_column($r['counts'],1));?>
 <tr><td><?=sprintf('%02d',$r['rt'])?></td><td><?=v3_h($r['officer'])?></td>
 <?php foreach($r['counts'] as $i=>[$checked,$positive]):$totals[$i][0]+=$checked;$totals[$i][1]+=$positive;?>
 <td><?=$checked?></td><td><?=$positive?></td><?php endforeach;?>
 <td><?=$n?></td><td><?=$p?></td><td><?=$n-$p?></td><td><?=$n?number_format(100*($n-$p)/$n,2,',','').'%':'—'?></td></tr>
 <?php endforeach;?></tbody>
 <tfoot><tr><th colspan="2">Jumlah</th><?php foreach($totals as [$checked,$positive]):?><td><?=$checked?></td><td><?=$positive?></td><?php endforeach;
 $n=array_sum(array_column($totals,0));$p=array_sum(array_column($totals,1));?>
 <td><?=$n?></td><td><?=$p?></td><td><?=$n-$p?></td><td><?=$n?number_format(100*($n-$p)/$n,2,',','').'%':'—'?></td></tr></tfoot></table></div>
 <script>(()=>{let zoom=1;const table=document.getElementById('ckjw-preview-table');
 for(const [id,step] of [['ckjw-zoom-out',-.25],['ckjw-zoom-in',.25]])
 document.getElementById(id).addEventListener('click',()=>{zoom=Math.max(1,Math.min(3,zoom+step));table.style.zoom=zoom;});
 })();</script>
 <?php endif;?>
 <?php if(($actor['role']??'')==='jumantik_rt'&&!is_string($document)&&$status!=='pending'):?>
 <style>
 .ckjw-entry{display:grid;gap:14px;margin-top:18px;color:#073e38}
 .ckjw-entry .ckjw-fields{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,230px),1fr));gap:12px}
 .ckjw-entry fieldset{border:1px solid #c5ded7;border-radius:14px;padding:16px;margin:0;min-width:0;background:#f4fbf8}
 .ckjw-entry legend{font-weight:700;padding:0 6px}.ckjw-entry label{display:grid;gap:5px;font-weight:600}
 .ckjw-entry select,.ckjw-entry input{max-width:100%;min-height:40px;padding:7px 10px;border:1px solid #92aea5;border-radius:8px;background:#fff;color:#163a36}
 .ckjw-entry .ckjw-entry-actions{display:flex;gap:12px;align-items:center;flex-wrap:wrap}
 .ckjw-history{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,210px),1fr));gap:10px;padding:0;list-style:none}
 .ckjw-history li{padding:10px 12px;border:1px solid #d6e6e1;border-radius:10px;background:#fff}
 .ckjw-history small{display:block}
 </style>
 <form class="ckjw-entry" method="post" enctype="multipart/form-data"><?=$csrf?><input type="hidden" name="action" value="inspection">
 <fieldset><legend>Bangunan yang diperiksa</legend><div class="ckjw-fields">
 <label>Kode atau alamat bangunan <input name="building" maxlength="160" required></label>
 <label>Tatanan <select name="setting_id">
 <?php foreach(CKJW_SETTINGS as $i=>$name):?><option value="<?=$i?>"><?=v3_h($name)?></option><?php endforeach;?>
 </select></label></div></fieldset>
 <fieldset><legend>Hasil pemeriksaan tiap titik air</legend><div class="ckjw-fields">
 <?php foreach(CKJW_POINTS as $index=>$point):?>
 <label><?=v3_h($point)?> <select name="points[<?=$index?>]">
 <option value="skip">Tidak diperiksa</option><option value="negative">Tidak ada jentik</option><option value="positive">Ada jentik</option>
 </select></label><?php endforeach;?>
 </div></fieldset>
 <fieldset><legend>Dokumentasi</legend><label>Foto dokumentasi opsional <input type="file" name="photo" accept="image/jpeg,image/png"></label>
 <p>Pilih foto kegiatan tanpa identitas warga. Kasikesra memilih foto yang boleh tampil di Berita Jumantik.</p>
 <div class="ckjw-entry-actions"><button class="button button-primary">Simpan laporan bangunan</button></div></fieldset></form>
 <h3>Riwayat minggu ini</h3><ul class="ckjw-history"><?php foreach(ckjw_inspections($db,$rw,$monday,$actor['rt']) as $item):?>
 <li><strong><?=v3_h($item['building'])?></strong><small><?=v3_h(CKJW_SETTINGS[(int)$item['setting_id']])?> · <?=!$item['inspected']?'Tidak diperiksa':($item['positive']?'Jentik positif':'Jentik negatif')?></small></li>
 <?php endforeach;?></ul>
 <?php elseif(($actor['role']??'')==='jumantik_rw'):?>
 <form method="post" id="ckjw-signature-form"><?=$csrf?><input type="hidden" name="action" value="signature">
 <input type="hidden" name="signature_drawn" id="ckjw-signature-value">
 <p>Tanda tangan Kordinator JRW</p>
 <canvas id="ckjw-signature-pad" width="600" height="210" aria-label="Kotak tanda tangan"
   style="display:block;width:100%;max-width:600px;background:white;border:1px solid #55716a;touch-action:none"></canvas>
 <button type="button" id="ckjw-signature-clear">Ulangi</button>
 <button class="button" id="ckjw-signature-save" disabled>Simpan tanda tangan</button></form>
 <script>(()=>{const pad=document.getElementById('ckjw-signature-pad'), pen=pad.getContext('2d'),
 form=document.getElementById('ckjw-signature-form'), save=document.getElementById('ckjw-signature-save');
 let pointer=null;
 function clear(){pen.fillStyle='white';pen.fillRect(0,0,pad.width,pad.height);save.disabled=true;}
 function point(e){const r=pad.getBoundingClientRect();return [(e.clientX-r.left)*pad.width/r.width,(e.clientY-r.top)*pad.height/r.height];}
 clear();pen.strokeStyle='#17295a';pen.lineWidth=3;pen.lineCap='round';
 pad.addEventListener('pointerdown',e=>{if(pointer!==null)return;pointer=e.pointerId;pad.setPointerCapture(pointer);pen.beginPath();pen.moveTo(...point(e));});
 pad.addEventListener('pointermove',e=>{if(pointer!==e.pointerId)return;pen.lineTo(...point(e));pen.stroke();save.disabled=false;});
 for(const name of ['pointerup','pointercancel','lostpointercapture'])pad.addEventListener(name,e=>{if(pointer===e.pointerId)pointer=null;});
 document.getElementById('ckjw-signature-clear').addEventListener('click',clear);
 form.addEventListener('submit',e=>{if(save.disabled){e.preventDefault();return;}document.getElementById('ckjw-signature-value').value=pad.toDataURL('image/jpeg',.86).split(',')[1];});
 })();</script>
 <?php if(!is_string($document)&&$status!=='pending'):?><form method="post"><?=$csrf?><input type="hidden" name="action" value="finalize"><p>Setelah dikirim, Kasikesra akan memeriksa rekap.</p><button class="button button-primary">Ajukan ke ASN Kasikesra</button></form><?php endif;?>
 <?php endif;?>
 <?php if($status==='pending'&&($isKasikesra||($actor['role']??null)==='jumantik_rw')):?>
 <form method="post"><?=$csrf?>
 <?php if($isKasikesra):?>
 <fieldset><legend>Foto yang disetujui untuk Berita Jumantik</legend>
 <?php foreach(ckjw_photo_candidates($db,$rw,$monday) as $photo):?>
 <label style="display:inline-grid;gap:.35rem;padding:.5rem">
 <img loading="lazy" width="150" src="<?=v3_h(v3_path($current.'?'.http_build_query(['rw'=>$rw,'tanggal'=>$date,'foto_pratinjau'=>$photo['photo_id']])))?>" alt="Dokumentasi RT <?=sprintf('%02d',$photo['rt'])?>">
 <span><input type="checkbox" name="publish_photos[]" value="<?=v3_h($photo['photo_id'])?>"> Terbitkan foto RT <?=sprintf('%02d',$photo['rt'])?></span>
 </label>
 <?php endforeach;?>
 </fieldset><?php endif;?>
 <button name="action" value="return">Kembalikan untuk revisi</button>
 <?php if($isKasikesra):?><button name="action" value="approve">Sahkan rekap</button><?php endif;?></form>
 <?php endif;?>
 </section>
 <?php endif;?>
 <?php if($monitor&&isset($monday,$sunday,$rw)):?>
 <section class="workspace-card"><h2>Ringkasan laporan DBD</h2>
 <?php
 $q=$db->prepare('SELECT COUNT(*) FROM ckjw_dbd WHERE rw=? AND submitted_at>=? AND submitted_at<DATE_ADD(?, INTERVAL 1 DAY)');
 $q->execute([$rw,$monday,$sunday]);
 ?>
 <p><strong><?=(int)$q->fetchColumn()?></strong> laporan diterima di RW <?=sprintf('%02d',$rw)?> selama periode yang dipilih.</p>
 </section>
 <?php endif;?>
 <?php if(isset($scope)&&$scope):?>
 <section class="workspace-card"><h2>Laporan kasus DBD</h2>
 <?php if($actor):?>
 <form method="post" enctype="multipart/form-data"><?=$csrf?><input type="hidden" name="action" value="dbd">
 <?php if($actor['rt']===0):?><label>RT pasien <input name="case_rt" type="number" min="1" max="99" required></label><?php endif;?>
 <label>Nama pasien <input name="patient" maxlength="160" required></label>
 <label>Alamat lengkap <textarea name="address" maxlength="500" required></textarea></label>
 <label>Usia (tahun) <input name="age" type="number" min="0" max="130" required></label>
 <label>Foto surat keterangan rumah sakit (JPG/PNG, maksimal 2 MB) <input name="letter" type="file" accept="image/jpeg,image/png" required></label>
 <button class="button button-primary">Kirim laporan DBD</button></form>
 <?php endif;?>
 <?php [$where,$params]=$scope;
 $q=$db->prepare("SELECT id,rw,rt,patient,address,age,submitted_at FROM ckjw_dbd WHERE $where ORDER BY id DESC LIMIT 100");
 $q->execute($params); ?>
 <div class="civic-table-scroll"><table><thead><tr><th>Tanggal</th><th>RT/RW</th><th>Pasien</th><th>Alamat</th><th>Usia</th><th>Lampiran</th></tr></thead><tbody>
 <?php foreach($q->fetchAll() as $case):?><tr>
 <td><?=v3_h($case['submitted_at'])?></td><td><?=sprintf('%02d/%02d',$case['rt'],$case['rw'])?></td>
 <td><?=v3_h($case['patient'])?></td><td><?=v3_h($case['address'])?></td><td><?=(int)$case['age']?></td>
 <td><a href="<?=v3_h(v3_path($current.'?bukti='.(int)$case['id']))?>">Unduh bukti</a></td></tr><?php endforeach;?>
 </tbody></table></div>
 </section>
 <?php endif;?>
</main>
<?php v3_page_end();
