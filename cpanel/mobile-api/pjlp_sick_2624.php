<?php
declare(strict_types=1);
// Medical-document register. Admin verification deducts the existing PJLP leave balance; attendance is unchanged.
require_once __DIR__.'/pjlp_leave.php';
function ck_sick_role(array $actor):string {
    $role=(string)($actor['user_role']??'');
    return in_array($role,['admin','admin_kelurahan'],true)?'reviewer':($role==='pjlp'?'owner':'');
}
function ck_sick_dates(string $from,string $to):bool {
    foreach([$from,$to] as $raw){
        $d=DateTimeImmutable::createFromFormat('!Y-m-d',$raw,new DateTimeZone('Asia/Jakarta'));
        if(!$d||$d->format('Y-m-d')!==$raw)return false;
    }
    $a=new DateTimeImmutable($from);$b=new DateTimeImmutable($to);
    return $a<=$b&&$a->format('Y')===$b->format('Y')&&$a->diff($b)->days<=90;
}
function ck_sick_schema(PDO $db):void {
    $db->exec("CREATE TABLE IF NOT EXISTS pjlp_sick_letters_2624 (
      id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
      user_id VARCHAR(80) NOT NULL, employee_name VARCHAR(160) NOT NULL,
      start_date DATE NOT NULL,end_date DATE NOT NULL,
      client_key CHAR(32) NOT NULL, photo_sha CHAR(64) NOT NULL,
      photo MEDIUMBLOB NOT NULL,status VARCHAR(20) NOT NULL DEFAULT 'pending',
      reviewed_by VARCHAR(80) NULL,reviewed_at DATETIME NULL,review_note VARCHAR(500) NOT NULL DEFAULT '',
      created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
      UNIQUE KEY owner_request(user_id,client_key),KEY owner_history(user_id,id),KEY review_queue(status,id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $db->exec("CREATE TABLE IF NOT EXISTS pjlp_sick_deductions_2625 (
      sick_id BIGINT UNSIGNED PRIMARY KEY, employee_id BIGINT UNSIGNED NOT NULL,
      leave_year SMALLINT UNSIGNED NOT NULL, days SMALLINT UNSIGNED NOT NULL,
      reviewed_by VARCHAR(80) NOT NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
      KEY employee_year(employee_id,leave_year)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}
// Decode and re-encode; remove EXIF/location and reject malformed/oversized images.
function ck_sick_photo(string $bytes):string {
    if(strlen($bytes)<1||strlen($bytes)>4*1024*1024)throw new InvalidArgumentException('Foto maksimal 4 MB.');
    $dim=@getimagesizefromstring($bytes);
    if(!$dim||!in_array($dim['mime']??'',['image/jpeg','image/png','image/webp'],true)||
      $dim[0]<1||$dim[1]<1||$dim[0]>5000||$dim[1]>5000||$dim[0]*$dim[1]>12000000)
        throw new InvalidArgumentException('Foto JPG, PNG atau WebP tidak valid.');
    if(!function_exists('imagecreatefromstring'))throw new RuntimeException('GD unavailable');
    $image=@imagecreatefromstring($bytes);
    if(!$image)throw new InvalidArgumentException('Foto tidak dapat dibaca.');
    try{
        ob_start();
        try{if(!imagejpeg($image,null,90))throw new RuntimeException('JPEG encoding failed');$out=(string)ob_get_contents();}
        finally{ob_end_clean();}
    }finally{imagedestroy($image);}
    if(strlen($out)<1||strlen($out)>2*1024*1024)throw new InvalidArgumentException('Foto terlalu besar. Ambil ulang foto surat dengan jelas.');
    return $out;
}
function ck_sick_can_view(array $actor,array $row):bool {
    $role=ck_sick_role($actor);
    return $role==='reviewer'||($role==='owner'&&(string)$actor['user_id']===(string)$row['user_id']);
}

// A ledger row is written atomically with the balance adjustment and the decision.
// No synthetic approved cuti request, QR, or Lurah signature is created.
function ck_sick_verify(PDO $db,int $id,string $uid,string $note,string $decision):int {
    $lock=false;
    try {
        $lock=(int)$db->query("SELECT GET_LOCK('cikoko_pjlp_calendar_exclusive',15)")->fetchColumn()===1;
        if(!$lock)throw new DomainException('Kalender cuti sedang diproses. Coba kembali.',503);
        $db->beginTransaction();
        $q=$db->prepare("SELECT id,user_id,start_date,end_date,status FROM pjlp_sick_letters_2624 WHERE id=? FOR UPDATE");
        $q->execute([$id]);$row=$q->fetch(PDO::FETCH_ASSOC);
        if(!$row||$row['status']!=='pending')throw new DomainException('Surat sudah diproses atau tidak ditemukan.',409);
        $days=0;
        if($decision==='verified'){
            $a=pjlp_date((string)$row['start_date']);$z=pjlp_date((string)$row['end_date']);
            if(!$a||!$z||!ck_sick_dates($row['start_date'],$row['end_date']))throw new DomainException('Tanggal surat sakit tidak valid atau lintas tahun.',422);
            $days=pjlp_days($db,$a,$z);$year=(int)$a->format('Y');
            if($days<1)throw new DomainException('Rentang surat sakit tidak memiliki hari kerja.',422);
            $q=$db->prepare('SELECT id FROM pjlp_employees WHERE user_id=? AND active=1 FOR UPDATE');
            $q->execute([$row['user_id']]);$employee=(int)$q->fetchColumn();
            if($employee<1)throw new DomainException('Data pegawai PJLP belum aktif atau belum terdaftar.',422);
            $q=$db->prepare('SELECT allowance_days,adjustment_days FROM pjlp_leave_balances WHERE employee_id=? AND leave_year=? FOR UPDATE');
            $q->execute([$employee,$year]);$balance=$q->fetch(PDO::FETCH_ASSOC);
            if(!$balance)throw new DomainException('Jatah cuti belum diatur untuk tahun surat sakit.',422);
            $q=$db->prepare("SELECT COALESCE(SUM(requested_days),0) FROM pjlp_leave_requests WHERE employee_id=? AND leave_year=? AND status IN ('approved','pending_admin','pending_supervisor','pending_lurah')");
            $q->execute([$employee,$year]);$reserved=(int)$q->fetchColumn();
            if($days>$balance['allowance_days']+$balance['adjustment_days']-$reserved)throw new DomainException('Sisa cuti tidak mencukupi. Periksa jatah cuti sebelum verifikasi.',409);
            $q=$db->prepare("SELECT id FROM pjlp_leave_requests WHERE employee_id=? AND start_date<=? AND end_date>=? AND status IN ('approved','pending_admin','pending_supervisor','pending_lurah') LIMIT 1");
            $q->execute([$employee,$row['end_date'],$row['start_date']]);
            if($q->fetchColumn())throw new DomainException('Tanggal bertabrakan dengan cuti pegawai yang sudah diajukan.',409);
            $q=$db->prepare("SELECT s.id FROM pjlp_sick_letters_2624 s JOIN pjlp_sick_deductions_2625 d ON d.sick_id=s.id WHERE s.user_id=? AND s.start_date<=? AND s.end_date>=? LIMIT 1");
            $q->execute([$row['user_id'],$row['end_date'],$row['start_date']]);
            if($q->fetchColumn())throw new DomainException('Tanggal surat sakit sudah pernah dipotong dari jatah cuti.',409);
            $q=$db->prepare('INSERT INTO pjlp_sick_deductions_2625(sick_id,employee_id,leave_year,days,reviewed_by) VALUES(?,?,?,?,?)');
            $q->execute([$id,$employee,$year,$days,$uid]);
            $q=$db->prepare('UPDATE pjlp_leave_balances SET adjustment_days=adjustment_days-?,updated_by=? WHERE employee_id=? AND leave_year=?');
            $q->execute([$days,$uid,$employee,$year]);
            pjlp_audit($db,null,$uid,'sick_leave_deducted',['sick_id'=>$id,'employee_id'=>$employee,'year'=>$year,'days'=>$days]);
        }
        $q=$db->prepare("UPDATE pjlp_sick_letters_2624 SET status=?,review_note=?,reviewed_by=?,reviewed_at=NOW() WHERE id=? AND status='pending'");
        $q->execute([$decision,$note,$uid,$id]);
        if($q->rowCount()!==1)throw new DomainException('Surat sudah diproses.',409);
        $db->commit();
        return $days;
    }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    finally{if($lock)$db->query("SELECT RELEASE_LOCK('cikoko_pjlp_calendar_exclusive')");}
}

// Personal inbox events drive Android FCM and the independent iPhone Web Push dispatcher.
function ck_sick_notify_reviewers():void {
    try {
        $ids=['admin'=>true];
        foreach(db_read('portal_users') as $u)if(is_array($u)&&!empty($u['active'])&&($u['role']??'')==='admin_kelurahan'&&!empty($u['id']))$ids[(string)$u['id']]=true;
        foreach(array_keys($ids) as $id)mobile_emit('pjlp_sick','Surat sakit PJLP baru','Ada dokumen menunggu verifikasi.','personal',(string)$id);
    }catch(Throwable $e){error_log('Cikoko sick notification unavailable.');}
}
function ck_sick_dispatch(string $action,string $method):void {
    $actor=mobile_auth();$access=ck_sick_role($actor);$uid=(string)$actor['user_id'];
    if($access==='')mobile_error('Akses surat sakit tidak diizinkan.',403);
    $methods=['pjlp_sick_list'=>'GET','pjlp_sick_photo'=>'GET','pjlp_sick_submit'=>'POST','pjlp_sick_review'=>'POST'];
    if(!isset($methods[$action]))mobile_error('Aksi tidak tersedia.',404);
    if($method!==$methods[$action])mobile_error('Metode tidak diizinkan.',405);
    if(($action==='pjlp_sick_submit'&&$access!=='owner')||($action==='pjlp_sick_review'&&$access!=='reviewer'))
        mobile_error('Akses tidak diizinkan.',403);
    $db=mobile_db();ck_sick_schema($db);
    if($action==='pjlp_sick_list'){
        $columns='s.id,s.employee_name,s.start_date,s.end_date,s.status,s.review_note,s.reviewed_at,s.created_at,d.days AS deducted_days';
        $source='pjlp_sick_letters_2624 s LEFT JOIN pjlp_sick_deductions_2625 d ON d.sick_id=s.id';
        if($access==='reviewer')$q=$db->query("SELECT $columns FROM $source ORDER BY (s.status='pending') DESC,s.id DESC LIMIT 200");
        else{$q=$db->prepare("SELECT $columns FROM $source WHERE s.user_id=? ORDER BY s.id DESC LIMIT 100");$q->execute([$uid]);}
        mobile_json(['ok'=>true,'items'=>$q->fetchAll(PDO::FETCH_ASSOC)]);
    }
    if($action==='pjlp_sick_submit'){
        $from=(string)($_POST['start_date']??'');$to=(string)($_POST['end_date']??'');$key=(string)($_POST['client_key']??'');
        if(!ck_sick_dates($from,$to)||!preg_match('/^[a-f0-9]{32}$/D',$key))mobile_error('Tanggal atau identitas pengiriman tidak valid (maksimal 91 hari, dalam satu tahun kalender).',422);
        $file=$_FILES['photo']??null;
        if(!is_array($file)||($file['error']??null)!==UPLOAD_ERR_OK||!is_string($file['tmp_name']??null)||!is_uploaded_file($file['tmp_name']))mobile_error('Foto surat sakit wajib diunggah.',422);
        $size=filesize($file['tmp_name']);
        if(!$size||$size>4*1024*1024)mobile_error('Foto maksimal 4 MB.',422);
        $raw=file_get_contents($file['tmp_name']);
        try{$photo=ck_sick_photo($raw===false?'':$raw);}catch(InvalidArgumentException $e){mobile_error($e->getMessage(),422);}
        $name='';
        foreach(db_read('portal_users') as $user)if((string)($user['id']??'')===$uid&&($user['active']??false)&&($user['role']??'')==='pjlp'){$name=mobile_text($user['name']??'',160);break;}
        if($name==='')mobile_error('Akun PJLP tidak ditemukan.',403);
        $hash=hash('sha256',$photo);
        $q=$db->prepare('INSERT INTO pjlp_sick_letters_2624(user_id,employee_name,start_date,end_date,client_key,photo_sha,photo) VALUES(?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE id=LAST_INSERT_ID(id)');
        $q->execute([$uid,$name,$from,$to,$key,$hash,$photo]);$created=$q->rowCount()===1;
        $id=(int)$db->lastInsertId();
        $check=$db->prepare('SELECT start_date,end_date,photo_sha FROM pjlp_sick_letters_2624 WHERE id=? AND user_id=?');
        $check->execute([$id,$uid]);$stored=$check->fetch();
        if(!$stored||$stored['start_date']!==$from||$stored['end_date']!==$to||!hash_equals($stored['photo_sha'],$hash))mobile_error('Pengiriman berbeda. Pilih ulang foto.',409);
        if($created)ck_sick_notify_reviewers();
        mobile_json(['ok'=>true,'id'=>$id]);
    }
    if($action==='pjlp_sick_photo'){
        $id=(int)($_GET['id']??0);
        // Owner restriction is applied in SQL before fetching the private BLOB.
        $sql='SELECT user_id,photo FROM pjlp_sick_letters_2624 WHERE id=?';
        $args=[$id];if($access==='owner'){$sql.=' AND user_id=?';$args[]=$uid;}
        $q=$db->prepare($sql);$q->execute($args);$row=$q->fetch();
        if(!$row||!ck_sick_can_view($actor,$row))mobile_error('Surat tidak ditemukan.',404);
        header('Content-Type: image/jpeg');header('Cache-Control: private, no-store, max-age=0');header('X-Content-Type-Options: nosniff');header('Content-Length: '.strlen($row['photo']));
        echo $row['photo'];exit;
    }
    $body=mobile_body();$id=(int)($body['id']??0);$decision=(string)($body['decision']??'');$note=mobile_text($body['note']??'',500);
    if($id<1||!in_array($decision,['verified','rejected'],true)||($decision==='rejected'&&$note===''))mobile_error('Keputusan atau alasan penolakan tidak valid.',422);
    try{$days=ck_sick_verify($db,$id,$uid,$note,$decision);}
    catch(DomainException $e){mobile_error($e->getMessage(),in_array($e->getCode(),[409,422,503],true)?$e->getCode():422);}
    // The decision is committed already; a notification failure cannot undo or double-charge it.
    try{
        $q=$db->prepare('SELECT user_id FROM pjlp_sick_letters_2624 WHERE id=?');$q->execute([$id]);$owner=(string)$q->fetchColumn();
        if($owner!=='')mobile_emit('pjlp_sick','Pembaruan surat sakit PJLP','Buka Cikoko Smart untuk melihat hasil verifikasi.','personal',$owner);
    }catch(Throwable $e){error_log('Cikoko sick decision notification unavailable.');}
    mobile_json(['ok'=>true,'deducted_days'=>$days]);
}
