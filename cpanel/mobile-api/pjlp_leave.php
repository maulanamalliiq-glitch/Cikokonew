<?php
declare(strict_types=1);

/**
 * Cikoko PPSU leave API, mounted from index.php before its main auth/router.
 * Requires migrate_pjlp_leave.sql and existing mobile_auth(), mobile_db().
 * Official QR files are server-private and appear only on an approved PDF.
 */
function pjlp_fail(string $message, int $status=422):void { mobile_error($message,$status); }
function pjlp_admin(array $actor):bool { return in_array((string)$actor['user_role'],['admin','admin_kelurahan'],true); }
function pjlp_date(string $raw):?DateTimeImmutable {
 if(!preg_match('/^\d{4}-\d{2}-\d{2}$/D',$raw))return null;
 $d=DateTimeImmutable::createFromFormat('!Y-m-d',$raw);
 return $d&&$d->format('Y-m-d')===$raw?$d:null;
}
function pjlp_employee(PDO $db,string $uid):?array {
 $s=$db->prepare('SELECT * FROM pjlp_employees WHERE user_id=? AND active=1');
 $s->execute([$uid]);return $s->fetch(PDO::FETCH_ASSOC)?:null;
}
function pjlp_audit(PDO $db,?int $requestId,string $actor,string $event,array $details=[]):void {
 $s=$db->prepare('INSERT INTO pjlp_leave_audit(request_id,actor_user_id,event_name,details_json) VALUES(?,?,?,?)');
 $s->execute([$requestId,$actor,$event,json_encode($details,JSON_UNESCAPED_UNICODE)]);
}
function pjlp_notify(PDO $db,string $recipient,string $title,string $message):void {
 try{
  $s=$db->prepare("INSERT INTO mobile_events(category,title,message,audience,recipient) VALUES('leave',?,?,'personal',?)");
  $s->execute([$title,$message,$recipient]);
 }catch(Throwable $e){error_log('PJLP leave notification: '.$e->getMessage());}
}
function pjlp_valid_official(PDO $db,string $uid):?array {
 $s=$db->prepare('SELECT * FROM pjlp_officials WHERE user_id=?');
 $s->execute([$uid]);return $s->fetch(PDO::FETCH_ASSOC)?:null;
}
// Resolve the single active official from the existing QR Pejabat roster.
function pjlp_route_officials(PDO $db):array {
 $accounts=[];foreach(db_read('portal_users') as $p)if(is_array($p)&&!empty($p['active']))$accounts[(string)($p['id']??'')]=$p;
 $ek=[];$lr=[];
 foreach($db->query('SELECT * FROM pjlp_officials')->fetchAll(PDO::FETCH_ASSOC) as $o){
  $id=(string)$o['user_id'];$role=(string)($accounts[$id]['role']??'');$title=(string)$o['title'];
  if(in_array($role,['asn','admin_kelurahan'],true)&&preg_match('/\bkasi\b.*(?:ekbang|ekonomi.*pembangunan)/iu',$title))$ek[]=$o;
  if($role==='lurah'&&preg_match('/\blurah\b/iu',$title))$lr[]=$o;
 }
 return ['ekbang'=>count($ek)===1?$ek[0]:null,'lurah'=>count($lr)===1?$lr[0]:null];
}
function pjlp_supervisor_approved(PDO $db,int $id,string $ekbang):bool {
 if($ekbang==='')return false;
 $q=$db->prepare("SELECT actor_user_id,decision FROM pjlp_leave_approvals WHERE request_id=? AND stage='supervisor' ORDER BY id DESC LIMIT 1");
 $q->execute([$id]);$a=$q->fetch(PDO::FETCH_ASSOC);
 return $a&&$a['decision']==='approve'&&(string)$a['actor_user_id']===$ekbang;
}
function pjlp_effective_status(string $status,bool $ekbangApproved):string {
 if(in_array($status,['pending_admin','pending_supervisor','pending_lurah'],true))return $status==='pending_lurah'&&$ekbangApproved?'pending_lurah':'pending_supervisor';
 return $status;
}
function pjlp_review_stage(string $status,string $uid,string $role,array $route):string {
 if($status==='pending_supervisor'&&in_array($role,['asn','admin_kelurahan'],true)&&$uid!==''&&$uid===(string)($route['ekbang']['user_id']??''))return 'supervisor';
 if($status==='pending_lurah'&&$role==='lurah'&&$uid!==''&&$uid===(string)($route['lurah']['user_id']??''))return 'lurah';
 return '';
}
function pjlp_route_status(PDO $db,array $r,array $route):string {
 return pjlp_effective_status((string)$r['status'],pjlp_supervisor_approved($db,(int)$r['id'],(string)($route['ekbang']['user_id']??'')));
}
function pjlp_require_route(array $route):void {
 if(!$route['ekbang']||!$route['lurah'])pjlp_fail('Admin harus menghubungkan satu akun Kasi Ekonomi dan Pembangunan aktif serta satu akun Lurah aktif di menu QR Pejabat.',409);
}
// Critical routing events are inserted inside the same transaction as the decision.
function pjlp_route_notify(PDO $db,string $recipient,string $title,string $message):void {
 $s=$db->prepare("INSERT INTO mobile_events(category,title,message,audience,recipient) VALUES('leave',?,?,'personal',?)");
 $s->execute([$title,$message,$recipient]);
}
// Compatibility: store cancellation in the existing terminal rejected state,
// accompanied by an immutable, transactionally written cancellation audit.
// The API exposes cancelled, never rejected, for these specific requests.
// Existing balance, calendar and attendance queries then release the original
// reserved/used days without changing the annual allowance or sick adjustment.
function pjlp_cancellation(PDO $db,int $id):?array {
 $q=$db->prepare("SELECT actor_user_id,details_json FROM pjlp_leave_audit WHERE request_id=? AND event_name='cancelled_unused' ORDER BY id DESC LIMIT 1");
 $q->execute([$id]);$a=$q->fetch(PDO::FETCH_ASSOC);
 if(!$a)return null;
 $v=json_decode((string)$a['details_json'],true);
 return is_array($v)?$v:null;
}
function pjlp_cancel_unused(PDO $db,array $actor,int $id,string $reason,int $expectedDays):array {
 if(!pjlp_admin($actor))pjlp_fail('Hanya Admin berwenang yang dapat membatalkan cuti.',403);
 if($id<1||trim($reason)===''||$expectedDays<1)pjlp_fail('Pengajuan, jumlah hari dan alasan pembatalan wajib dikonfirmasi.');
 $lock=false;
 try {
  $q=$db->query("SELECT GET_LOCK('cikoko_pjlp_calendar_exclusive',15)");
  if((int)$q->fetchColumn()!==1)pjlp_fail('Kalender cuti sedang diproses. Coba lagi.',503);
  $lock=true;
  $db->beginTransaction();
  $r=pjlp_request($db,$id,true);
  if(!$r)pjlp_fail('Pengajuan tidak ditemukan.',404);
  if(pjlp_cancellation($db,$id))pjlp_fail('Cuti sudah dibatalkan dan saldo sudah dikembalikan.',409);
  if($r['status']!=='approved')pjlp_fail('Hanya cuti yang sudah disetujui dapat dikembalikan.',409);
  $days=(int)$r['requested_days'];
  if($days<1||$days!==$expectedDays)pjlp_fail('Jumlah hari berubah. Muat ulang pengajuan terlebih dahulu.',409);
  $balance=$db->prepare('SELECT allowance_days,adjustment_days FROM pjlp_leave_balances WHERE employee_id=? AND leave_year=? FOR UPDATE');
  $balance->execute([(int)$r['employee_id'],(int)$r['leave_year']]);
  if(!$balance->fetch(PDO::FETCH_ASSOC))pjlp_fail('Saldo tahun cuti ini belum tersedia. Hubungi Admin.',409);
  // Never alter requested_days, allowance_days, adjustment_days, official_number,
  // approval history, or the original PDF hash/file. Release only this request.
  $q=$db->prepare("UPDATE pjlp_leave_requests SET status='rejected' WHERE id=? AND status='approved'");
  $q->execute([$id]);if($q->rowCount()!==1)pjlp_fail('Status berubah. Muat ulang pengajuan.',409);
  pjlp_audit($db,$id,(string)$actor['user_id'],'cancelled_unused',[
   'reason'=>$reason,'returned_days'=>$days,'leave_year'=>(int)$r['leave_year'],
   'previous_status'=>'approved','official_number'=>$r['official_number'],
   'cancelled_at'=>date('c')
  ]);
  pjlp_route_notify($db,(string)$r['user_id'],'Cuti PJLP dibatalkan','Pengajuan nomor '.$id.' dibatalkan oleh Admin. Saldo '.$days.' hari tahun '.$r['leave_year'].' telah dikembalikan.');
  $db->commit();
  return ['ok'=>true,'status'=>'cancelled','returned_days'=>$days,'leave_year'=>(int)$r['leave_year']];
 }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
 finally{if($lock)$db->query("SELECT RELEASE_LOCK('cikoko_pjlp_calendar_exclusive')");}
}
function pjlp_days(PDO $db,DateTimeImmutable $start,DateTimeImmutable $end):int {
 $s=$db->prepare('SELECT holiday_date FROM pjlp_holidays WHERE holiday_date BETWEEN ? AND ?');
 $s->execute([$start->format('Y-m-d'),$end->format('Y-m-d')]);
 $off=array_flip($s->fetchAll(PDO::FETCH_COLUMN));
 $n=0;
 for($d=$start;$d<=$end;$d=$d->modify('+1 day')){
  if((int)$d->format('N')<=5&&!isset($off[$d->format('Y-m-d')]))$n++;
 }
 return $n;
}
function pjlp_request(PDO $db,int $id,bool $lock=false):?array {
 $sql='SELECT r.*,e.user_id,e.id_phl,e.full_name,e.position_name,e.work_unit,e.hired_on,e.supervisor_user_id FROM pjlp_leave_requests r JOIN pjlp_employees e ON e.id=r.employee_id WHERE r.id=?'.($lock?' FOR UPDATE':'');
 $s=$db->prepare($sql);$s->execute([$id]);return $s->fetch(PDO::FETCH_ASSOC)?:null;
}
function pjlp_allow_view(array $r,array $u):bool {
 return pjlp_admin($u)||in_array((string)$u['user_role'],['lurah'],true)||(string)$r['user_id']===(string)$u['user_id']||(string)$r['supervisor_user_id']===(string)$u['user_id'];
}
function pjlp_user(array $actor):array {
 $profile=null;
 foreach(db_read('portal_users') as $p){
  if((string)($p['id']??'')===(string)$actor['user_id']&&($p['active']??false)){$profile=$p;break;}
 }
 return $profile??[];
}
function pjlp_private_dir(string $part):string {
 $base=__DIR__.'/private/pjlp/'.$part;
 if(!is_dir($base)&&!mkdir($base,0750,true)&&!is_dir($base))pjlp_fail('Penyimpanan berkas cuti belum siap',503);
 return $base;
}
/**
 * Fetch a QR PNG encoding only the public random-token URL (no personal data).
 * QuickChart is a QR rendering service; never send private profile fields.
 */
