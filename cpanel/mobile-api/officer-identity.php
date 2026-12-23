<?php
declare(strict_types=1);

function ck_identity_required(string $role): bool {
    return isset(portal_roles()[$role]) && !in_array($role,['asn','lurah','warga','admin_kelurahan'],true);
}

function ck_identity_can_review(PDO $db,array $actor): bool {
    if(in_array($actor['user_role'],['admin','admin_kelurahan'],true)) return true;
    if($actor['user_role']!=='asn') return false;
    require_once __DIR__.'/asn-assignment-core.php';
    return cikoko_asn_assignment($db,(string)$actor['user_id'])==='kasikesra';
}

function ck_identity_status(PDO $db,string $uid): array {
    $q=$db->prepare('SELECT revision,status,decision_note,profile_photo IS NOT NULL AS has_profile FROM cikoko_officer_identity WHERE user_id=?');
    $q->execute([$uid]);
    $row=$q->fetch(PDO::FETCH_ASSOC);
    return $row ? ['revision'=>(int)$row['revision'],'status'=>$row['status'],
        'note'=>$row['decision_note'],'has_profile'=>(bool)$row['has_profile']]
        : ['revision'=>0,'status'=>'incomplete','note'=>'','has_profile'=>false];
}

function ck_identity_image(string $field): ?array {
    $file=$_FILES[$field]??null;
    if(!$file || $file['error']===UPLOAD_ERR_NO_FILE) return null;
    if($file['error']!==UPLOAD_ERR_OK || $file['size']<1 || $file['size']>2*1024*1024 || !is_uploaded_file($file['tmp_name']))
        throw new InvalidArgumentException('Setiap foto harus berukuran maksimal 2 MB.');
    $info=@getimagesize($file['tmp_name']);
    if(!$info || !in_array($info['mime'],['image/jpeg','image/png','image/webp'],true)
      || $info[0]*$info[1]>24000000)
        throw new InvalidArgumentException('Gunakan foto JPG, PNG, atau WebP yang valid.');
    $bytes=file_get_contents($file['tmp_name']);
    if($bytes===false) throw new RuntimeException('Foto tidak dapat dibaca.');
    return [$bytes,$info['mime']];
}

function ck_identity_upload(PDO $db,string $uid): array {
    $ktp=ck_identity_image('ktp');
    $selfie=ck_identity_image('selfie');
    if(!$ktp && !$selfie) throw new InvalidArgumentException('Pilih foto yang ingin diunggah.');
    $db->beginTransaction();
    try {
        $q=$db->prepare('SELECT revision FROM cikoko_officer_identity WHERE user_id=? FOR UPDATE');
        $q->execute([$uid]);
        $revision=$q->fetchColumn();
        if($revision===false) {
            if(!$ktp || !$selfie) throw new InvalidArgumentException('Unggah foto KTP dan selfie untuk pengajuan pertama.');
            $db->prepare('INSERT INTO cikoko_officer_identity (user_id,ktp,ktp_mime,selfie,selfie_mime) VALUES (?,?,?,?,?)')
                ->execute([$uid,...$ktp,...$selfie]);
        } else {
            if((string)$revision!==($_POST['revision']??'')) throw new InvalidArgumentException('Data sudah berubah. Muat ulang halaman sebelum mengganti foto.');
            $set=['revision=revision+1',"status='pending'","decision_note=''"];
            $values=[];
            if($ktp){array_push($set,'ktp=?','ktp_mime=?');array_push($values,...$ktp);}
            if($selfie){array_push($set,'selfie=?','selfie_mime=?');array_push($values,...$selfie);}
            $db->prepare('UPDATE cikoko_officer_identity SET '.implode(',',$set).' WHERE user_id=?')
                ->execute([...$values,$uid]);
        }
        $db->commit();
    } catch(Throwable $e) {
        $db->rollBack();
        throw $e;
    }
    return ck_identity_status($db,$uid);
}

function ck_identity_review(PDO $db,string $uid,int $revision,string $reviewer,string $decision,string $note): bool {
    if($decision==='rejected' && $note==='') throw new InvalidArgumentException('Tuliskan alasan penolakan.');
    if(!in_array($decision,['approved','rejected'],true) || $uid===$reviewer)
        throw new InvalidArgumentException('Keputusan tidak valid.');
    $db->beginTransaction();
    try {
        $profile=$decision==='approved'?',profile_photo=selfie,profile_mime=selfie_mime':'';
        $q=$db->prepare("UPDATE cikoko_officer_identity SET status=?,decision_note=?$profile WHERE user_id=? AND revision=? AND status='pending'");
        $q->execute([$decision,$note,$uid,$revision]);
        if($q->rowCount()!==1){$db->rollBack();return false;}
        $db->prepare('INSERT INTO cikoko_officer_identity_review (user_id,revision,reviewer_id,decision) VALUES (?,?,?,?)')
            ->execute([$uid,$revision,$reviewer,$decision]);
        $db->commit();
        return true;
    } catch(Throwable $e) {
        $db->rollBack();
        throw $e;
    }
}

