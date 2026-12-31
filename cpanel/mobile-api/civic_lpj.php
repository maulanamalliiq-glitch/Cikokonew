<?php
declare(strict_types=1);

/**
 * LPJ / civic workflow for RT, RW and LMK.
 * Server controls all role, area, owner and approval decisions.
 * No client-provided status, signer or scope is trusted.
 */
function cikoko_civic_schema(PDO $db):void {
    static $ready=false;
    if($ready)return;
    try{
        $db->exec('CREATE TABLE IF NOT EXISTS mobile_civic_lpj (
          id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
          user_id VARCHAR(80) NOT NULL, owner_name VARCHAR(180) NOT NULL,
          kind VARCHAR(25) NOT NULL, period CHAR(7) NOT NULL,
          rt CHAR(2) NOT NULL DEFAULT "", rw CHAR(2) NOT NULL,
          payload_json LONGTEXT NOT NULL, status VARCHAR(30) NOT NULL,
          created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
          updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
          INDEX idx_owner(user_id,id), INDEX idx_scope(kind,rw,rt,status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
        $db->exec('CREATE TABLE IF NOT EXISTS mobile_civic_approval_signatures (
          approval_id BIGINT UNSIGNED PRIMARY KEY, jpeg MEDIUMBLOB NOT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
        $db->exec('CREATE TABLE IF NOT EXISTS mobile_civic_approvals (
          id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
          lpj_id BIGINT UNSIGNED NOT NULL, user_id VARCHAR(80) NOT NULL,
          duty VARCHAR(40) NOT NULL, action VARCHAR(20) NOT NULL,
          notes VARCHAR(900) NOT NULL DEFAULT "",
          created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
          INDEX idx_lpj(lpj_id,id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
        $db->exec('CREATE TABLE IF NOT EXISTS mobile_civic_pins (
          user_id VARCHAR(80) PRIMARY KEY,
          pin_hash VARCHAR(255) NOT NULL,
          failed_attempts SMALLINT UNSIGNED NOT NULL DEFAULT 0,
          locked_until DATETIME NULL,
          updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
        $db->exec('CREATE TABLE IF NOT EXISTS mobile_civic_revisions_2628 (
          id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
          lpj_id BIGINT UNSIGNED NOT NULL, actor_id VARCHAR(80) NOT NULL,
          old_period CHAR(7) NOT NULL, old_status VARCHAR(30) NOT NULL,
          old_payload LONGTEXT NOT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
          INDEX idx_lpj(lpj_id,id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
    }catch(Throwable $e){
        error_log('LPJ schema: '.$e->getMessage());
        mobile_error('Tabel LPJ belum tersedia. Hubungi pengelola sistem.',503);
    }
    $ready=true;
}
function ck_lpj_area($raw):string {
    $v=trim((string)$raw);
    return preg_match('/^0?[0-9]{1,2}$/D',$v) ? cikoko_optional_area((string)(int)$v) : '';
}
function ck_lpj_previous(PDO $db,string $kind,string $rt,string $rw,string $period):?int {
    $prev=(new DateTimeImmutable($period.'-01'))->modify('-1 month')->format('Y-m');
    $q=$db->prepare("SELECT payload_json FROM mobile_civic_lpj WHERE kind=? AND rt=? AND rw=? AND period=? AND status='selesai' LIMIT 2");
    $q->execute([$kind,$rt,$rw,$prev]);
    $rows=$q->fetchAll(PDO::FETCH_COLUMN);
    if(!$rows)return null;
    if(count($rows)>1)mobile_error('Ada lebih dari satu LPJ final bulan sebelumnya. Hubungi admin.',409);
    $p=json_decode($rows[0],true);
    $v=$p['closing']??null;
    foreach(['opening','income','total_expenses','closing'] as $k){
        if(!is_int($p[$k]??null)||$p[$k]<0||$p[$k]>1999999999998) mobile_error('Nominal LPJ final sebelumnya perlu diperiksa.',409);
    }
    if($p['opening']+$p['income']-$p['total_expenses']!==$v || $v>999999999999)
        mobile_error('Periksa saldo LPJ final sebelumnya bersama admin.',409);
    return $v;
}
function cikoko_civic_scope(array $auth,string $uid):array {
    $role=(string)($auth['user_role']??'');
    $user=cikoko_rt_user($uid);
    $duty=in_array($role,['admin','admin_kelurahan','asn','lurah','bendahara_rt','bendahara_rw','rt','rw','lmk'],true)
      && ($role==='admin'||($user&&($user['role']??'')===$role)) ? $role : '';
    $profile=$duty==='asn'?cikoko_asn_assignment(mobile_db(),$uid):null;
    if($duty==='asn' && !in_array($profile,['lurah','sekkel','kasipem','staf_pem'],true))$duty='';
    return [
      'profile'=>$profile,'duty'=>$duty,
      'rt'=>ck_lpj_area($user['rt']??''),
      'rw'=>ck_lpj_area($user['rw']??''),
    ];
}
function cikoko_civic_allowed(array $item,array $scope,string $uid):bool {
    if($scope['duty']==='')return false;
    if($scope['duty']==='admin')return true;
    if($scope['duty']==='lurah')return in_array($item['kind'],['lpj_rt','lpj_rw','lpj_lmk_a','lpj_lmk_b'],true);
    if(in_array($scope['duty'],['admin_kelurahan','asn'],true))return in_array($item['kind'],['lpj_rt','lpj_rw'],true);
    if($scope['rw']===''||$scope['rw']!==$item['rw'])return false;
    $duty=$scope['duty'];
    if(in_array($duty,['rt','bendahara_rt'],true)){
        return $item['kind']==='lpj_rt'&&$scope['rt']!==''&&$scope['rt']===$item['rt'];
    }
    if(in_array($duty,['rw','bendahara_rw'],true))return in_array($item['kind'],['lpj_rt','lpj_rw'],true);
    return $duty==='lmk'&&in_array($item['kind'],['lpj_lmk_a','lpj_lmk_b'],true);
}
function cikoko_civic_editor(array $row,array $scope):bool {
    $duty=$scope['duty'];
    if(in_array($row['kind'],['lpj_lmk_a','lpj_lmk_b'],true))return $duty==='lmk'&&$scope['rw']!==''&&$scope['rw']===$row['rw']&&in_array($row['status'],['menunggu_lmk','menunggu_kelurahan','dikembalikan'],true);
    if(!in_array($row['kind'],['lpj_rt','lpj_rw'],true))return false;
    if(!in_array($row['status'],['menunggu_ketua','menunggu_bendahara','menunggu_kelurahan','dikembalikan'],true))return false;
    return $scope['rw']!==''&&$scope['rw']===$row['rw']&&
      ($row['kind']==='lpj_rt' ? in_array($duty,['rt','bendahara_rt'],true)&&$scope['rt']!==''&&$scope['rt']===$row['rt']
        : in_array($duty,['rw','bendahara_rw'],true));
}
function cikoko_civic_version(PDO $db,array $row):string {
    $q=$db->prepare('SELECT COALESCE(MAX(id),0) FROM mobile_civic_approvals WHERE lpj_id=?');
    $q->execute([$row['id']]);
    return hash('sha256',json_encode([$row['id'],$row['period'],$row['status'],$row['payload_json'],$q->fetchColumn()]));
}
function cikoko_civic_can_review(array $row,array $scope,string $uid):bool {
    if(!cikoko_civic_allowed($row,$scope,$uid))return false;
    $required=cikoko_civic_required_duty($row);
    if($required==='kelurahan')return $scope['duty']==='asn' && ($scope['profile']??'')==='kasipem';
    if($required==='lurah')return $scope['duty']==='lurah';
    return $required!==''&&$scope['duty']===$required;
}
function cikoko_civic_notify(PDO $db,array $row,string $status):void {
    $required=cikoko_civic_required_duty(array_replace($row,['status'=>$status]));
    $targets=[(string)$row['user_id']=>true];
    $reviewers=[];
    if($required==='kelurahan'){
        $reviewers=$db->query("SELECT uid FROM mobile_asn_assignments WHERE profile='kasipem'")->fetchAll(PDO::FETCH_COLUMN);
    }
    foreach(db_read('portal_users') as $u){
      if(empty($u['active']))continue;
      $role=(string)($u['role']??'');$id=(string)($u['id']??'');
      if($id==='')continue;
      if(($required==='kelurahan'&&$role==='asn'&&in_array($id,$reviewers,true))||($required==='lurah'&&$role==='lurah'))$targets[$id]=true;
      elseif(in_array($required,['rt','rw','bendahara_rt','bendahara_rw','lmk'],true)&&$role===$required&&
        ck_lpj_area($u['rw']??'')===$row['rw']&&
        (!in_array($role,['rt','bendahara_rt'],true)||ck_lpj_area($u['rt']??'')===$row['rt']))$targets[$id]=true;
    }
    $q=$db->prepare("INSERT INTO mobile_events(category,title,message,audience,recipient) VALUES(?,'Status LPJ diperbarui',?,'personal',?)");
    foreach(array_keys($targets) as $id)$q->execute([$row['kind'],'LPJ #'.$row['id'].' periode '.$row['period'].' — '.str_replace('_',' ',$status).'.',$id]);
}
function cikoko_civic_item(PDO $db,array $row,array $scope=[],string $uid=''):array {
    $row['version']=cikoko_civic_version($db,$row);
    if($scope){$row['can_edit']=cikoko_civic_editor($row,$scope);$row['can_review']=cikoko_civic_can_review($row,$scope,$uid);}
    $row['id']=(int)$row['id'];
    $row['payload']=json_decode((string)($row['payload_json']??''),true)?:[];
    unset($row['payload_json']);
    $q=$db->prepare('SELECT duty,action,notes,created_at FROM mobile_civic_approvals WHERE lpj_id=? ORDER BY id');
    $q->execute([$row['id']]);$row['approvals']=$q->fetchAll(PDO::FETCH_ASSOC);
    return $row;
}
function cikoko_civic_required_duty(array $row):string {
    $kind=(string)$row['kind'];$status=(string)$row['status'];
    if($status==='menunggu_ketua')return $kind==='lpj_rt'?'rt':($kind==='lpj_rw'?'rw':'');
    if($status==='menunggu_bendahara')return $kind==='lpj_rt'?'bendahara_rt':($kind==='lpj_rw'?'bendahara_rw':'');
    if($status==='menunggu_lmk')return 'lmk';
    if($status==='menunggu_kelurahan'&&in_array($kind,['lpj_rt','lpj_rw'],true))return 'kelurahan';
    if($status==='menunggu_kelurahan'&&in_array($kind,['lpj_lmk_a','lpj_lmk_b'],true))return 'lurah';
    return '';
}
function cikoko_civic_dispatch(string $action,string $method,PDO $db,array $auth,string $uid):void {
    cikoko_civic_schema($db);
    $scope=cikoko_civic_scope($auth,$uid);$duty=$scope['duty'];
    if($duty==='')mobile_error('Akun tidak berwenang mengakses LPJ.',403);
    if($action==='civic_catalog'){
        if($method!=='GET')mobile_error('Metode tidak diizinkan.',405);
        $opening=null;
        $period=(string)($_GET['period']??'');
        $kind=in_array($duty,['rt','bendahara_rt'],true)?'lpj_rt':(in_array($duty,['rw','bendahara_rw'],true)?'lpj_rw':'');
        if($kind!=='' && $scope['rw']!=='' && ($kind==='lpj_rw'||$scope['rt']!=='') && preg_match('/^20[0-9]{2}-(0[1-9]|1[0-2])$/D',$period)){
            $opening=ck_lpj_previous($db,$kind,$kind==='lpj_rt'?$scope['rt']:'',$scope['rw'],$period);
        }
        $balances=[];
        if($period==='' && $kind!=='' && $scope['rw']!=='' && ($kind==='lpj_rw'||$scope['rt']!=='')){
            $q=$db->prepare("SELECT period,payload_json FROM mobile_civic_lpj WHERE kind=? AND rt=? AND rw=? AND status='selesai' ORDER BY period DESC,id DESC LIMIT 120");
            $q->execute([$kind,$kind==='lpj_rt'?$scope['rt']:'',$scope['rw']]);
            $seen=[];
            while($item=$q->fetch(PDO::FETCH_ASSOC)){
                if(!preg_match('/^20[0-9]{2}-(0[1-9]|1[0-2])$/D',$item['period']))continue;
                $next=(new DateTimeImmutable($item['period'].'-01'))->modify('+1 month')->format('Y-m');
                if(isset($seen[$next])){unset($balances[$next]);continue;}
                $seen[$next]=true;
                $v=json_decode($item['payload_json'],true);
                if(is_int($v['closing']??null)&&$v['closing']>=0&&$v['closing']<=999999999999
                    &&is_int($v['opening']??null)&&is_int($v['income']??null)&&is_int($v['total_expenses']??null)
                    &&$v['opening']+$v['income']-$v['total_expenses']===$v['closing'])$balances[$next]=$v['closing'];
            }
        }
        mobile_json(['ok'=>true,'lpj_openings'=>(object)$balances,'previous_closing'=>$opening,'draft_key'=>hash('sha256',json_encode([$uid,$scope])),'scope'=>$scope,'kinds'=>['lpj_rt','lpj_rw','lpj_lmk_a','lpj_lmk_b']]);
    }
    if($action==='civic_recap'){
        if($method!=='GET')mobile_error('Metode tidak diizinkan.',405);
        if($duty!=='lurah')mobile_error('Rekap seluruh wilayah khusus Lurah.',403);
        $period=(string)($_GET['period']??date('Y-m'));
        if(!preg_match('/^20[0-9]{2}-(0[1-9]|1[0-2])$/D',$period))mobile_error('Periode harus YYYY-MM.',422);
        $q=$db->prepare("SELECT kind,rw,status,payload_json FROM mobile_civic_lpj WHERE period=? AND kind IN ('lpj_rt','lpj_rw','lpj_lmk_a','lpj_lmk_b') ORDER BY kind,rw,id");
        $q->execute([$period]);$groups=[];
        while($row=$q->fetch(PDO::FETCH_ASSOC)){
            $kind=$row['kind'];$rw=$row['rw'];$key=$kind.'|'.$rw;
            if(!isset($groups[$key]))$groups[$key]=['kind'=>$kind,'rw'=>$rw,'count'=>0,'verified'=>0,'pending'=>0,'returned'=>0,'invalid_finance'=>0,'opening'=>0,'income'=>0,'expenses'=>0,'closing'=>0];
            $g=&$groups[$key];$g['count']++;
            if($row['status']==='selesai'){
                $g['verified']++;$p=json_decode((string)$row['payload_json'],true);
                $fields=['opening','income','total_expenses','closing'];$valid=is_array($p);
                foreach($fields as $field)if(!$valid||!is_int($p[$field]??null)||$p[$field]<0||$p[$field]>1999999999998){$valid=false;break;}
                if(!$valid||$p['opening']+$p['income']-$p['total_expenses']!==$p['closing'])$g['invalid_finance']++;
                else{$g['opening']+=$p['opening'];$g['income']+=$p['income'];$g['expenses']+=$p['total_expenses'];$g['closing']+=$p['closing'];}
            }elseif($row['status']==='dikembalikan')$g['returned']++;
            else $g['pending']++;
            unset($g);
        }
        // Distinct categories are intentionally not summed: RT/RW/LMK can
        // represent related funds and transfers. Only final valid figures count.
        mobile_json(['ok'=>true,'period'=>$period,'items'=>array_values($groups),'financial_scope'=>'selesai_valid_only']);
    }
    if($action==='civic_list'){
        if($method!=='GET')mobile_error('Metode tidak diizinkan.',405);
        $limit=100;$before=max(0,(int)($_GET['before_id']??0));
        $cursor=$before>0?$before:PHP_INT_MAX;
        if(in_array($duty,['admin','admin_kelurahan','asn','lurah'],true)){
            $q=$db->prepare('SELECT * FROM mobile_civic_lpj WHERE id<? '.(in_array($duty,['admin','lurah'],true)?"AND kind IN ('lpj_rt','lpj_rw','lpj_lmk_a','lpj_lmk_b')":"AND kind IN ('lpj_rt','lpj_rw')").' ORDER BY id DESC LIMIT 100');
            $q->execute([$cursor]);
        }
        elseif($scope['rw']==='')mobile_json(['ok'=>true,'items'=>[],'next_before_id'=>null]);
        else{
            $filter=in_array($duty,['rt','bendahara_rt'],true)?"kind='lpj_rt' AND rt=?":(in_array($duty,['rw','bendahara_rw'],true)?"kind IN ('lpj_rt','lpj_rw')":"kind IN ('lpj_lmk_a','lpj_lmk_b')");
            $q=$db->prepare('SELECT * FROM mobile_civic_lpj WHERE id<? AND rw=? AND '.$filter.' ORDER BY id DESC LIMIT 100');
            $params=[$cursor,$scope['rw']];if(in_array($duty,['rt','bendahara_rt'],true))$params[]=$scope['rt'];
            $q->execute($params);
        }
        $rows=[];
        foreach($q->fetchAll(PDO::FETCH_ASSOC) as $item){
            if(cikoko_civic_allowed($item,$scope,$uid)){
                $rows[]=['id'=>(int)$item['id'],'kind'=>$item['kind'],'period'=>$item['period'],
                  'status'=>$item['status'],'owner_name'=>$item['owner_name'],
                  'rt'=>$item['rt'],'rw'=>$item['rw'],'created_at'=>$item['created_at'],
                  'can_edit'=>cikoko_civic_editor($item,$scope),'can_review'=>cikoko_civic_can_review($item,$scope,$uid)];
            }
        }
        mobile_json(['ok'=>true,'items'=>$rows,'next_before_id'=>count($rows)===$limit?(int)end($rows)['id']:null]);
    }
    if(in_array($action,['civic_submit','civic_edit'],true)){
        if($method!=='POST')mobile_error('Metode tidak diizinkan.',405);
        $body=mobile_body();
        $kind=(string)($body['kind']??'');
        $duties=['lpj_rt'=>['rt','bendahara_rt'],'lpj_rw'=>['rw','bendahara_rw'],
          'lpj_lmk_a'=>['lmk'],'lpj_lmk_b'=>['lmk']];
        if(!isset($duties[$kind])||!in_array($duty,$duties[$kind],true))
            mobile_error('Jabatan akun tidak berwenang mengirim jenis LPJ ini.',403);
        $rw=$scope['rw'];$rt=$scope['rt'];
        if($rw===''||($kind==='lpj_rt'&&$rt===''))
            mobile_error('Wilayah akun belum ditetapkan oleh Admin Utama.',422);
        $period=(string)($body['period']??'');
        if(!preg_match('/^20[0-9]{2}-(0[1-9]|1[0-2])$/D',$period))
            mobile_error('Periode harus YYYY-MM.',422);
        $fields=$body['fields']??null;
        if(!is_array($fields))mobile_error('Data keuangan LPJ tidak valid.',422);
        $opening=$fields['opening']??null;$income=$fields['income']??null;
        if(!is_int($opening)||!is_int($income)||$opening<0||$income<0
            ||$opening>999999999999||$income>999999999999)
            mobile_error('Nominal saldo dan penerimaan tidak valid.',422);
        $entries=$fields['entries']??null;
        if(!is_array($entries)||count($entries)>60)mobile_error('Daftar pengeluaran maksimal 60 kegiatan.',422);
        $safe=[];$spent=0;
        foreach($entries as $entry){
            if(!is_array($entry)||!is_int($entry['amount']??null))
                mobile_error('Rincian pengeluaran tidak valid.',422);
            $name=mobile_text($entry['activity']??'',180);
            $amount=$entry['amount'];$note=mobile_text($entry['notes']??'',500);
            if(mobile_strlen($name)<3||$amount<0||$amount>999999999999)
                mobile_error('Nama kegiatan atau jumlah pengeluaran tidak valid.',422);
            $spent+=$amount;
            if($spent>($opening+$income))mobile_error('Pengeluaran melebihi penerimaan.',422);
            $safe[]=['activity'=>$name,'amount'=>$amount,'notes'=>$note];
        }
        $payload=['opening'=>$opening,'income'=>$income,'entries'=>$safe,
          'total_expenses'=>$spent,'closing'=>$opening+$income-$spent];
        $owner=cikoko_rt_user($uid);
        if(!$owner)mobile_error('Akun pemohon tidak aktif.',403);
        $status=str_starts_with($kind,'lpj_lmk')?'menunggu_lmk':'menunggu_ketua';
        $rt=$kind==='lpj_rt'?$rt:'';
        if(in_array($kind,['lpj_rt','lpj_rw'],true)){
            $previous=ck_lpj_previous($db,$kind,$rt,$rw,$period);
            if($previous!==null && $opening!==$previous)
                mobile_error('Saldo awal harus sama dengan saldo akhir bulan sebelumnya sebesar Rp '.number_format($previous,0,',','.').'.',422);
        }
        $encoded=json_encode($payload,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
        $lock='civic2628:'.substr(hash('sha256',$kind.'|'.$rw.'|'.$rt.'|'.$period),0,48);
        $q=$db->prepare('SELECT GET_LOCK(?,10)');$q->execute([$lock]);
        if((int)$q->fetchColumn()!==1)mobile_error('LPJ sedang diproses. Coba lagi.',503);
        try{
          $db->beginTransaction();
          if($action==='civic_edit'){
            $id=(int)($body['id']??0);
            $q=$db->prepare('SELECT * FROM mobile_civic_lpj WHERE id=? FOR UPDATE');$q->execute([$id]);$row=$q->fetch(PDO::FETCH_ASSOC);
            if(!$row||$row['kind']!==$kind||!cikoko_civic_editor($row,$scope))mobile_error('LPJ tidak dapat diedit oleh akun ini.',403);
            if(!hash_equals(cikoko_civic_version($db,$row),(string)($body['version']??'')))mobile_error('LPJ telah berubah. Muat ulang.',409);
            $q=$db->prepare('SELECT id FROM mobile_civic_lpj WHERE kind=? AND rt=? AND rw=? AND period=? AND id<>? LIMIT 1');
            $q->execute([$kind,$rt,$rw,$period,$id]);if($q->fetchColumn())mobile_error('LPJ wilayah untuk periode ini sudah ada.',409);
            $q=$db->prepare('INSERT INTO mobile_civic_revisions_2628(lpj_id,actor_id,old_period,old_status,old_payload) VALUES(?,?,?,?,?)');
            $q->execute([$id,$uid,$row['period'],$row['status'],$row['payload_json']]);
            $q=$db->prepare('UPDATE mobile_civic_lpj SET period=?,payload_json=?,status=? WHERE id=?');$q->execute([$period,$encoded,$status,$id]);
            $q=$db->prepare("INSERT INTO mobile_civic_approvals(lpj_id,user_id,duty,action,notes) VALUES(?,?,?,'edit','Revisi; seluruh persetujuan tahap sebelumnya harus diulang.')");
            $q->execute([$id,$uid,$duty]);
          }else{
            $q=$db->prepare('SELECT id FROM mobile_civic_lpj WHERE kind=? AND rt=? AND rw=? AND period=? LIMIT 1');$q->execute([$kind,$rt,$rw,$period]);
            if($q->fetchColumn())mobile_error('LPJ wilayah untuk periode ini sudah ada. Gunakan Edit LPJ.',409);
            $stmt=$db->prepare('INSERT INTO mobile_civic_lpj(user_id,owner_name,kind,period,rt,rw,payload_json,status) VALUES(?,?,?,?,?,?,?,?)');
            $stmt->execute([$uid,mobile_text($owner['name']??'',180),$kind,$period,$rt,$rw,$encoded,$status]);$id=(int)$db->lastInsertId();
          }
          $q=$db->prepare('SELECT * FROM mobile_civic_lpj WHERE id=?');$q->execute([$id]);$row=$q->fetch(PDO::FETCH_ASSOC);
          cikoko_civic_notify($db,$row,$status);$db->commit();
        }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
        finally{$q=$db->prepare('SELECT RELEASE_LOCK(?)');$q->execute([$lock]);}
        mobile_json(['ok'=>true,'id'=>$id,'status'=>$status]);
    }
    if($action==='civic_pin_set'){
        if($method!=='POST'||!in_array($duty,['rt','rw','bendahara_rt','bendahara_rw','lmk','admin_kelurahan','asn','lurah'],true))
            mobile_error('Akun tidak berwenang mengatur PIN LPJ.',403);
        $body=mobile_body();
        $pin=(string)($body['pin']??'');
        if(!preg_match('/^[0-9]{6}$/D',$pin))mobile_error('PIN harus enam angka.',422);
        $owner=cikoko_rt_user($uid);
        if(!$owner)mobile_error('Akun tidak ditemukan.',403);
        cikoko_rt_password($owner,(string)($body['current_password']??''));
        $hash=password_hash($pin,PASSWORD_DEFAULT);
        $q=$db->prepare('INSERT INTO mobile_civic_pins(user_id,pin_hash) VALUES(?,?)
          ON DUPLICATE KEY UPDATE pin_hash=VALUES(pin_hash),failed_attempts=0,locked_until=NULL');
        $q->execute([$uid,$hash]);
        mobile_json(['ok'=>true,'message'=>'PIN persetujuan telah disimpan.']);
    }
    if($action==='civic_detail'||$action==='civic_review'||$action==='civic_pdf'){
        if($action==='civic_detail'||$action==='civic_pdf') {
            if($method!=='GET')mobile_error('Metode tidak diperbolehkan.',405);
            $id=(int)($_GET['id']??0);
        }else{
            if($method!=='POST')mobile_error('Metode tidak diperbolehkan.',405);
            $body=mobile_body();$id=(int)($body['id']??0);
        }
        if($id<=0)mobile_error('Nomor LPJ tidak valid.',422);
        $q=$db->prepare('SELECT * FROM mobile_civic_lpj WHERE id=?');
        $q->execute([$id]);$row=$q->fetch(PDO::FETCH_ASSOC);
        if(!$row||!cikoko_civic_allowed($row,$scope,$uid))
            mobile_error('LPJ tidak tersedia untuk akun atau wilayah ini.',404);
        if($action==='civic_detail'){
            mobile_json(['ok'=>true,'item'=>cikoko_civic_item($db,$row,$scope,$uid)]);
        }
        if($action==='civic_pdf'){
            $doc=cikoko_civic_item($db,$row);
            if (in_array($row['kind'],['lpj_rt','lpj_rw'],true)) {
                $duties=$row['kind']==='lpj_rt'?['rt','bendahara_rt']:['rw','bendahara_rw'];
                $q=$db->prepare('SELECT a.user_id,a.duty,a.action,s.jpeg FROM mobile_civic_approvals a LEFT JOIN mobile_civic_approval_signatures s ON s.approval_id=a.id WHERE a.lpj_id=? ORDER BY a.id');
                $q->execute([$id]);
                $signers=[];
                $chairSignature=null;
                foreach ($q->fetchAll(PDO::FETCH_ASSOC) as $approval) {
                    if (in_array($approval['action'],['edit','return'],true)) {
                        $signers=[];
                        $chairSignature=null;
                    } elseif ($approval['action']==='approve' && in_array($approval['duty'],$duties,true)) {
                        $signers[$approval['duty']]=(string)$approval['user_id'];
                        if($approval['duty']===$duties[0])$chairSignature=$approval['jpeg'];
                    }
                }
                $names=[];
                foreach (db_read('portal_users') as $account) {
                    if (!is_array($account)) continue;
                    $accountId=(string)($account['id']??'');
                    $name=trim((string)($account['name']??''));
                    if ($accountId==='' || $name==='') continue;
                    if (($signers[$duties[0]]??null)===$accountId) $names['chair']=$name;
                    if (($signers[$duties[1]]??null)===$accountId) $names['treasurer']=$name;
                }
                require_once __DIR__.'/civic-lpj-document.php';
                $pdf=cikoko_lpj_pdf($doc,$names,$chairSignature);
                header('Cache-Control: private, no-store');
                header('Content-Type: application/pdf');
                header('Content-Disposition: inline; filename="Cikoko-LPJ-'.$id.'.pdf"');
                header('Content-Length: '.strlen($pdf));
                echo $pdf;
                exit;
            }
            $payload=$doc['payload'];
            $status=$doc['status']==='selesai'?'SELESAI / DIPERIKSA':'BELUM DISETUJUI / DRAF';
            $lines=[
              'LAPORAN PERTANGGUNGJAWABAN (LPJ) — KELURAHAN CIKOKO',
              'REG LPJ: '.$id.'   JENIS: '.$row['kind'].'   PERIODE: '.$row['period'],
              'Status: '.$status,
              'Petugas penyusun: '.$row['owner_name'],
              'Wilayah: RT '.($row['rt']?:'-').' / RW '.$row['rw'],
              '',
              'RINGKASAN KEUANGAN',
              'Saldo awal: Rp '.($payload['opening']??0),
              'Penerimaan: Rp '.($payload['income']??0),
              'Pengeluaran: Rp '.($payload['total_expenses']??0),
              'Saldo akhir: Rp '.($payload['closing']??0),
              '',
              'RINCIAN KEGIATAN / PENGELUARAN',
            ];
            foreach(($payload['entries']??[]) as $i=>$entry)if(is_array($entry)){
                $lines[]=($i+1).'. '.($entry['activity']??'').' — Rp '.($entry['amount']??0);
                if(!empty($entry['notes']))$lines[]='     Keterangan: '.$entry['notes'];
            }
            $lines[]='';$lines[]='RIWAYAT PEMERIKSAAN';
            foreach($doc['approvals'] as $approval){
                $lines[]=$approval['duty'].' | '.$approval['action'].' | '.$approval['created_at'];
                if($approval['notes']!=='')$lines[]='Catatan: '.$approval['notes'];
            }
            $lines[]='';
            $lines[]='Kolom tanda tangan basah petugas berwenang: ______________________________';
            $lines[]='Dokumen cetak ini bukan tanda tangan elektronik (TTE) tersertifikasi.';
            require_once __DIR__.'/pdf_native.php';
            cikoko_pdf_render('Cikoko-LPJ-'.$id.'.pdf',$lines);
        }
        $required=cikoko_civic_required_duty($row);
        if(!cikoko_civic_can_review($row,$scope,$uid))
            mobile_error('Tidak berwenang menyetujui LPJ pada tahap ini.',403);
        $decision=(string)($body['decision']??'');
        if(!in_array($decision,['approve','return'],true))
            mobile_error('Keputusan LPJ tidak dikenal.',422);
        $notes=mobile_text($body['notes']??'',900);
        if($decision==='return'&&mobile_strlen($notes)<5)
            mobile_error('Alasan pengembalian minimal lima karakter.',422);
        if($decision==='approve'){
            $pin=(string)($body['pin']??'');
            $q=$db->prepare('SELECT pin_hash,failed_attempts,locked_until FROM mobile_civic_pins WHERE user_id=?');
            $q->execute([$uid]);$pinRow=$q->fetch(PDO::FETCH_ASSOC);
            if($pinRow && $pinRow['locked_until']!==null &&
               strtotime((string)$pinRow['locked_until'])>time())
                mobile_error('PIN terkunci sementara akibat percobaan berulang.',429);
            if(!$pinRow||!preg_match('/^[0-9]{6}$/D',$pin)||
               !password_verify($pin,(string)$pinRow['pin_hash'])){
                if($pinRow){
                    $fail=$db->prepare('UPDATE mobile_civic_pins SET
                      failed_attempts=failed_attempts+1,
                      locked_until=IF(failed_attempts+1>=5,DATE_ADD(NOW(),INTERVAL 15 MINUTE),NULL)
                      WHERE user_id=?');
                    $fail->execute([$uid]);
                }
                mobile_error('PIN persetujuan tidak sesuai.',403);
            }
            $db->prepare('UPDATE mobile_civic_pins SET failed_attempts=0,locked_until=NULL
              WHERE user_id=?')->execute([$uid]);
        }
        $drawn=null;
        if($decision==='approve' && in_array($required,['rt','rw'],true)){
            // Profile registered by this chair, after PIN verification only.
            require_once __DIR__.'/lpj-profile-seal.php';
            $drawn=ck_lpj_profile_seal($db,$uid);
        }
        if($row['status']==='menunggu_bendahara' && $decision==='approve')cikoko_asn_schema($db);
        $db->beginTransaction();
        try{
          $q=$db->prepare('SELECT * FROM mobile_civic_lpj WHERE id=? FOR UPDATE');$q->execute([$id]);$fresh=$q->fetch(PDO::FETCH_ASSOC);
          if(!$fresh||!cikoko_civic_can_review($fresh,$scope,$uid)||!hash_equals(cikoko_civic_version($db,$fresh),(string)($body['version']??'')))mobile_error('LPJ berubah atau tahap tidak sesuai. Muat ulang.',409);
          if($decision==='approve' && $fresh['status']==='menunggu_kelurahan' && in_array($fresh['kind'],['lpj_rt','lpj_rw'],true)){
              $prev=ck_lpj_previous($db,$fresh['kind'],$fresh['rt'],$fresh['rw'],$fresh['period']);
              $values=json_decode($fresh['payload_json'],true);
              if($prev!==null && ($values['opening']??null)!==$prev)mobile_error('Saldo awal berbeda dari bulan sebelumnya. Kembalikan LPJ untuk revisi.',409);
          }
          $status=$decision==='return'?'dikembalikan':match($fresh['status']){
            'menunggu_ketua'=>'menunggu_bendahara','menunggu_bendahara','menunggu_lmk'=>'menunggu_kelurahan',default=>'selesai'};
          $q=$db->prepare('UPDATE mobile_civic_lpj SET status=? WHERE id=?');$q->execute([$status,$id]);
          $q=$db->prepare('INSERT INTO mobile_civic_approvals(lpj_id,user_id,duty,action,notes) VALUES(?,?,?,?,?)');
          $q->execute([$id,$uid,$duty,$decision,$notes]);
          if($drawn!==null){
            $approvalId=$db->lastInsertId();
            $db->prepare('INSERT INTO mobile_civic_approval_signatures(approval_id,jpeg) VALUES(?,?)')->execute([$approvalId,$drawn]);
          }
          cikoko_civic_notify($db,$fresh,$status);$db->commit();
        }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
        mobile_json(['ok'=>true,'status'=>$status]);
    }
    mobile_error('Aksi LPJ tidak tersedia.',404);
}
