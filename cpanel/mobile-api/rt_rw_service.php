<?php
declare(strict_types=1);

/**
 * Authenticated RT/RW letter workflow. The caller has already authenticated.
 * This module never accepts client-supplied owner, RT/RW or reviewer identity.
 */
function cikoko_area($value, bool $optional=false):string {
    $v=trim((string)$value);
    if($optional&&$v==='')return '';
    if(!preg_match('/^[0-9]{1,2}$/D',$v)||(int)$v<1||(int)$v>99)
        mobile_error('RT/RW harus angka antara 01 dan 99.',422);
    return str_pad((string)(int)$v,2,'0',STR_PAD_LEFT);
}
function cikoko_optional_area($value):string {
    $raw=trim((string)$value);
    if(!preg_match('/^[0-9]{1,2}$/D',$raw)||(int)$raw<1||(int)$raw>99)return '';
    return str_pad((string)(int)$raw,2,'0',STR_PAD_LEFT);
}
function cikoko_rt_user(string $id):?array {
    foreach(db_read('portal_users') as $row){
        if((string)($row['id']??'')===$id && ($row['active']??false))return $row;
    }
    return null;
}
function cikoko_rt_password(array $row,string $provided):void {
    if($provided===''||!password_verify($provided,(string)($row['password_hash']??''))){
        mobile_error('Konfirmasi password akun tidak sesuai.',403);
    }
}
/** Add canonical columns to the known legacy letter schema; never remove or
 * reinterpret historical approvals, or choose a duplicate legacy signer. */
