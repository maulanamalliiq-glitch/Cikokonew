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
ckjw_schema($db);
$actor=($admin||$monitor)?null:ckjw_assignment($db,$uid);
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
    $coordinatorId=$db->prepare('SELECT uid FROM ckjw_assignments WHERE rw=? AND rt=0');
    $coordinatorId->execute([$rw]);
    $coordinator=ckjw_assignment($db,(string)$coordinatorId->fetchColumn());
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
    if (isset($_GET['pdf'])) {
        if (!$canRecap) { http_response_code(403); exit; }
        $pdf=is_string($document)?$document:ckjw_pdf($rows,$rw,$thursday,$coordinator['name']??'Belum ditetapkan',null);
        header('Content-Type: application/pdf');
        header(sprintf('Content-Disposition: inline; filename="Jumantik-RW%02d-%s.pdf"',$rw,$monday));
        echo $pdf; exit;
    }
    if (($_SERVER['REQUEST_METHOD']??'GET')==='POST') {
        if ($monitor) { if ($native) mobile_error('Akses hanya untuk pemantauan.',403); http_response_code(403); exit('Akses akun ini hanya untuk pemantauan.'); }
        if (!$native && !v3_csrf_valid()) throw new DomainException('Sesi formulir berakhir. Muat ulang halaman.');
        if ($action==='assign' && $admin) {
            $target=(string)($_POST['uid']??'');
            $account=ckjw_accounts()[$target]??null;
            if (!$account||!in_array($account['role'],['jumantik_rw','jumantik_rt'],true)||
                trim((string)($account['name']??''))==='') throw new DomainException('Pilih akun Jumantik aktif yang memiliki nama.');
            $newRw=ckjw_integer($_POST['assign_rw']??null,1,5);
            $rt=$account['role']==='jumantik_rw'?0:ckjw_integer($_POST['assign_rt']??null,1,99);
            $db->beginTransaction();
            try {
                $db->prepare('DELETE FROM ckjw_assignments WHERE uid=? OR (rw=? AND rt=?)')->execute([$target,$newRw,$rt]);
                $db->prepare('INSERT INTO ckjw_assignments(uid,rw,rt) VALUES(?,?,?)')->execute([$target,$newRw,$rt]);
                $db->commit();
            } catch (Throwable $e) { $db->rollBack(); throw $e; }
        } elseif ($actor && $action==='report' && $actor['role']==='jumantik_rt') {
            $counts=ckjw_counts($_POST['counts']??null);
            $db->beginTransaction();
            try {
                if (ckjw_lock($db,$rw,$monday)!==null) throw new DomainException('Rekap minggu ini sudah ditandatangani.');
                $db->prepare('INSERT INTO ckjw_reports(rw,monday,rt,uid,officer,counts) VALUES(?,?,?,?,?,?)
                    ON DUPLICATE KEY UPDATE uid=VALUES(uid),officer=VALUES(officer),counts=VALUES(counts)')
                    ->execute([$rw,$monday,$actor['rt'],$uid,$actor['name'],json_encode($counts,JSON_THROW_ON_ERROR)]);
                $db->commit();
            } catch (Throwable $e) { $db->rollBack(); throw $e; }
        } elseif ($actor && $action==='signature' && $actor['role']==='jumantik_rw') {
            $signature=ckjw_image($_FILES['signature']??[],512*1024);
            if (getimagesizefromstring($signature)[2]!==IMAGETYPE_JPEG) throw new DomainException('Unggah tanda tangan dalam format JPG.');
            $db->prepare('INSERT INTO ckjw_signatures(uid,image) VALUES(?,?) ON DUPLICATE KEY UPDATE image=VALUES(image)')
                ->execute([$uid,$signature]);
        } elseif ($actor && $action==='finalize' && $actor['role']==='jumantik_rw') {
            $db->beginTransaction();
            try {
                if (ckjw_lock($db,$rw,$monday)!==null) throw new DomainException('Rekap minggu ini sudah ditandatangani.');
                $q=$db->prepare('SELECT image FROM ckjw_signatures WHERE uid=?');
                $q->execute([$uid]);
                $signature=$q->fetchColumn();
                if (!is_string($signature)) throw new DomainException('Unggah tanda tangan Anda terlebih dahulu.');
                $received=ckjw_rows($db,$rw,$monday);
                $q=$db->prepare('SELECT rt FROM ckjw_assignments WHERE rw=? AND rt>0');
                $q->execute([$rw]);
                $required=array_map('intval',$q->fetchAll(PDO::FETCH_COLUMN));
                if (!$required || array_diff($required,array_column($received,'rt'))) {
                    throw new DomainException('Tunggu laporan mingguan dari seluruh RT yang ditetapkan di RW ini.');
                }
                $pdf=ckjw_pdf($received,$rw,$thursday,$actor['name'],$signature);
                $db->prepare('UPDATE ckjw_periods SET document=? WHERE rw=? AND monday=?')->execute([$pdf,$rw,$monday]);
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
    if (!$admin&&!$monitor&&!$actor) mobile_error('Akun belum ditetapkan Admin Utama di Jumantik Mingguan.',403);
    $caseCount=$db->prepare('SELECT COUNT(*) FROM ckjw_dbd WHERE rw=? AND submitted_at>=? AND submitted_at<DATE_ADD(?,INTERVAL 1 DAY)');
    $caseCount->execute([$rw,$monday,$sunday]);
    mobile_json([
        'ok'=>true,'rw'=>$rw,'rt'=>$actor['rt']??0,'monday'=>$monday,'sunday'=>$sunday,
        'locked'=>is_string($document),'coordinator'=>$coordinator['name']??null,
        'settings'=>CKJW_SETTINGS,'can_recap'=>$canRecap,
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
 <p><?=v3_h($monday)?> sampai <?=v3_h($sunday)?> · <?=is_string($document)?'Ditandatangani':'Belum ditandatangani'?></p>
 <?php if($canRecap):?>
 <p><a class="button" href="<?=v3_h(v3_path($current).'?'.http_build_query(['rw'=>$rw,'tanggal'=>$date,'pdf'=>1]))?>">Buka PDF rekap</a></p>
 <div class="civic-table-scroll"><table><thead><tr><th>RT</th><th>Nama Jumantik</th><th>Diperiksa</th><th>Jentik (+)</th><th>Jentik (-)</th><th>ABJ</th></tr></thead><tbody>
 <?php foreach($rows as $r):$n=array_sum(array_column($r['counts'],0));$p=array_sum(array_column($r['counts'],1));?>
 <tr><td><?=sprintf('%02d',$r['rt'])?></td><td><?=v3_h($r['officer'])?></td><td><?=$n?></td><td><?=$p?></td><td><?=$n-$p?></td><td><?=$n?number_format(100*($n-$p)/$n,2,',','').'%':'-'?></td></tr>
 <?php endforeach;?></tbody></table></div>
 <?php endif;?>
 <?php if(($actor['role']??'')==='jumantik_rt'&&!is_string($document)):
 $values=array_fill(0,7,[0,0]);
 foreach($rows as $r)if($r['rt']===$actor['rt'])$values=$r['counts'];?>
 <h3>Jumlah pemeriksaan RT</h3>
 <p>Masukkan total unik per tatanan. Jumlah tujuh tatanan minimal 50 bangunan per minggu.</p>
 <form method="post"><?=$csrf?><input type="hidden" name="action" value="report">
 <?php foreach(CKJW_SETTINGS as $i=>$name):?>
 <fieldset><legend><?=v3_h($name)?></legend>
 <label>Diperiksa <input name="counts[<?=$i?>][0]" type="number" min="0" max="99999" value="<?=(int)$values[$i][0]?>" required></label>
 <label>Jentik (+) <input name="counts[<?=$i?>][1]" type="number" min="0" max="99999" value="<?=(int)$values[$i][1]?>" required></label></fieldset>
 <?php endforeach;?><button class="button button-primary">Simpan laporan RT</button></form>
 <?php elseif(($actor['role']??'')==='jumantik_rw'):?>
 <form method="post" enctype="multipart/form-data"><?=$csrf?><input type="hidden" name="action" value="signature">
 <label>Tanda tangan Anda (JPG, maksimal 512 KB) <input name="signature" type="file" accept="image/jpeg" required></label><button class="button">Simpan tanda tangan</button></form>
 <?php if(!is_string($document)):?><form method="post"><?=$csrf?><input type="hidden" name="action" value="finalize"><p>Setelah ditandatangani, rekap minggu ini dikunci.</p><button class="button button-primary">Tandatangani dan kunci rekap</button></form><?php endif;?>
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