function pjlp_generate_public_qr(string $token):string {
 $public='https://datawebs.my.id/mobile-api/pjlp_profile.php?id='.$token;
 $service='https://quickchart.io/qr?size=360&margin=2&format=png&text='.rawurlencode($public);
 if(!function_exists('curl_init'))pjlp_fail('Hosting memerlukan ekstensi cURL untuk membuat QR otomatis',503);
 $ch=curl_init($service);
 curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_FOLLOWLOCATION=>false,
  CURLOPT_CONNECTTIMEOUT=>5,CURLOPT_TIMEOUT=>15,CURLOPT_SSL_VERIFYPEER=>true,
  CURLOPT_MAXREDIRS=>0,CURLOPT_HTTPHEADER=>['Accept: image/png']]);
 $bytes=curl_exec($ch);$code=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE);curl_close($ch);
 if(!is_string($bytes)||$code!==200||strlen($bytes)>300000||strlen($bytes)<100)
  pjlp_fail('Layanan pembuatan QR sedang tidak tersedia. Silakan coba lagi.',503);
 $info=@getimagesizefromstring($bytes);
 if(!$info||($info[2]??0)!==IMAGETYPE_PNG||$info[0]<200||$info[0]>800||$info[1]<200||$info[1]>800)
  pjlp_fail('Gambar QR dari layanan eksternal tidak valid',503);
 $filename=bin2hex(random_bytes(16)).'.png';
 if(file_put_contents(pjlp_private_dir('qr').'/'.$filename,$bytes,LOCK_EX)===false)
  pjlp_fail('Tidak dapat menyimpan QR pimpinan',503);
 return $filename;
}
function pjlp_store_photo(string $encoded):string {
 if(strlen($encoded)>2900000)pjlp_fail('Foto maksimal 2 MB');
 $bytes=base64_decode($encoded,true);
 if($bytes===false||strlen($bytes)<100||strlen($bytes)>2097152)pjlp_fail('Foto tidak valid');
 $info=@getimagesizefromstring($bytes);
 if(!$info||$info[0]<100||$info[1]<100||$info[0]>2400||$info[1]>2400||$info[0]*$info[1]>4000000)
  pjlp_fail('Resolusi foto tidak sesuai');
 $ext=[IMAGETYPE_JPEG=>'jpg',IMAGETYPE_PNG=>'png'][$info[2]??0]??null;
 if(!$ext)pjlp_fail('Foto harus JPG/PNG');
 $filename=bin2hex(random_bytes(16)).'.'.$ext;
 if(file_put_contents(pjlp_private_dir('photos').'/'.$filename,$bytes,LOCK_EX)===false)
  pjlp_fail('Foto gagal disimpan',503);
 return $filename;
}
function pjlp_mobile_dispatch(string $action,string $method,?array $trustedWebsiteActor=null):void {
 if($trustedWebsiteActor!==null && (!defined('CIKOKO_TRUSTED_WEB_SUPERADMIN') || CIKOKO_TRUSTED_WEB_SUPERADMIN!==true)) mobile_error('Jalur administrator website tidak diizinkan.',403);
 $actor=$trustedWebsiteActor??mobile_auth();$db=mobile_db();$uid=(string)$actor['user_id'];
 $role=(string)$actor['user_role'];$admin=pjlp_admin($actor);
 $staff=in_array($role,['ppsu','pjlp','lurah','asn','admin','admin_kelurahan'],true);
 if(!$staff)pjlp_fail('Fitur ini hanya untuk petugas PPSU dan pejabat berwenang',403);
 $self=in_array($role,['ppsu','pjlp'],true)?pjlp_employee($db,$uid):null;
 $route=in_array($action,['pjlp_list','pjlp_apply','pjlp_review','pjlp_preview','pjlp_pdf'],true)?pjlp_route_officials($db):[];
 if($action==='pjlp_me'&&$method==='GET'){
  if(!in_array($role,['ppsu','pjlp'],true))pjlp_fail('Hanya untuk akun PPSU',403);
  $balance=null;
  if($self){
   $s=$db->prepare("SELECT b.allowance_days,b.adjustment_days,COALESCE((SELECT SUM(r.requested_days) FROM pjlp_leave_requests r WHERE r.employee_id=b.employee_id AND r.leave_year=b.leave_year AND r.status='approved'),0) used_days,COALESCE((SELECT SUM(r.requested_days) FROM pjlp_leave_requests r WHERE r.employee_id=b.employee_id AND r.leave_year=b.leave_year AND r.status IN ('pending_admin','pending_supervisor','pending_lurah')),0) held_days FROM pjlp_leave_balances b WHERE b.employee_id=? AND b.leave_year=?");
   $s->execute([(int)$self['id'],(int)date('Y')]);$balance=$s->fetch(PDO::FETCH_ASSOC)?:null;
  }
  mobile_json(['ok'=>true,'employee'=>$self,'balance'=>$balance]);
 }
 if($action==='pjlp_calendar'&&$method==='GET'){
  // Only availability, never expose another employee's private leave details.
  $from=pjlp_date((string)($_GET['from']??''));
  $to=pjlp_date((string)($_GET['to']??''));
  if(!$from||!$to||$to<$from||$to->diff($from)->days>370)pjlp_fail('Rentang kalender tidak valid');
  $q=$db->prepare("SELECT start_date,end_date FROM pjlp_leave_requests WHERE start_date<=? AND end_date>=? AND status IN ('approved','pending_admin','pending_supervisor','pending_lurah')");
  $q->execute([$to->format('Y-m-d'),$from->format('Y-m-d')]);
  $blocked=[];
  foreach($q->fetchAll(PDO::FETCH_ASSOC) as $entry){
   $a=pjlp_date((string)$entry['start_date']);$z=pjlp_date((string)$entry['end_date']);
   if(!$a||!$z)continue;
   for($d=$a<$from?$from:$a;$d<=($z>$to?$to:$z);$d=$d->modify('+1 day'))$blocked[$d->format('Y-m-d')]=true;
  }
  mobile_json(['ok'=>true,'blocked_dates'=>array_keys($blocked)]);
 }
 if($action==='pjlp_list'&&$method==='GET'){
  if(in_array($role,['ppsu','pjlp'],true)){
   if(!$self)mobile_json(['ok'=>true,'items'=>[]]);
   $s=$db->prepare('SELECT r.* FROM pjlp_leave_requests r WHERE r.employee_id=? ORDER BY r.id DESC LIMIT 150');
   $s->execute([(int)$self['id']]);
  }elseif($admin||$role==='lurah'||$uid===(string)($route['ekbang']['user_id']??'')){
   $s=$db->query('SELECT r.*,e.full_name,e.id_phl,e.supervisor_user_id FROM pjlp_leave_requests r JOIN pjlp_employees e ON e.id=r.employee_id ORDER BY r.id DESC LIMIT 300');
  }else{
   mobile_json(['ok'=>true,'items'=>[],'reviewer'=>'']);
  }
  $items=$s->fetchAll(PDO::FETCH_ASSOC);
  foreach($items as &$item){
   $item['status']=pjlp_route_status($db,$item,$route);
   $cancel=$item['status']==='rejected'?pjlp_cancellation($db,(int)$item['id']):null;
   if($cancel){
    $item['status']='cancelled';
    $item['returned_days']=(int)$cancel['returned_days'];
    $item['cancellation_reason']=(string)$cancel['reason'];
    $item['cancelled_at']=(string)$cancel['cancelled_at'];
   }
   $item['can_cancel']=$admin&&$item['status']==='approved';
   $item['review_stage']=pjlp_review_stage($item['status'],$uid,$role,$route);
  }unset($item);
  $reviewer=$uid===(string)($route['ekbang']['user_id']??'')?'supervisor':($uid===(string)($route['lurah']['user_id']??'')?'lurah':'');
  mobile_json(['ok'=>true,'items'=>$items,'reviewer'=>$reviewer,'route_ready'=>!!($route['ekbang']&&$route['lurah'])]);
 }
 if($action==='pjlp_admin_accounts'&&$method==='GET'){
  if(!$admin)pjlp_fail('Akses admin diperlukan',403);
  $accounts=[];$supervisors=[];$lurah=[];
  foreach(db_read('portal_users') as $p){
   if(!($p['active']??false))continue;
   $row=['user_id'=>(string)($p['id']??''),'name'=>(string)($p['name']??''),'role'=>(string)($p['role']??'')];
   if($row['role']==='pjlp')$accounts[]=$row;
   if(in_array($row['role'],['asn','admin_kelurahan'],true))$supervisors[]=$row;
   if($row['role']==='lurah')$lurah[]=$row;
  }
  $employees=$db->query("SELECT e.*,b.allowance_days,b.adjustment_days,
    COALESCE((SELECT SUM(r.requested_days) FROM pjlp_leave_requests r WHERE r.employee_id=e.id AND r.leave_year=b.leave_year AND r.status='approved'),0) used_days,
    COALESCE((SELECT SUM(r.requested_days) FROM pjlp_leave_requests r WHERE r.employee_id=e.id AND r.leave_year=b.leave_year AND r.status IN ('pending_admin','pending_supervisor','pending_lurah')),0) held_days
    FROM pjlp_employees e LEFT JOIN pjlp_leave_balances b ON b.employee_id=e.id AND b.leave_year=YEAR(CURDATE()) ORDER BY e.full_name")->fetchAll(PDO::FETCH_ASSOC);
  mobile_json(['ok'=>true,'accounts'=>$accounts,'supervisors'=>$supervisors,'lurah'=>$lurah,'employees'=>$employees]);
 }
 if($action==='pjlp_officials'&&$method==='GET'){
  if(!$admin)pjlp_fail('Akses admin diperlukan',403);
  $rows=$db->query('SELECT user_id,full_name,title,nip,work_unit,is_public,public_token,photo_file IS NOT NULL AS has_photo,qr_file IS NOT NULL AS has_qr FROM pjlp_officials ORDER BY full_name')->fetchAll(PDO::FETCH_ASSOC);
  mobile_json(['ok'=>true,'items'=>$rows]);
 }
 if($action==='pjlp_employee_save'&&$method==='POST'){
  if(!$admin)pjlp_fail('Akses admin diperlukan',403);
  $b=mobile_body();$userId=mobile_text($b['user_id']??'',80);$phl=mobile_text($b['id_phl']??'',40);
  $hired=mobile_text($b['hired_on']??'',10);$super=mobile_text($b['supervisor_user_id']??'',80);
  if(!$userId||!$phl||!pjlp_date($hired)||$hired>date('Y-m-d')||!$super)pjlp_fail('Akun PJLP, ID PHL, tanggal mulai bekerja, dan atasan wajib diisi');
  $found=null;$superOk=false;
  foreach(db_read('portal_users') as $p){
   if((string)($p['id']??'')===$userId&&($p['active']??false)&&($p['role']??'')==='pjlp')$found=$p;
   if((string)($p['id']??'')===$super&&($p['active']??false)&&in_array($p['role']??'', ['asn','admin_kelurahan'],true))$superOk=true;
  }
  if(!$found||!$superOk)pjlp_fail('Akun PJLP atau atasan tidak ditemukan/aktif');
  $position=mobile_text($b['position_name']??'PJLP PPSU',120);
  $unit=mobile_text($b['work_unit']??'Kantor Kelurahan Cikoko',160);
  $name=mobile_text($found['name']??'',160);
  if(!$name||!$position||!$unit)pjlp_fail('Nama, jabatan, dan unit kerja wajib tersedia');
  $check=$db->prepare('SELECT user_id FROM pjlp_employees WHERE id_phl=? AND user_id<>?');$check->execute([$phl,$userId]);
  if($check->fetchColumn()!==false)pjlp_fail('ID PHL sudah dipakai pegawai lain');
  $s=$db->prepare('INSERT INTO pjlp_employees(user_id,id_phl,full_name,position_name,work_unit,hired_on,supervisor_user_id) VALUES(?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE id_phl=VALUES(id_phl),full_name=VALUES(full_name),position_name=VALUES(position_name),work_unit=VALUES(work_unit),hired_on=VALUES(hired_on),supervisor_user_id=VALUES(supervisor_user_id)');
  $s->execute([$userId,$phl,$name,$position,$unit,$hired,$super]);
  pjlp_audit($db,null,$uid,'employee_saved',['user_id'=>$userId,'id_phl'=>$phl]);
  mobile_json(['ok'=>true]);
 }
 if($action==='pjlp_balance_set'&&$method==='POST'){
  if(!$admin)pjlp_fail('Akses admin diperlukan',403);
  $b=mobile_body();$employee=(int)($b['employee_id']??0);$year=(int)($b['year']??date('Y'));
  $allow=(int)($b['allowance_days']??-1);
  if($employee<1||$year<2020||$year>2100||$allow<0||$allow>366)pjlp_fail('Jatah cuti tidak valid');
  try {
   $db->beginTransaction();
   $x=$db->prepare('SELECT id FROM pjlp_employees WHERE id=? FOR UPDATE');$x->execute([$employee]);
   if(!$x->fetchColumn())pjlp_fail('Pegawai tidak tersedia',404);
   // Keep existing adjustments, including verified sick-day debits.
   $adjust=$db->prepare('SELECT adjustment_days FROM pjlp_leave_balances WHERE employee_id=? AND leave_year=? FOR UPDATE');
   $adjust->execute([$employee,$year]);$adjustment=(int)$adjust->fetchColumn();
   $reserved=$db->prepare("SELECT COALESCE(SUM(requested_days),0) FROM pjlp_leave_requests WHERE employee_id=? AND leave_year=? AND status IN ('approved','pending_admin','pending_supervisor','pending_lurah')");
   $reserved->execute([$employee,$year]);$used=(int)$reserved->fetchColumn();
   if($allow+$adjustment<$used)pjlp_fail('Jatah tidak boleh lebih rendah dari cuti terpakai dan yang masih diproses');
   $s=$db->prepare('INSERT INTO pjlp_leave_balances(employee_id,leave_year,allowance_days,updated_by) VALUES(?,?,?,?) ON DUPLICATE KEY UPDATE allowance_days=VALUES(allowance_days),updated_by=VALUES(updated_by)');
   $s->execute([$employee,$year,$allow,$uid]);
   pjlp_audit($db,null,$uid,'balance_set',['employee_id'=>$employee,'year'=>$year,'days'=>$allow]);
   $db->commit();mobile_json(['ok'=>true]);
  }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
 }
 if($action==='pjlp_holiday_set'&&$method==='POST'){
  if(!$admin)pjlp_fail('Akses admin diperlukan',403);
  $b=mobile_body();$date=mobile_text($b['date']??'',10);$description=mobile_text($b['description']??'',160);
  if(!pjlp_date($date)||!$description)pjlp_fail('Tanggal dan keterangan hari libur wajib diisi');
  $s=$db->prepare('INSERT INTO pjlp_holidays(holiday_date,description) VALUES(?,?) ON DUPLICATE KEY UPDATE description=VALUES(description)');$s->execute([$date,$description]);
  pjlp_audit($db,null,$uid,'holiday_set',['date'=>$date]);mobile_json(['ok'=>true]);
 }
 if($action==='pjlp_official_save'&&$method==='POST'){
  if(!$admin)pjlp_fail('Akses admin diperlukan',403);
  $body=mobile_body();
  $person=mobile_text($body['user_id']??'',80);
  $name=mobile_text($body['full_name']??'',160);
  $title=mobile_text($body['title']??'',160);
  $nip=mobile_text($body['nip']??'',40);
  $unit=mobile_text($body['work_unit']??'Kelurahan Cikoko',160);
  $public=($body['is_public']??true)!==false;
  if(!$person||!$name||!$title||!$nip||!$unit)pjlp_fail('Akun, nama, jabatan, NIP, dan unit kerja wajib diisi');
  $allowed=false;
  foreach(db_read('portal_users') as $p){
   if((string)($p['id']??'')===$person&&($p['active']??false)&&in_array($p['role']??'', ['lurah','asn','admin_kelurahan'],true))$allowed=true;
  }
  if(!$allowed)pjlp_fail('Akun pejabat tidak aktif atau tidak berwenang');
  $oldPerson=mobile_text($body['previous_user_id']??'',80);
  if($oldPerson!==''&&$oldPerson!==$person){
   $old=pjlp_valid_official($db,$oldPerson);
   if(!$old)pjlp_fail('Profil pejabat asal tidak ditemukan',404);
   if(pjlp_valid_official($db,$person))pjlp_fail('Akun tujuan sudah mempunyai profil pejabat. Pilih akun lain.',409);
   // Transfer the profile row, retaining public_token, QR and signatures.
   $db->prepare('UPDATE pjlp_officials SET user_id=? WHERE user_id=?')->execute([$person,$oldPerson]);
   pjlp_audit($db,null,$uid,'official_account_relinked',['from'=>$oldPerson,'to'=>$person]);
  }
  $previous=pjlp_valid_official($db,$person);
  $token=(string)($previous['public_token']??'');
  if(!preg_match('/^[a-f0-9]{48}$/D',$token))$token=bin2hex(random_bytes(24));
  $qr=(string)($previous['qr_file']??'');
  if($qr===''||!is_file(pjlp_private_dir('qr').'/'.$qr))$qr=pjlp_generate_public_qr($token);
  $photo=(string)($previous['photo_file']??'');
  $encoded=(string)($body['photo_base64']??'');
  if($encoded!=='')$photo=pjlp_store_photo($encoded);
  $st=$db->prepare('INSERT INTO pjlp_officials(user_id,full_name,title,nip,qr_file,public_token,photo_file,work_unit,is_public) VALUES(?,?,?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE full_name=VALUES(full_name),title=VALUES(title),nip=VALUES(nip),qr_file=VALUES(qr_file),public_token=VALUES(public_token),photo_file=VALUES(photo_file),work_unit=VALUES(work_unit),is_public=VALUES(is_public)');
  $st->execute([$person,$name,$title,$nip,$qr,$token,$photo,$unit,$public?1:0]);
  pjlp_audit($db,null,$uid,'official_profile_saved',['user_id'=>$person,'photo_updated'=>$encoded!=='','public'=>$public]);
  mobile_json(['ok'=>true,'profile_url'=>'https://datawebs.my.id/mobile-api/pjlp_profile.php?id='.$token]);
 }
 if($action==='pjlp_official_delete'&&$method==='POST'){
  if(!$admin)pjlp_fail('Akses admin diperlukan',403);
  $b=mobile_body();$person=mobile_text($b['user_id']??'',80);
  if($person===''||($b['confirm']??'')!=='HAPUS')pjlp_fail('Konfirmasi hapus tidak valid',422);
  $previous=pjlp_valid_official($db,$person);
  if(!$previous)pjlp_fail('Profil pejabat tidak ditemukan',404);
  // Preserve officials referenced by employee leave assignments or historical letters.
  $used=$db->prepare('SELECT COUNT(*) FROM pjlp_employees WHERE supervisor_user_id=?');
  $used->execute([$person]);
  if((int)$used->fetchColumn()>0)pjlp_fail('Profil pejabat masih digunakan sebagai atasan PJLP. Ubah penugasan terlebih dahulu.',409);
  // Historical PDF QR references must remain verifiable: approved letters cannot lose their official.
  $approved=$db->query("SELECT COUNT(*) FROM pjlp_leave_requests WHERE status='approved' OR pdf_sha256 IS NOT NULL OR official_number IS NOT NULL")->fetchColumn();
  if((int)$approved>0)
   pjlp_fail('Penghapusan profil pejabat diblokir karena ada surat cuti disetujui yang perlu mempertahankan identitas QR. Gunakan Edit.',409);
  $db->prepare('DELETE FROM pjlp_officials WHERE user_id=?')->execute([$person]);
  pjlp_audit($db,null,$uid,'official_profile_deleted',['user_id'=>$person]);
  mobile_json(['ok'=>true]);
 }
 if($action==='pjlp_apply'&&$method==='POST'){
  if(!in_array($role,['ppsu','pjlp'],true)||!$self)pjlp_fail('Admin harus mendaftarkan akun PPSU Anda terlebih dahulu',403);
  pjlp_require_route($route);
  $b=mobile_body();$a=pjlp_date((string)($b['start_date']??''));$z=pjlp_date((string)($b['end_date']??''));
  if(!$a||!$z||$z<$a||$a->format('Y')!==$z->format('Y')||$z->diff($a)->days>90)pjlp_fail('Rentang tanggal cuti tidak valid (maksimal 90 hari, satu tahun kalender)');
  $reason=mobile_text($b['reason']??'',1000);$addr=mobile_text($b['leave_address']??'',500);$phone=mobile_text($b['phone']??'',40);
  if(!$reason||!$addr||!preg_match('/^[0-9+() -]{7,40}$/D',$phone))pjlp_fail('Alasan, alamat, dan telepon harus lengkap');
  $days=pjlp_days($db,$a,$z);
  if($days<1)pjlp_fail('Rentang tanggal tidak memiliki hari kerja');
  $year=(int)$a->format('Y');
  require_once __DIR__.'/pjlp_sick_2624.php';
  ck_sick_schema($db); // DDL must run before entering the transaction.
  // Named lock serializes all leave submissions across different employees.
  // Do not use a per-employee lock: that would permit simultaneous double booking.
  $calendarLock=false;
  try{
   $lockSt=$db->query("SELECT GET_LOCK('cikoko_pjlp_calendar_exclusive',15)");
   if((int)$lockSt->fetchColumn()!==1)pjlp_fail('Kalender cuti sedang diproses, silakan coba lagi',503);
   $calendarLock=true;
   $db->beginTransaction();
   $balance=$db->prepare('SELECT allowance_days,adjustment_days FROM pjlp_leave_balances WHERE employee_id=? AND leave_year=? FOR UPDATE');$balance->execute([(int)$self['id'],$year]);
   $brow=$balance->fetch(PDO::FETCH_ASSOC);
   if(!$brow)pjlp_fail('Admin belum mengatur jatah cuti Anda');
   $used=$db->prepare("SELECT COALESCE(SUM(requested_days),0) FROM pjlp_leave_requests WHERE employee_id=? AND leave_year=? AND status IN ('approved','pending_admin','pending_supervisor','pending_lurah')");
   $used->execute([(int)$self['id'],$year]);
   if($days+(int)$used->fetchColumn()>(int)$brow['allowance_days']+(int)$brow['adjustment_days'])pjlp_fail('Sisa cuti tidak mencukupi');
   // Sick days and annual leave cannot debit the same date range twice.
   $sickOverlap=$db->prepare("SELECT s.id FROM pjlp_sick_letters_2624 s JOIN pjlp_sick_deductions_2625 d ON d.sick_id=s.id WHERE s.user_id=? AND s.start_date<=? AND s.end_date>=? LIMIT 1");
   $sickOverlap->execute([$uid,$z->format('Y-m-d'),$a->format('Y-m-d')]);
   if($sickOverlap->fetchColumn())pjlp_fail('Tanggal sudah tercatat sebagai surat sakit terverifikasi.',409);
   // Exclusive calendar: pending and approved requests reserve their full date range,
   // including weekends and holidays inside that range. Rejected/deferred/revision
   // requests release their dates for another employee.
   $overlap=$db->prepare("SELECT r.id,e.full_name FROM pjlp_leave_requests r JOIN pjlp_employees e ON e.id=r.employee_id WHERE r.start_date<=? AND r.end_date>=? AND r.status IN ('approved','pending_admin','pending_supervisor','pending_lurah') ORDER BY r.start_date,r.id LIMIT 1");
   $overlap->execute([$z->format('Y-m-d'),$a->format('Y-m-d')]);
   if($overlap->fetch(PDO::FETCH_ASSOC))pjlp_fail('Tanggal cuti sudah dipesan pegawai lain atau masih menunggu persetujuan. Pilih tanggal lain.',409);
   $save=$db->prepare("INSERT INTO pjlp_leave_requests(employee_id,leave_year,start_date,end_date,requested_days,reason,leave_address,phone,status) VALUES(?,?,?,?,?,?,?,?, 'pending_supervisor')");
   $save->execute([(int)$self['id'],$year,$a->format('Y-m-d'),$z->format('Y-m-d'),$days,$reason,$addr,$phone]);
   $id=(int)$db->lastInsertId();
   pjlp_audit($db,$id,$uid,'submitted',['days'=>$days,'route'=>'ekbang_then_lurah','ekbang_user_id'=>$route['ekbang']['user_id']]);
   pjlp_route_notify($db,(string)$route['ekbang']['user_id'],'Persetujuan cuti PJLP - Kasi Ekbang','Pengajuan nomor '.$id.' menunggu pertimbangan Kasi Ekbang.');
   $db->commit();
   $db->query("SELECT RELEASE_LOCK('cikoko_pjlp_calendar_exclusive')");$calendarLock=false;
   mobile_json(['ok'=>true,'id'=>$id,'requested_days'=>$days]);
  }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
  finally{if($calendarLock)$db->query("SELECT RELEASE_LOCK('cikoko_pjlp_calendar_exclusive')");}
 }
 if($action==='pjlp_number_set'&&$method==='POST')pjlp_fail('Nomor surat dibuat otomatis hanya setelah disetujui Lurah',403);
 if($action==='pjlp_cancel'&&$method==='POST'){
  if(!$admin)pjlp_fail('Hanya Admin berwenang yang dapat membatalkan cuti.',403);
  $b=mobile_body();
  if(($b['confirm']??'')!=='TIDAK_CUTI')pjlp_fail('Konfirmasi pegawai tidak menggunakan cuti diperlukan.');
  $result=pjlp_cancel_unused($db,$actor,(int)($b['request_id']??0),mobile_text($b['reason']??'',1000),(int)($b['expected_days']??0));
  mobile_json($result);
 }
 if($action==='pjlp_review'&&$method==='POST'){
  $b=mobile_body();$id=(int)($b['request_id']??0);$decision=(string)($b['decision']??'');
  $reason=mobile_text($b['reason']??'',1000);
  if($id<1||!in_array($decision,['approve','revision','defer','reject'],true))pjlp_fail('Keputusan tidak valid');
  if($decision!=='approve'&&$reason==='')pjlp_fail('Alasan perubahan/penangguhan/penolakan wajib diisi');
  $pdfPath='';$numberLock=false;
  try {
   if($decision==='approve'){
    $lockSt=$db->query("SELECT GET_LOCK('cikoko_pjlp_letter_number',15)");
    if((int)$lockSt->fetchColumn()!==1)pjlp_fail('Penomoran surat sedang diproses, coba kembali',503);
    $numberLock=true;
   }
   $db->beginTransaction();$r=pjlp_request($db,$id,true);
   if(!$r)pjlp_fail('Pengajuan tidak ditemukan',404);
   pjlp_require_route($route);
   $status=pjlp_route_status($db,$r,$route);
   $stage=pjlp_review_stage($status,$uid,$role,$route);
   if($stage==='')pjlp_fail('Pengajuan belum berada pada tahap persetujuan Anda atau akun tidak berwenang.',403);
   $next=$decision==='approve'?($stage==='supervisor'?'pending_lurah':'approved'):(['revision'=>'revision','defer'=>'deferred','reject'=>'rejected'][$decision]);
   if($next==='approved'){
    // Nomor baru hanya boleh dihasilkan setelah keputusan Lurah; nomor lama tetap tersimpan.
    $max=34;
    $existing=$db->query("SELECT official_number FROM pjlp_leave_requests WHERE official_number IS NOT NULL");
    foreach($existing->fetchAll(PDO::FETCH_COLUMN) as $oldNumber){
     if(preg_match('~^([0-9]+)/KG[ .]11\\.01$~D',(string)$oldNumber,$m))$max=max($max,(int)$m[1]);
    }
    $number=($max+1).'/KG 11.01';
    $numSt=$db->prepare('UPDATE pjlp_leave_requests SET official_number=? WHERE id=?');
    $numSt->execute([$number,$id]);
    pjlp_audit($db,$id,$uid,'letter_number_set',['number'=>$number,'by'=>'lurah']);
    $r['official_number']=$number;
    $sup=$route['ekbang'];$lurah=$route['lurah'];
    // Both actual decision makers must have their registered QR images.
    foreach([$sup,$lurah] as $off){
     if(empty($off['qr_file'])||!is_file(pjlp_private_dir('qr').'/'.$off['qr_file']))
      pjlp_fail('QR resmi atasan/Lurah belum tersedia');
    }
   }
   $st=$db->prepare('INSERT INTO pjlp_leave_approvals(request_id,stage,actor_user_id,decision,reason) VALUES(?,?,?,?,?)');
   $st->execute([$id,$stage,$uid,$decision,$reason]);
   $s=$db->prepare("UPDATE pjlp_leave_requests SET status=?,verified_at=CASE WHEN ?='approved' THEN NOW() ELSE verified_at END WHERE id=?");
   $s->execute([$next,$next,$id]);
   pjlp_audit($db,$id,$uid,'decision',['stage'=>$stage,'decision'=>$decision,'status'=>$next]);
   if($next==='approved'){
    require_once __DIR__.'/pjlp_leave_pdf.php';
    $r=pjlp_request($db,$id);
    $r['supervisor_user_id']=(string)$route['ekbang']['user_id'];$r['lurah_user_id']=(string)$route['lurah']['user_id'];
    $pdf=pjlp_pdf_build($db,$r);
    $pdfPath=pjlp_private_dir('letters').'/'.$id.'.pdf';
    if(is_file($pdfPath))pjlp_fail('Surat sudah pernah diterbitkan',409);
    if(file_put_contents($pdfPath,$pdf,LOCK_EX)===false)pjlp_fail('Surat PDF gagal disimpan',503);
    $sha=hash('sha256',$pdf);
    $shaSt=$db->prepare('UPDATE pjlp_leave_requests SET pdf_sha256=? WHERE id=?');$shaSt->execute([$sha,$id]);
   }
   if($next==='pending_lurah')pjlp_route_notify($db,(string)$route['lurah']['user_id'],'Persetujuan cuti PJLP - Lurah','Pengajuan nomor '.$id.' telah disetujui Kasi Ekbang dan menunggu keputusan Lurah.');
   $label=['pending_lurah'=>'Disetujui Kasi Ekbang, menunggu Lurah','approved'=>'Disetujui Lurah, PDF dapat dicetak','revision'=>'Perlu revisi','deferred'=>'Ditangguhkan','rejected'=>'Ditolak'][$next];
   pjlp_route_notify($db,(string)$r['user_id'],'Status cuti PJLP','Pengajuan nomor '.$id.': '.$label.'.');
   $db->commit();
   $result=['ok'=>true,'status'=>$next];
  }catch(Throwable $e){
   if($db->inTransaction())$db->rollBack();
   if($pdfPath!==''&&is_file($pdfPath))@unlink($pdfPath);
   throw $e;
  }finally{if($numberLock)$db->query("SELECT RELEASE_LOCK('cikoko_pjlp_letter_number')");}
  mobile_json($result);
 }
 if($action==='pjlp_preview'&&$method==='GET'){
  $id=(int)($_GET['id']??0);$r=pjlp_request($db,$id);
  if(!$r)pjlp_fail('Pengajuan tidak ditemukan',404);
  if(!$admin&&$uid!==(string)($route['lurah']['user_id']??'')&&$uid!==(string)($route['ekbang']['user_id']??''))pjlp_fail('Pratinjau hanya untuk pejabat berwenang dan Admin',403);
  $r['supervisor_user_id']=(string)($route['ekbang']['user_id']??'');$r['lurah_user_id']=(string)($route['lurah']['user_id']??'');
  $r['status']=pjlp_route_status($db,$r,$route);
  require_once __DIR__.'/pjlp_leave_pdf.php';
  $pdf=pjlp_pdf_build($db,$r,true);
  header('Content-Type: application/pdf');header('Content-Disposition: inline; filename="Pratinjau-Cuti-PJLP-'.$id.'.pdf"');
  header('Cache-Control: private, no-store');echo $pdf;exit;
 }
 if($action==='pjlp_pdf'&&$method==='GET'){
  $id=(int)($_GET['id']??0);$r=pjlp_request($db,$id);
  if(!$r)pjlp_fail('Surat tidak ditemukan',404);
  if(!pjlp_allow_view($r,$actor)&&$uid!==(string)($route['ekbang']['user_id']??''))pjlp_fail('Tidak berwenang melihat surat ini',403);
  if($r['status']==='rejected'&&pjlp_cancellation($db,$id))pjlp_fail('Surat cuti sudah dibatalkan dan tidak berlaku.',409);
  if($r['status']!=='approved'||empty($r['pdf_sha256']))pjlp_fail('PDF final hanya tersedia sesudah pengesahan',409);
  $path=__DIR__.'/private/pjlp/letters/'.$id.'.pdf';
  if(!is_file($path)||!hash_equals((string)$r['pdf_sha256'],hash_file('sha256',$path)))pjlp_fail('Arsip PDF tidak tersedia atau integritas berubah',503);
  header('Content-Type: application/pdf');header('Content-Disposition: inline; filename="Cuti-PPSU-'.$id.'.pdf"');
  header('Cache-Control: private, no-store');header('Content-Length: '.filesize($path));
  readfile($path);exit;
 }
 pjlp_fail('Aksi tidak tersedia',404);
}