function cikoko_rt_columns(PDO $db,string $table):array{
    $q=$db->prepare('SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=?');
    $q->execute([$table]);return $q->fetchAll(PDO::FETCH_COLUMN);
}
function cikoko_rt_legacy(PDO $db):bool{
    return in_array('applicant_id',cikoko_rt_columns($db,'mobile_rt_rw_letters'),true);
}
function cikoko_rt_signer_table(PDO $db):string{
    $cols=cikoko_rt_columns($db,'mobile_rt_rw_signers');
    return in_array('officer_id',$cols,true)?'mobile_rt_rw_signers_2628':'mobile_rt_rw_signers';
}
function cikoko_rt_upgrade_legacy(PDO $db):void{
    $cols=cikoko_rt_columns($db,'mobile_rt_rw_letters');
    if(in_array('applicant_id',$cols,true)){
        foreach(['applicant_address','rt_officer_id','rw_officer_id','form_json','id','status'] as $c)
          if(!in_array($c,$cols,true))mobile_error('Skema lama tidak dikenali; perlu audit administrator.',503);
        $defs=['user_id'=>'VARCHAR(80) NULL','rt_approved_by'=>'VARCHAR(80) NULL','rw_approved_by'=>'VARCHAR(80) NULL',
         'rt_approved_at'=>'DATETIME NULL','rw_approved_at'=>'DATETIME NULL','rt_note'=>'TEXT NULL','rw_note'=>'TEXT NULL',
         'rt_signature_name'=>'VARCHAR(90) NULL','rt_stamp_name'=>'VARCHAR(90) NULL','rw_signature_name'=>'VARCHAR(90) NULL','rw_stamp_name'=>'VARCHAR(90) NULL'];
        foreach($defs as $c=>$def)if(!in_array($c,$cols,true))$db->exec("ALTER TABLE mobile_rt_rw_letters ADD COLUMN IF NOT EXISTS `$c` $def");
        $db->exec("UPDATE mobile_rt_rw_letters SET user_id=applicant_id WHERE user_id IS NULL OR user_id=''");
    }
    if(cikoko_rt_signer_table($db)==='mobile_rt_rw_signers_2628'){
      $db->exec('CREATE TABLE IF NOT EXISTS mobile_rt_rw_signers_2628 (
        user_id VARCHAR(80) PRIMARY KEY, signature_name VARCHAR(90) NOT NULL, stamp_name VARCHAR(90) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
      ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
      // Old signer table may contain several rows per officer. Require fresh
      // authenticated upload; do not select an arbitrary historical signature.
    }
}
/** Do not silently treat CREATE IF NOT EXISTS as a legacy schema migration. */
function cikoko_rt_schema_missing(PDO $db):array {
    $required=[
        'mobile_rt_rw_letters'=>['id','user_id','applicant_name','rt','rw','subject','notes','form_json','status',
            'rt_approved_by','rw_approved_by','rt_approved_at','rw_approved_at','rt_note','rw_note',
            'rt_signature_name','rt_stamp_name','rw_signature_name','rw_stamp_name','created_at','updated_at'],
        cikoko_rt_signer_table($db)=>['user_id','signature_name','stamp_name','created_at','updated_at'],
    ];
    $missing=[];
    $q=$db->prepare('SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=?');
    foreach($required as $table=>$columns){
        $q->execute([$table]);
        $absent=array_values(array_diff($columns,$q->fetchAll(PDO::FETCH_COLUMN)));
        if($absent)$missing[$table]=$absent;
    }
    return $missing;
}
function cikoko_rt_schema(PDO $db):void {
    static $done=false;
    if($done)return;
    try {
        $db->exec('CREATE TABLE IF NOT EXISTS mobile_rt_rw_letters (
          id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
          user_id VARCHAR(80) NOT NULL,
          applicant_name VARCHAR(180) NOT NULL,
          rt CHAR(2) NOT NULL, rw CHAR(2) NOT NULL,
          subject VARCHAR(240) NOT NULL,
          notes TEXT NOT NULL,
          form_json LONGTEXT NOT NULL,
          status VARCHAR(30) NOT NULL DEFAULT "menunggu_rt",
          rt_approved_by VARCHAR(80) NULL, rw_approved_by VARCHAR(80) NULL,
          rt_approved_at DATETIME NULL, rw_approved_at DATETIME NULL,
          rt_note TEXT NULL, rw_note TEXT NULL,
          rt_signature_name VARCHAR(90) NULL, rt_stamp_name VARCHAR(90) NULL,
          rw_signature_name VARCHAR(90) NULL, rw_stamp_name VARCHAR(90) NULL,
          created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
          updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
          INDEX idx_owner(user_id,id), INDEX idx_area(rt,rw,status),
          INDEX idx_rw(rw,status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
        $db->exec('CREATE TABLE IF NOT EXISTS mobile_rt_rw_signers (
          user_id VARCHAR(80) PRIMARY KEY,
          signature_name VARCHAR(90) NOT NULL,
          stamp_name VARCHAR(90) NOT NULL,
          created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
          updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
    }catch(Throwable $e){
        error_log('RT/RW schema error '.$e->getMessage());
        mobile_error('Penyimpanan surat RT/RW belum tersedia. Hubungi administrator.',503);
    }
    try{
        cikoko_rt_upgrade_legacy($db);
        $missing=cikoko_rt_schema_missing($db);
    }catch(Throwable $e){
        error_log('[Cikoko RT_RW_SCHEMA] Column inspection failed.');
        mobile_error('Struktur surat RT/RW belum dapat diperiksa. Hubungi administrator.',503);
    }
    if($missing){
        // Log column names only, never citizen data or historical signature values.
        error_log('[Cikoko RT_RW_SCHEMA] '.json_encode($missing,JSON_UNESCAPED_SLASHES));
        mobile_error('Struktur database surat RT/RW belum kompatibel (RT_RW_SCHEMA). Hubungi administrator.',503);
    }
    $done=true;
}
function cikoko_rt_snapshot(string $filename):string {
    if($filename===''||basename($filename)!==$filename)mobile_error('Berkas TTD/stempel tidak valid.',422);
    $source=__DIR__.'/private/'.$filename;
    if(!is_file($source))mobile_error('Berkas TTD/stempel sudah tidak tersedia.',422);
    $directory=__DIR__.'/private/approved';
    if(!is_dir($directory)&&!@mkdir($directory,0750,true))
        mobile_error('Folder arsip TTD/stempel tidak tersedia.',503);
    $new=bin2hex(random_bytes(24)).'.'.strtolower(pathinfo($filename,PATHINFO_EXTENSION));
    if(!copy($source,$directory.'/'.$new))mobile_error('Salinan persetujuan gagal disimpan.',503);
    @chmod($directory.'/'.$new,0600);
    return $new;
}
function cikoko_rt_can_view(array $letter,array $user,string $uid,?array $account):bool {
    $role=(string)($user['user_role']??'');
    if($role==='admin')return true;
    if(!$account||($account['role']??'')!==$role)return false;
    if(in_array($role,['admin_kelurahan','asn','lurah'],true))return true;
    if($role==='warga')return (string)$letter['user_id']===$uid;
    if(!$account)return false;
    $rw=cikoko_optional_area($account['rw']??'');
    if($rw===''||$rw!==$letter['rw'])return false;
    if($role==='rw')return true;
    return $role==='rt' && cikoko_optional_area($account['rt']??'')===$letter['rt'];
}
function cikoko_rt_row(array $item):array {
    $item['id']=(int)$item['id'];
    $item['form']=json_decode((string)$item['form_json'],true)?:[];
    $item['requires_reaffirm']=$item['status']==='menunggu_rw'&&!empty($item['rt_officer_id'])&&empty($item['rt_approved_by']);
    $item['pdf_ready']=$item['status']==='terverifikasi';
    foreach(['rt_signature_name','rt_stamp_name','rw_signature_name','rw_stamp_name'] as $k){
      $file=(string)($item[$k]??'');
      if($file===''||basename($file)!==$file||!is_file(__DIR__.'/private/approved/'.$file))$item['pdf_ready']=false;
    }
    unset($item['form_json'],$item['rt_signature_name'],$item['rt_stamp_name'],
      $item['rw_signature_name'],$item['rw_stamp_name']);
    return $item;
}
function cikoko_rt_notify_officers(string $role,string $rt,string $rw,string $title,string $message):void {
    foreach(db_read('portal_users') as $user){
        if(!($user['active']??false)||($user['role']??'')!==$role)continue;
        try {
            $candidateRw=cikoko_optional_area($user['rw']??'');
            $candidateRt=cikoko_optional_area($user['rt']??'');
        }catch(Throwable $e){continue;}
        if($candidateRw===$rw && ($role==='rw'||$candidateRt===$rt))
            mobile_emit('rt_rw_surat',$title,$message,'personal',(string)$user['id']);
    }
}
function cikoko_rt_dispatch(string $action,string $method,PDO $db,array $auth,string $uid):void {
    $role=(string)($auth['user_role']??'');
    $account=cikoko_rt_user($uid);
    if($role!=='admin'&&(!$account||($account['role']??'')!==$role))mobile_error('Akun tidak aktif atau peran berubah.',403);
    cikoko_rt_schema($db);
    $signerTable=cikoko_rt_signer_table($db);
    if($action==='rt_rw_signer_status'){
        if($method!=='GET')mobile_error('Metode tidak diizinkan.',405);
        if(!in_array($role,['rt','rw'],true))mobile_error('Akses khusus Ketua RT/RW.',403);
        $q=$db->prepare('SELECT signature_name,stamp_name FROM '.$signerTable.' WHERE user_id=?');
        $q->execute([$uid]);$row=$q->fetch(PDO::FETCH_ASSOC);
        $ready=$row && is_file(__DIR__.'/private/'.basename((string)$row['signature_name']))
           && is_file(__DIR__.'/private/'.basename((string)$row['stamp_name']));
        mobile_json(['ok'=>true,'ready'=>(bool)$ready,'has_stamp'=>$row && is_file(__DIR__.'/private/'.basename((string)$row['stamp_name']))]);
    }
    if($action==='rt_rw_signer_upload'){
        if($method!=='POST'||!in_array($role,['rt','rw'],true))mobile_error('Akses tidak diizinkan.',403);
        if(!$account)mobile_error('Akun petugas tidak ditemukan.',403);
        cikoko_rt_password($account,(string)($_POST['password']??''));
        $drawn=null;
        if(array_key_exists('signature_drawn',$_POST)){
            require_once __DIR__.'/rt-rw-drawn-signature.php';
            $drawn=cikoko_rt_drawn_signature($_POST['signature_drawn']);
            if($drawn===null)mobile_error('Tanda tangan di layar tidak valid.',422);
        }
        $q=$db->prepare('SELECT stamp_name FROM '.$signerTable.' WHERE user_id=?');
        $q->execute([$uid]);$oldStamp=(string)$q->fetchColumn();
        $canReuse=$oldStamp!=='' && basename($oldStamp)===$oldStamp && is_file(__DIR__.'/private/'.$oldStamp);
        $hasUpload=isset($_FILES['stamp']) && ($_FILES['stamp']['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_NO_FILE;
        if(!$canReuse&&!$hasUpload)mobile_error('Pilih gambar stempel resmi terlebih dahulu.',422);
        $stamp=$hasUpload?mobile_file('stamp',true):$oldStamp;
        $signature=null;
        try{
            if($drawn===null){
                $signature=mobile_file('signature',true);
            }else{
                $signature=bin2hex(random_bytes(24)).'.jpg';
                if(file_put_contents(__DIR__.'/private/'.$signature,$drawn,LOCK_EX)!==strlen($drawn))
                    throw new RuntimeException('Tanda tangan belum dapat disimpan.');
            }
            $st=$db->prepare('INSERT INTO '.$signerTable.'(user_id,signature_name,stamp_name)
              VALUES(?,?,?) ON DUPLICATE KEY UPDATE signature_name=VALUES(signature_name),
              stamp_name=VALUES(stamp_name)');
            $st->execute([$uid,$signature,$stamp]);
            // Keep previous private originals to avoid racing an in-flight approval.
            mobile_json(['ok'=>true,'ready'=>true]);
        }catch(Throwable $e){
            if($signature!==null)@unlink(__DIR__.'/private/'.$signature);
            if($hasUpload)@unlink(__DIR__.'/private/'.$stamp);
            error_log('RT/RW signer save error '.$e->getMessage());
            mobile_error('Penyimpanan TTD/stempel gagal.',503);
        }
    }
    if($action==='rt_rw_detail'){
        if($method!=='GET')mobile_error('Metode tidak diperbolehkan.',405);
        $q=$db->prepare('SELECT * FROM mobile_rt_rw_letters WHERE id=?');$q->execute([(int)($_GET['id']??0)]);
        $row=$q->fetch(PDO::FETCH_ASSOC);
        if(!$row||!cikoko_rt_can_view($row,$auth,$uid,$account))mobile_error('Surat tidak tersedia untuk akun Anda.',404);
        mobile_json(['ok'=>true,'item'=>cikoko_rt_row($row)]);
    }
    if($action==='rt_rw_pdf'){
        if($method!=='GET')mobile_error('Metode tidak diperbolehkan.',405);
        $id=(int)($_GET['id']??0);
        if($id<1)mobile_error('Nomor surat tidak valid.',422);
        $q=$db->prepare('SELECT * FROM mobile_rt_rw_letters WHERE id=?');
        $q->execute([$id]);$letter=$q->fetch(PDO::FETCH_ASSOC);
        if(!$letter||!cikoko_rt_can_view($letter,$auth,$uid,$account))
            mobile_error('Surat tidak ditemukan untuk akun Anda.',404);
        if($letter['status']!=='terverifikasi')mobile_error('Surat belum disetujui RT dan RW.',409);
        $files=[];
        foreach(['rt_signature_name','rt_stamp_name','rw_signature_name','rw_stamp_name'] as $field){
            $filename=(string)($letter[$field]??'');
            if($filename===''||basename($filename)!==$filename||
               !is_file(__DIR__.'/private/approved/'.$filename))
                mobile_error('Arsip TTD/stempel persetujuan belum lengkap. Hubungi petugas.',409);
            $files[]=__DIR__.'/private/approved/'.$filename;
        }
        $form=json_decode((string)$letter['form_json'],true)?:[];
        require_once __DIR__.'/pdf_native.php';
        cikoko_pdf_render('Surat-Pengantar-Cikoko-'.$id.'.pdf',[
            'SURAT PENGANTAR RT / RW — KELURAHAN CIKOKO',
            'REG: RT/RW-'.$id.'   Tanggal: '.$letter['created_at'],
            'WILAYAH: RT '.$letter['rt'].' / RW '.$letter['rw'],
            '',
            'Nama pemohon: '.($form['nama']??$letter['applicant_name']),
            'Tempat / Tanggal lahir: '.($form['tempat_lahir']??'').' / '.($form['tanggal_lahir']??''),
            'No KTP/KK: '.($form['no_ktp_kk']??''),
            'Agama / Kewarganegaraan: '.($form['agama']??'').' / '.($form['kewarganegaraan']??''),
            'Pendidikan: '.($form['pendidikan']??''),
            'Jenis kelamin: '.($form['jenis_kelamin']??''),
            'Status / pekerjaan: '.($form['status']??'').' / '.($form['pekerjaan']??''),
            'Alamat: '.($form['alamat']??''),
            '',
            'Maksud/Keperluan: '.($form['maksud_keperluan']??''),
            '',
            'Disetujui Ketua RT: '.($letter['rt_approved_at']??''),
            'Disetujui Ketua RW: '.($letter['rw_approved_at']??''),
            'Gambar: TTD RT | Stempel RT | TTD RW | Stempel RW (urut kiri-kanan)',
            'Ini dokumen register internal dengan gambar tanda tangan/cap,',
            'bukan Tanda Tangan Elektronik (TTE) tersertifikasi.',
        ],$files);
    }
    if($action==='rt_rw_officers'){
        if($method!=='GET')mobile_error('Metode tidak diizinkan.',405);
        if($role!=='admin')mobile_error('Hanya Admin Utama dapat mengelola wilayah petugas.',403);
        $items=[];
        foreach(db_read('portal_users') as $row)if(in_array($row['role']??'',['rt','rw'],true)){
            $items[]=['id'=>(string)$row['id'],'name'=>(string)($row['name']??''),
              'role'=>(string)$row['role'],'rt'=>(string)($row['rt']??''),
              'rw'=>(string)($row['rw']??''),'active'=>($row['active']??false)===true];
        }
        mobile_json(['ok'=>true,'items'=>$items]);
    }
    if($action==='rt_rw_officer_assign'){
        if($method!=='POST'||$role!=='admin')mobile_error('Hanya Admin Utama dapat mengatur wilayah.',403);
        $data=mobile_body();
        $officer=mobile_text($data['officer_id']??'',80);
        $users=db_read('portal_users');$found=false;
        foreach($users as &$row){
            if((string)($row['id']??'')!==$officer)continue;
            if(!in_array($row['role']??'',['rt','rw'],true))mobile_error('Akun harus berperan RT atau RW.',422);
            $row['rw']=cikoko_area($data['rw']??'');
            $row['rt']=($row['role']==='rt')?cikoko_area($data['rt']??''):'';
            $found=true;break;
        }
        unset($row);
        if(!$found)mobile_error('Petugas tidak ditemukan.',404);
        if(!db_write('portal_users',$users))mobile_error('Wilayah petugas gagal disimpan.',503);
        mobile_json(['ok'=>true,'message'=>'Wilayah petugas berhasil diperbarui.']);
    }
    if($action==='rt_rw_submit'){
        if($method!=='POST'||$role!=='warga'||!$account)mobile_error('Pengajuan hanya untuk akun warga aktif.',403);
        $rt=cikoko_area($account['rt']??'');$rw=cikoko_area($account['rw']??'');
        $input=mobile_body();$form=$input['form']??null;
        if(!is_array($form))mobile_error('Formulir tidak valid.',422);
        $keys=['nama','tempat_lahir','tanggal_lahir','no_ktp_kk','agama',
          'kewarganegaraan','pendidikan','jenis_kelamin','status','pekerjaan','alamat','maksud_keperluan'];
        $saved=[];
        foreach($keys as $key){
            $raw=$form[$key]??'';
            if(!is_string($raw))mobile_error('Isian surat tidak valid.',422);
            $value=mobile_text($raw,$key==='alamat'||$key==='maksud_keperluan'?900:180);
            if($value==='')mobile_error('Lengkapi semua isian surat.',422);
            $saved[$key]=$value;
        }
        if(!preg_match('/^\d{4}-\d{2}-\d{2}$/D',$saved['tanggal_lahir']))
            mobile_error('Format tanggal lahir harus YYYY-MM-DD.',422);
        $birth=DateTimeImmutable::createFromFormat('!Y-m-d',$saved['tanggal_lahir'],new DateTimeZone('Asia/Jakarta'));
        if(!$birth||$birth->format('Y-m-d')!==$saved['tanggal_lahir']||$birth>new DateTimeImmutable('today',new DateTimeZone('Asia/Jakarta')))
            mobile_error('Tanggal lahir tidak valid.',422);
        $subject='Surat Pengantar RT/RW';
        $json=json_encode($saved,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
        if(cikoko_rt_legacy($db)){
            $officers=['rt'=>[],'rw'=>[]];
            foreach(db_read('portal_users') as $u){
              $r=(string)($u['role']??'');
              if(empty($u['active'])||!isset($officers[$r])||cikoko_optional_area($u['rw']??'')!==$rw||
                ($r==='rt'&&cikoko_optional_area($u['rt']??'')!==$rt))continue;
              $officers[$r][]=(string)$u['id'];
            }
            if(count($officers['rt'])!==1||count($officers['rw'])!==1)mobile_error('Wilayah harus memiliki satu Ketua RT dan satu Ketua RW aktif.',422);
            $q=$db->prepare('INSERT INTO mobile_rt_rw_letters(user_id,applicant_id,applicant_name,applicant_address,rt,rw,rt_officer_id,rw_officer_id,subject,notes,form_json,status) VALUES(?,?,?,?,?,?,?,?,?,?,?,?)');
            $q->execute([$uid,$uid,$saved['nama'],$saved['alamat'],$rt,$rw,$officers['rt'][0],$officers['rw'][0],$subject,$saved['maksud_keperluan'],$json,'menunggu_rt']);
        }else{
            $q=$db->prepare('INSERT INTO mobile_rt_rw_letters(user_id,applicant_name,rt,rw,subject,notes,form_json,status) VALUES(?,?,?,?,?,?,?,?)');
            $q->execute([$uid,$saved['nama'],$rt,$rw,$subject,$saved['maksud_keperluan'],$json,'menunggu_rt']);
        }
        $id=(int)$db->lastInsertId();
        mobile_emit('rt_rw_surat','Pengajuan surat diterima','Surat pengantar Anda menunggu verifikasi Ketua RT.','personal',$uid);
        cikoko_rt_notify_officers('rt',$rt,$rw,'Pengajuan surat RT/RW','Surat pengantar baru menunggu pemeriksaan RT.');
        mobile_json(['ok'=>true,'id'=>$id,'status'=>'menunggu_rt']);
    }
    if($action==='rt_rw_list'){
        if($method!=='GET')mobile_error('Metode tidak diperbolehkan.',405);
        $cursor=max(0,(int)($_GET['before_id']??0))?:PHP_INT_MAX;
        if($role==='warga'){
            $q=$db->prepare('SELECT * FROM mobile_rt_rw_letters WHERE user_id=? AND id<? ORDER BY id DESC LIMIT 100');
            $q->execute([$uid,$cursor]);
        }elseif($role==='rt'||$role==='rw'){
            if(!$account)mobile_error('Akun petugas tidak ditemukan.',403);
            $rw=cikoko_optional_area($account['rw']??'');
            $rt=cikoko_optional_area($account['rt']??'');
            if($rw==='')mobile_json(['ok'=>true,'items'=>[]]);
            if($role==='rt'){
                if($rt==='')mobile_json(['ok'=>true,'items'=>[]]);
                $q=$db->prepare('SELECT * FROM mobile_rt_rw_letters WHERE rt=? AND rw=? AND id<? ORDER BY id DESC LIMIT 100');
                $q->execute([$rt,$rw,$cursor]);
            }else{
                $q=$db->prepare('SELECT * FROM mobile_rt_rw_letters WHERE rw=? AND id<? ORDER BY id DESC LIMIT 100');
                $q->execute([$rw,$cursor]);
            }
        }elseif(in_array($role,['admin','admin_kelurahan','asn','lurah'],true)){
            $q=$db->prepare('SELECT * FROM mobile_rt_rw_letters WHERE id<? ORDER BY id DESC LIMIT 100');$q->execute([$cursor]);
        }else{
            mobile_error('Tidak berhak melihat surat RT/RW.',403);
        }
        $items=[];
        foreach($q->fetchAll(PDO::FETCH_ASSOC) as $item)
            if(cikoko_rt_can_view($item,$auth,$uid,$account))$items[]=cikoko_rt_row($item);
        mobile_json(['ok'=>true,'items'=>$items,'next_before_id'=>count($items)===100?(int)end($items)['id']:null]);
    }
    if($action==='rt_rw_decide'||$action==='rt_rw_reaffirm'){
        if($method!=='POST'||!in_array($role,['rt','rw'],true)||!$account)
            mobile_error('Hanya Ketua RT/RW berwenang memverifikasi.',403);
        $data=mobile_body();$id=(int)($data['id']??0);
        if($id<1)mobile_error('Nomor surat tidak valid.',422);
        cikoko_rt_password($account,(string)($data['current_password']??''));
        $q=$db->prepare('SELECT * FROM mobile_rt_rw_letters WHERE id=?');
        $q->execute([$id]);$letter=$q->fetch(PDO::FETCH_ASSOC);
        if(!$letter||!cikoko_rt_can_view($letter,$auth,$uid,$account))
            mobile_error('Surat tidak tersedia untuk wilayah akun.',404);
        $expected=$role==='rt'?'menunggu_rt':'menunggu_rw';
        if($action==='rt_rw_reaffirm'){
            if($role!=='rt'||$letter['status']!=='menunggu_rw'||($letter['rt_officer_id']??'')!==$uid||!empty($letter['rt_approved_by']))
                mobile_error('Hanya Ketua RT asal dapat menegaskan ulang surat lama yang masih menunggu RW.',409);
            $q=$db->prepare('SELECT signature_name,stamp_name FROM '.$signerTable.' WHERE user_id=?');$q->execute([$uid]);$signer=$q->fetch(PDO::FETCH_ASSOC);
            if(!$signer)mobile_error('Unggah TTD dan stempel resmi terlebih dahulu.',422);
            $sig=null;$stamp=null;
            try{
              $sig=cikoko_rt_snapshot((string)$signer['signature_name']);$stamp=cikoko_rt_snapshot((string)$signer['stamp_name']);
              $q=$db->prepare("UPDATE mobile_rt_rw_letters SET rt_approved_by=?,rt_approved_at=NOW(),rt_note='Pengesahan ulang RT atas surat lama',rt_signature_name=?,rt_stamp_name=? WHERE id=? AND status='menunggu_rw' AND rt_approved_by IS NULL");
              $q->execute([$uid,$sig,$stamp,$id]);
              if($q->rowCount()!==1)mobile_error('Surat telah berubah.',409);
            }catch(Throwable $e){foreach([$sig,$stamp] as $file)if($file)@unlink(__DIR__.'/private/approved/'.$file);throw $e;}
            cikoko_rt_notify_officers('rw',$letter['rt'],$letter['rw'],'Surat menunggu Ketua RW','Ketua RT telah mengesahkan ulang surat lama.');
            mobile_json(['ok'=>true,'status'=>'menunggu_rw']);
        }
        if($letter['status']!==$expected)mobile_error('Tahap surat telah berubah. Muat ulang daftar.',409);
        $decision=(string)($data['decision']??'');
        if(!in_array($decision,['approve','reject'],true))mobile_error('Keputusan tidak valid.',422);
        $note=mobile_text($data['note']??'',1000);
        if($decision==='reject'&&$note==='')mobile_error('Alasan penolakan wajib diisi.',422);
        if($role==='rw'&&$decision==='approve'){
            foreach(['rt_signature_name','rt_stamp_name'] as $k){
              $file=(string)($letter[$k]??'');
              if($file===''||basename($file)!==$file||!is_file(__DIR__.'/private/approved/'.$file))
                mobile_error('Arsip persetujuan RT belum lengkap. Ketua RT perlu mengesahkan kembali surat lama.',409);
            }
        }
        $q=$db->prepare('SELECT signature_name,stamp_name FROM '.$signerTable.' WHERE user_id=?');
        $q->execute([$uid]);$signer=$q->fetch(PDO::FETCH_ASSOC);
        $drawn=null;
        if($decision==='approve' && array_key_exists('signature_drawn',$data)){
            require_once __DIR__.'/rt-rw-drawn-signature.php';
            $drawn=cikoko_rt_drawn_signature($data['signature_drawn']);
            if($drawn===null)mobile_error('Tanda tangan di layar tidak valid.',422);
        }
        if($decision==='approve' && (!$signer||
            ($drawn===null && !is_file(__DIR__.'/private/'.basename((string)$signer['signature_name'])))||
            !is_file(__DIR__.'/private/'.basename((string)$signer['stamp_name'])))){
            mobile_error($drawn===null?'Unggah TTD dan stempel resmi sebelum menyetujui surat.':'Daftarkan stempel resmi di menu TTD & Stempel sebelum menyetujui surat.',422);
        }
        $newStatus=$decision==='reject'?'ditolak':($role==='rt'?'menunggu_rw':'terverifikasi');
        $by=$role==='rt'?'rt_approved_by':'rw_approved_by';
        $at=$role==='rt'?'rt_approved_at':'rw_approved_at';
        $noteCol=$role==='rt'?'rt_note':'rw_note';
        $sigCol=$role==='rt'?'rt_signature_name':'rw_signature_name';
        $stampCol=$role==='rt'?'rt_stamp_name':'rw_stamp_name';
        $sigCopy=null;$stampCopy=null;
        try{
        if($drawn!==null){
            $directory=__DIR__.'/private/approved';
            if(!is_dir($directory)&&!@mkdir($directory,0750,true)&&!is_dir($directory))
                throw new RuntimeException('Arsip persetujuan tidak tersedia.');
            $sigCopy=bin2hex(random_bytes(24)).'.jpg';
            if(file_put_contents($directory.'/'.$sigCopy,$drawn,LOCK_EX)!==strlen($drawn))
                throw new RuntimeException('Tanda tangan belum dapat disimpan.');
        }elseif($decision==='approve'){
            $sigCopy=cikoko_rt_snapshot((string)$signer['signature_name']);
        }
        $stampCopy=$decision==='approve'?cikoko_rt_snapshot((string)$signer['stamp_name']):null;
        // Optimistic concurrency: two devices cannot advance the same stage.
        $stmt=$db->prepare("UPDATE mobile_rt_rw_letters SET status=?, $by=?, $at=NOW(),
            $noteCol=?, $sigCol=?, $stampCol=? WHERE id=? AND status=?");
        $stmt->execute([$newStatus,$uid,$note,$sigCopy,$stampCopy,$id,$expected]);
        if($stmt->rowCount()!==1) {
            foreach([$sigCopy,$stampCopy] as $file)if($file)@unlink(__DIR__.'/private/approved/'.$file);
            mobile_error('Tahap surat telah diproses oleh perangkat lain.',409);
        }
        }catch(Throwable $e){foreach([$sigCopy,$stampCopy] as $file)if($file)@unlink(__DIR__.'/private/approved/'.$file);throw $e;}
        $msg=$newStatus==='ditolak'?'Pengajuan surat ditolak. '.$note:
           ($newStatus==='menunggu_rw'?'Ketua RT telah menyetujui surat. Menunggu Ketua RW.':
             'Ketua RT dan RW sudah menyetujui surat.');
        mobile_emit('rt_rw_surat','Status surat pengantar diperbarui',$msg,'personal',(string)$letter['user_id']);
        if($newStatus==='menunggu_rw')cikoko_rt_notify_officers('rw',$letter['rt'],$letter['rw'],
            'Surat menunggu Ketua RW','Surat pengantar telah lolos tahap Ketua RT.');
        mobile_json(['ok'=>true,'status'=>$newStatus]);
    }
    mobile_error('Aksi surat RT/RW tidak tersedia.',404);
}