function ck_identity_dispatch(string $action,string $method,PDO $db,array $actor): never {
    $uid=(string)$actor['user_id'];
    $required=ck_identity_required($actor['user_role']);
    $reviewer=ck_identity_can_review($db,$actor);
    try {
        if($action==='identity_status' && $method==='GET')
            mobile_json(['ok'=>true,'required'=>$required,'reviewer'=>$reviewer]+($required?ck_identity_status($db,$uid):[]));
        if($action==='identity_upload' && $method==='POST' && $required)
            mobile_json(['ok'=>true]+ck_identity_upload($db,$uid));
        if($action==='identity_queue' && $method==='GET' && $reviewer) {
            $accounts=[];
            foreach(db_read('portal_users') as $account) {
                if(!empty($account['active']) && ck_identity_required((string)($account['role']??'')))
                    $accounts[(string)$account['id']]=$account;
            }
            $rows=$db->query("SELECT user_id,revision,updated_at FROM cikoko_officer_identity WHERE status='pending' ORDER BY updated_at,user_id");
            $result=[];
            foreach($rows as $row) {
                $account=$accounts[$row['user_id']]??null;
                if($account) $result[]=$row+['name'=>$account['name']??'','role'=>$account['role']];
                if(count($result)>=100) break;
            }
            mobile_json(['ok'=>true,'items'=>$result]);
        }
        if($action==='identity_review' && $method==='POST' && $reviewer) {
            $body=mobile_body();
            $ok=ck_identity_review($db,mobile_text($body['user_id']??'',80),(int)($body['revision']??0),
                $uid,mobile_text($body['decision']??'',16),mobile_text($body['note']??'',500));
            if(!$ok) mobile_error('Pengajuan sudah berubah atau ditinjau. Muat ulang daftar.',409);
            mobile_json(['ok'=>true]);
        }
        if($action==='identity_photo' && $method==='GET') {
            $target=mobile_text($_GET['user_id']??$uid,80);
            $photo=(string)($_GET['photo']??'');
            if($target!==$uid && !$reviewer) mobile_error('Foto tidak tersedia.',404);
            $columns=match($photo){
                'ktp'=>['ktp','ktp_mime'],'selfie'=>['selfie','selfie_mime'],
                'profile'=>['profile_photo','profile_mime'],default=>null,
            };
            if(!$columns) mobile_error('Foto tidak tersedia.',404);
            [$data,$type]=$columns;
            $q=$db->prepare("SELECT $data AS photo,$type AS mime,revision FROM cikoko_officer_identity WHERE user_id=?");
            $q->execute([$target]);
            $row=$q->fetch(PDO::FETCH_ASSOC);
            if($target!==$uid && $photo!=='profile'
              && (string)($row['revision']??'')!==(string)($_GET['revision']??'')) {
                mobile_error('Pengajuan sudah diperbarui. Muat ulang daftar.',409);
            }
            if(empty($row['photo'])) mobile_error('Foto tidak tersedia.',404);
            header('Content-Type: '.$row['mime']);
            header('Cache-Control: private, no-store');
            header('Cross-Origin-Resource-Policy: same-origin');
            echo $row['photo'];
            exit;
        }
        mobile_error('Aksi verifikasi tidak diizinkan.',403);
    } catch(InvalidArgumentException $e) {
        mobile_error($e->getMessage(),422);
    }
}

function ck_identity_enforced(): bool {
    // This marker is created on staging after migration and client testing.
    return is_file(dirname(__DIR__).'/private/officer-identity-required');
}
function ck_identity_report_allowed(PDO $db,array $actor): bool {
    return !ck_identity_enforced() || !ck_identity_required((string)$actor['user_role'])
        || ck_identity_status($db,(string)$actor['user_id'])['status']==='approved';
}
function ck_identity_guard_mobile(array $actor): void {
    if(($_SERVER['REQUEST_METHOD']??'GET')!=='POST' || !ck_identity_enforced()) return;
    $script=basename((string)($_SERVER['SCRIPT_NAME']??''));
    $action=(string)($_GET['action']??'');
    $reports=[
        'index.php'=>['report','civic_submit','civic_edit','pppk_save','pppk_submit','pppk_staff_report',
          'pjlp_daily_report_open','pjlp_daily_report_submit','ppsu_report','fkdm_report'],
        'v211.php'=>['v211_ppsu_submit','v211_fkdm_submit'],
        'jumantik-2605.php'=>['submit'],
        'jumantik_mandiri_2607.php'=>['submit'],
        'civic-api.php'=>['civic_submit','civic_resubmit'],
    ];
    if(in_array($action,$reports[$script]??[],true) && !ck_identity_report_allowed(mobile_db(),$actor))
        mobile_json(['ok'=>false,'code'=>'officer_identity_required',
            'error'=>'Lengkapi foto KTP dan selfie di Profil, lalu tunggu persetujuan verifikator.'],403);
}
function ck_identity_guard_web(string $role,string $uid): void {
    if(!ck_identity_enforced() || !ck_identity_required($role)) return;
    require_once __DIR__.'/bootstrap.php';
    if(!ck_identity_report_allowed(mobile_db(),['user_role'=>$role,'user_id'=>$uid])){
        header('Location: '.v3_path('verifikasi-petugas'),true,303);
        exit;
    }
}
