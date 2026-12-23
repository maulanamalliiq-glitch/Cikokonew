<?php
declare(strict_types=1);
// API responses must always be JSON, including dependency/runtime failures.
ini_set('display_errors','0');
error_reporting(E_ALL);
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
set_exception_handler(static function(Throwable $exception):void {
    error_log('[Cikoko mobile-api v205] '.$exception->getMessage().' at '.$exception->getFile().':'.$exception->getLine());
    if(!headers_sent()){http_response_code(503);header('Content-Type: application/json; charset=utf-8');}
    echo json_encode(['ok'=>false,'error'=>'Layanan sedang mengalami kendala. Silakan coba kembali atau hubungi petugas kelurahan.'],JSON_UNESCAPED_UNICODE);
});
$action=(string)($_GET['action']??'');
$method=(string)($_SERVER['REQUEST_METHOD']??'GET');
// Public, safe deployment marker. This proves which PHP code is installed;
// it does not claim database writes, push notifications, or chat are working.
if($action==='deployment_status'&&$method==='GET'){
    echo json_encode(['ok'=>true,'service'=>'Cikoko Mobile API',
      'api_release'=>'2580','source'=>'Cikokonew/main','foundation_release'=>'2629',
      'features'=>['public_reviews','public_services','verified_kos','chat_selfcheck','pppk_staff_separate'],
      'database_verified'=>false],JSON_UNESCAPED_UNICODE);
    exit;
}
if($action==='health'){
    $files=[
        'website_lib'=>is_file(dirname(__DIR__).'/lib.php'),
        'roles_lib'=>is_file(dirname(__DIR__).'/roles-lib.php'),
        'api_bootstrap'=>is_file(__DIR__.'/bootstrap.php'),
        'api_permissions'=>is_file(__DIR__.'/permissions.php'),
        'api_governance'=>is_file(__DIR__.'/governance_review.php'),
        'api_rt_rw'=>is_file(__DIR__.'/rt_rw_service.php'),
        'api_lpj'=>is_file(__DIR__.'/civic_lpj.php'),
        'api_waris_staging'=>is_file(__DIR__.'/waris_staging.php'),
        'api_pdf'=>is_file(__DIR__.'/pdf_native.php'),
        'api_integrated_services'=>is_file(__DIR__.'/integrated_services.php'),
        'api_release_core'=>is_file(__DIR__.'/release_core.php'),
        'api_account_support'=>is_file(__DIR__.'/account_support.php'),
        'api_chat_storage'=>is_file(__DIR__.'/chat_storage_2544.php'),
        'api_offline_chat_bot'=>is_file(__DIR__.'/chat_offline_bot_2545.php'),
        'api_report_integrity'=>is_file(__DIR__.'/report_integrity_2546.php'),
        'db_config'=>is_file(dirname(__DIR__).'/ahli-waris/config.php'),
    ];
    $ready=!in_array(false,$files,true);
    http_response_code($ready?200:503);
    echo json_encode(['ok'=>$ready,'service'=>'Cikoko API','version'=>'2546.rc1','ready'=>$ready,
        'checks'=>$files,'message'=>$ready?'Berkas API terpasang. Koneksi database belum diuji.':'Ada dependensi API yang belum terpasang.'],JSON_UNESCAPED_UNICODE);
    exit;
}
if($action==='app_update_policy'){
    if($method!=='GET') { http_response_code(405);echo json_encode(['ok'=>false,'error'=>'Metode tidak diizinkan']);exit; }
    require_once __DIR__.'/app_update_policy_2606.php';
    echo json_encode(cikoko_version_policy_2606(),JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
    exit;
}
require __DIR__.'/bootstrap.php';
require __DIR__.'/permissions.php';
// Public website header image is sourced from the SAME five-photo slideshow
// that the live website's index.php renders. The appearance.hero slot is a
// backward-compatible fallback when no published slideshow exists.
if($action==='appearance_public'&&$method==='GET'){
 $hero=ap('hero');
 $path=ltrim(trim((string)($hero['file']??'')),'/');
 $valid=(bool)preg_match('~^assets/images/[a-zA-Z0-9._-]+\\.(?:jpe?g|png|webp)$~iD',$path);
 if(!$valid||str_contains($path,'..')||!is_file(dirname(__DIR__).'/'.$path))$path='';
 $url=$path!==''?'https://datawebs.my.id/'.$path:'';
 $slides=[];
 foreach(db_read('cikoko_home_slides') as $row){
  $name=is_array($row)?(string)($row['name']??''):'';
  if(!preg_match('/^[a-f0-9]{40}\\.(jpg|png|webp)$/D',$name))continue;
  if(!is_file(__DIR__.'/private/home-slides/'.$name))continue;
  $slides[]='https://datawebs.my.id/mobile-api/index.php?action=home_slide_photo&name='.rawurlencode($name);
  if(count($slides)>=5)break;
 }
 if($slides)$url=$slides[0];
 mobile_json(['ok'=>true,'hero'=>[
  'image_url'=>$url,
  'fit'=>$slides?'cover':(($hero['fit']??'cover')==='contain'?'contain':'cover'),
  'x'=>$slides?50:max(0,min(100,(int)($hero['x']??50))),
  'y'=>$slides?50:max(0,min(100,(int)($hero['y']??50))),
 ],'slides'=>$slides]);
}
// Native administration uses the same content and appearance JSON stores as website.
if(in_array($action,[
 'cms_content_list','cms_content_save','cms_content_delete',
 'cms_media_upload','cms_appearance_list','cms_appearance_save',
 'cms_page_list','cms_page_save',
],true)){
 require_once __DIR__.'/app_cms.php';
 cikoko_mobile_cms_route($action,$method);
}
if(in_array($action,['home_slides','home_slide_photo','home_slide_upload','home_slides_save'],true)){
 require_once __DIR__.'/home_slides.php';
 cikoko_home_slides_dispatch($action,$method);
}

if(in_array($action,['integrated_services','integrated_services_public','integrated_services_logo','integrated_services_save','integrated_services_logo_upload'],true)){
 require_once __DIR__.'/integrated_services.php';
 cikoko_integrated_dispatch($action,$method);
}


if(in_array($action,['account_help','account_request','account_requests','account_request_resolve'],true)){
 require_once __DIR__.'/account_support.php';cikoko_account_dispatch($action,$method);
}
if(in_array($action,['password_otp_request','password_otp_reset'],true)){
 require_once __DIR__.'/password_otp.php';
 cikoko_password_otp_dispatch($action,$method);
}
if($action==='login'&&$method==='POST'){
 $limitDb=mobile_db();cikoko_rate_limit($limitDb,'login_ip',(string)($_SERVER['REMOTE_ADDR']??''),200,900);
 $body=mobile_body();$username=mobile_text($body['username']??'',100);$pass=(string)($body['password']??'');$found=null;
 cikoko_rate_limit($limitDb,'login_account',strtolower($username),10,900);
 $a=db_read('admin');if((!array_key_exists('active',$a)||!empty($a['active']))&&$username!==''&&hash_equals((string)($a['username']??''),$username) && password_verify($pass,(string)($a['password_hash']??''))){$found=['id'=>'admin','name'=>'Administrator','username'=>$username,'role'=>'admin'];}
 if(!$found)foreach(db_read('portal_users') as $u){if(hash_equals((string)($u['username']??''),$username)&&($u['active']??false)&&password_verify($pass,(string)($u['password_hash']??''))){$found=['id'=>$u['id'],'name'=>$u['name'],'username'=>$u['username'],'role'=>$u['role'],'department'=>$u['department']??''];break;}}
 if(!$found)mobile_error('Username, password, atau status akun tidak sesuai',401);
 $token=rtrim(strtr(base64_encode(random_bytes(48)),'+/','-_'),'=');$st=mobile_db()->prepare('INSERT INTO mobile_tokens(token_hash,user_id,username,user_role,expires_at) VALUES(?,?,?,?,DATE_ADD(NOW(),INTERVAL 30 DAY))');$st->execute([hash('sha256',$token),$found['id'],$found['username'],$found['role']]);mobile_json(['ok'=>true,'token'=>$token,'user'=>$found]);
}
if($action==='register'&&$method==='POST'){
 cikoko_rate_limit(mobile_db(),'register',(string)($_SERVER['REMOTE_ADDR']??''),10,3600);
 $b=mobile_body();$name=mobile_text($b['name']??'',120);$username=mobile_text($b['username']??'',80);$pass=(string)($b['password']??'');$confirm=(string)($b['confirm']??'');$address=mobile_text($b['address']??'',600);$phone=mobile_text($b['phone']??'',40);$email=mobile_text($b['email']??'',160);
 $rawRt=trim(mobile_text($b['rt']??'',12));
 $rawRw=trim(mobile_text($b['rw']??'',12));
 if(($rawRt==='')!==($rawRw===''))mobile_error('RT dan RW harus diisi bersamaan.',422);
 if($rawRt!==''&&(!preg_match('/^\d{1,2}$/',$rawRt)||
    !preg_match('/^\d{1,2}$/',$rawRw)||
    (int)$rawRt<1||(int)$rawRt>99||(int)$rawRw<1||(int)$rawRw>99)){
  mobile_error('RT dan RW harus angka 01 sampai 99.',422);
 }
 $rt=$rawRt===''?'':str_pad((string)(int)$rawRt,2,'0',STR_PAD_LEFT);
 $rw=$rawRw===''?'':str_pad((string)(int)$rawRw,2,'0',STR_PAD_LEFT);
 if(!cikoko_password_valid($pass))mobile_error('Kata sandi minimal 10 karakter dan memuat huruf serta angka, maksimal 128 karakter.',422);
 if($pass===''||$pass!==$confirm)mobile_error('Konfirmasi password tidak sama atau kosong',422);
 if(mobile_strlen($name)<3 || !preg_match('/^[a-zA-Z0-9_.-]{4,40}$/',$username)||!preg_match('/^[0-9+ -]{8,20}$/',$phone)||$address===''||!filter_var($email,FILTER_VALIDATE_EMAIL))mobile_error('Periksa nama, username, alamat, nomor telepon dan email',422);
 $users=db_read('portal_users');$a=db_read('admin');$taken=strcasecmp((string)($a['username']??''),$username)===0;foreach($users as $v)if(strcasecmp((string)($v['username']??''),$username)===0)$taken=true;
 if($taken)mobile_error('Username sudah digunakan',409);
 $users[]=['id'=>bin2hex(random_bytes(12)),'name'=>$name,'username'=>$username,'password_hash'=>password_hash($pass,PASSWORD_DEFAULT),'role'=>'warga','department'=>'Warga','address'=>$address,'phone'=>$phone,'email'=>$email,'rt'=>$rt,'rw'=>$rw,'active'=>true,'created_at'=>date('c')];
 if(!db_write('portal_users',$users))mobile_error('Data akun gagal disimpan',503);
 mobile_json(['ok'=>true,'message'=>'Akun sudah aktif']);
}
if($action==='boarding_photo'&&$method==='GET'){
 require_once __DIR__.'/boarding_houses.php';
 cikoko_boarding_photo(mobile_db());
}
if($action==='boarding_public'&&$method==='GET'){
 require_once __DIR__.'/boarding_houses.php';
 cikoko_boarding_public(mobile_db());
}
if($action==='public_letter_status' && $method==='GET'){
 require_once __DIR__.'/public_letter_status_v2536.php';
 cikoko_public_letter_status_v2536();
}
if($action==='content'&&$method==='GET'){
 $allowed=['berita','pengumuman','layanan','galeri'];$rows=[];foreach($allowed as $type)foreach(array_slice(entries($type),0,50) as $v){$rows[]=['id'=>$v['id']??'','type'=>$type,'title'=>$v['title']??'','body'=>mobile_text(strip_tags((string)($v['body']??'')),4000),'image'=>$v['image']??'','event_date'=>$v['event_date']??'','event_time'=>$v['event_time']??'','created_at'=>$v['created_at']??''];}mobile_json(['ok'=>true,'items'=>$rows]);
}
if(in_array($action,['dynamic_modules','dynamic_modules_save'],true)){
 require_once __DIR__.'/dynamic_modules_2552.php';
 cikoko_dynamic_dispatch($action,$method);
}
if(in_array($action,['review_public','review_submit','review_admin'],true)){
  require_once __DIR__.'/reviews.php';
  cikoko_reviews_dispatch($action,$method);
}
if(str_starts_with($action,'pppk_staff_')){
  require_once __DIR__.'/pppk_staff.php';
  pppk_staff_dispatch($action,$method);
}
if(str_starts_with($action,'pppk_')){
 require_once __DIR__.'/pppk_performance.php';
 pppk_dispatch($action,$method);
}
if(str_starts_with($action,'pjlp_sick_')){
 require_once __DIR__.'/pjlp_sick_2624.php';
 ck_sick_dispatch($action,$method);
}
if(str_starts_with($action,'pjlp_') && in_array($action,['pjlp_self_dashboard','pjlp_monitor_dashboard','pjlp_attendance_submit','pjlp_job_assign','pjlp_job_progress','pjlp_month_approve','pjlp_location_save','pjlp_schedule_save','pjlp_daily_report_open','pjlp_daily_report_submit','pjlp_daily_report_photo','pjlp_month_pdf','pjlp_team_pdf','pjlp_attendance_photo','pjlp_evidence_photo'],true)){
 require_once __DIR__.'/pjlp_attendance_2557.php';
 cikoko_pjlp_2557_dispatch($action,$method);
}
if(str_starts_with($action,'pjlp_')){
 require_once __DIR__.'/pjlp_leave.php';
 pjlp_mobile_dispatch($action,$method);
}
$u=mobile_auth();$db=mobile_db();$uid=$u['user_id'];$admin=in_array($u['user_role'],['admin','admin_kelurahan'],true);
if(in_array($action,['identity_status','identity_upload','identity_queue','identity_review','identity_photo'],true)){
 ck_identity_dispatch($action,$method,$db,$u);
}
if($action==='foundation_status'){
 if($method!=='GET')mobile_error('Metode tidak diizinkan.',405);
 if($u['user_role']!=='admin')mobile_error('Khusus Admin Utama.',403);
 require_once __DIR__.'/foundation_2629.php';
 mobile_json(cikoko_foundation_inventory($db));
}
if(in_array($action,['admin_push_diagnostics','admin_push_accounts','admin_push_send'],true)){
 require_once __DIR__.'/admin_push_center.php';
 cikoko_admin_push_route($action,$method,$db,$u);
}
require_once __DIR__.'/chat_storage_2544.php';
require_once __DIR__.'/chat_offline_bot_2545.php';
if($action==='chat_presence'&&$method==='POST'){
 $body=mobile_body();$online=($body['online']??true)!==false;
 $ok=cikoko_chat_presence($db,$u,$online);
 if(!$ok)mobile_error('Status petugas hanya untuk Admin Utama, Admin Kelurahan atau ASN berwenang.',403);
 mobile_json(['ok'=>true,'online'=>$online]);
}
if($action==='chat_diagnostics'&&$method==='GET'){
 $target=mobile_text($_GET['user_id']??'',80);
 mobile_json(cikoko_chat_diagnostic($db,$u,$target));
}
if(in_array($action,['support_admin_thread','officer_reports','officer_waris','officer_report_detail','officer_report_decide','officer_report_photo','territory_monitoring'],true)){
 require_once __DIR__.'/governance_review.php';
 cikoko_governance_dispatch($action,$method,$db,$u);
}

if(in_array($action,['waris_format','waris_stage'],true)){
 require_once __DIR__.'/waris_staging.php';
 cikoko_waris_stage_route($action,$method,$u,(string)$uid);
}

if(in_array($action,['boarding_list','boarding_save','boarding_verify'],true)){
 require_once __DIR__.'/boarding_houses.php';
 cikoko_boarding_dispatch($action,$method,$db,$u,(string)$uid);
}

if(in_array($action,[
 'rt_rw_list','rt_rw_detail','rt_rw_submit','rt_rw_decide','rt_rw_reaffirm',
 'rt_rw_officers','rt_rw_officer_assign',
 'rt_rw_signer_status','rt_rw_signer_upload','rt_rw_pdf',
],true)){
 require_once __DIR__.'/rt_rw_service.php';
 cikoko_rt_dispatch($action,$method,$db,$u,(string)$uid);
}

if(in_array($action,[
 'civic_catalog','civic_list','civic_recap','civic_submit','civic_edit','civic_detail',
 'civic_pin_set','civic_review','civic_pdf',
],true)){
 require_once __DIR__.'/rt_rw_service.php';
 require_once __DIR__.'/civic_lpj.php';
 cikoko_civic_dispatch($action,$method,$db,$u,(string)$uid);
}

if(in_array($action,['waris_witness_capabilities','waris_add_witnesses'],true)){
 require_once __DIR__.'/waris_witnesses.php';
 cikoko_waris_witness_dispatch($action,$method,$db,$u,(string)$uid);
}
require_once __DIR__.'/waris_review.php';
if(in_array($action,['document_detail','waris_attachment','waris_request_correction','waris_resubmit'],true))waris_review_dispatch($action,$method,$db,$u,(string)$uid);
if($action==='me'){
  $profile=['id'=>$uid,'name'=>'Administrator','username'=>$u['username'],'role'=>$u['user_role']];
  if($u['user_role']!=='admin'){
    foreach(db_read('portal_users') as $entry){
      if((string)($entry['id']??'')===(string)$uid){
        $profile=['id'=>$uid,'name'=>(string)($entry['name']??''),'username'=>(string)($entry['username']??''),'role'=>$u['user_role'],
          'phone'=>(string)($entry['phone']??''),'email'=>(string)($entry['email']??''),'address'=>(string)($entry['address']??''),'nik'=>(string)($entry['nik']??''),
           'rt'=>(string)($entry['rt']??''),'rw'=>(string)($entry['rw']??'')];
        break;
      }
    }
  }
  mobile_json(['ok'=>true,'user'=>$profile]);
}
// Manajemen akun: hak eksklusif Admin Utama. Penghapusan akun tidak
// menghapus laporan/arsip historis yang diperlukan untuk audit.
if(in_array($action,['accounts_role_update','accounts_list','accounts_create','accounts_delete','accounts_email_update','accounts_password_reset','accounts_status_update','accounts_jumantik_area_update'],true)){
 if((string)$u['user_role']!=='admin')mobile_error('Hanya Admin Utama yang dapat mengelola akun petugas.',403);
 if($action==='accounts_list'&&$method==='GET'){
  require_once __DIR__.'/jumantik-weekly-core.php';
  $assignments=[];
  $users=db_read('portal_users');
  if(array_intersect(array_column($users,'role'),['jumantik_rt','jumantik_rw'])){
   ckjw_schema($db);
   foreach($db->query('SELECT uid,rw,rt FROM ckjw_assignments') as $place)$assignments[$place['uid']]=$place;
  }
  $items=[];
  foreach($users as $entry){
   $place=$assignments[(string)($entry['id']??'')]??null;
   if(($entry['role']??'')==='admin')continue;
   $items[]=['id'=>(string)($entry['id']??''),'name'=>(string)($entry['name']??''),
    'username'=>(string)($entry['username']??''),'role'=>(string)($entry['role']??''),
    'rt'=>$place ? ($place['rt'] ? sprintf('%02d',$place['rt']) : '') : (string)($entry['rt']??''),
    'rw'=>$place ? sprintf('%02d',$place['rw']) : (string)($entry['rw']??''),
    'active'=>(bool)($entry['active']??false),
    'email'=>(string)($entry['email']??''),
    'jumantik_coordinator'=>(string)($entry['jumantik_coordinator']??'')];
  }
  mobile_json(['ok'=>true,'roles'=>portal_roles(),'items'=>$items]);
 }
 if($method!=='POST')mobile_error('Metode tidak diizinkan.',405);
 $b=mobile_body();
 if($action==='accounts_role_update'){
  require_once __DIR__.'/account_role_2630.php';
  ck2630_role_dispatch($db,$b,$u);
 }
 if($action==='accounts_status_update'){
  $id=mobile_text($b['id']??'',80);$active=$b['active']??null;
  if($id===''||!is_bool($active))mobile_error('ID dan status aktif wajib diisi.',422);
  $path=data_path('portal_users');$fp=@fopen($path,'c+');
  if(!$fp||!flock($fp,LOCK_EX)){if($fp)fclose($fp);mobile_error('Data akun sedang digunakan.',503);}
  try{
   $original=stream_get_contents($fp);$users=json_decode($original?:'[]',true,512,JSON_THROW_ON_ERROR);
   if(!is_array($users))throw new RuntimeException('Invalid accounts');
   $found=false;
   foreach($users as &$entry){
    if((string)($entry['id']??'')!==$id)continue;
    if(in_array((string)($entry['role']??''),['admin','warga'],true))mobile_error('Hanya akun petugas.',403);
    $entry['active']=$active;$entry['status_updated_at']=date('c');$found=true;break;
   }unset($entry);
   if(!$found)mobile_error('Akun tidak ditemukan.',404);
   $json=json_encode($users,JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR);
   rewind($fp);if(!ftruncate($fp,0)||fwrite($fp,$json)!==strlen($json)||!fflush($fp))throw new RuntimeException('Write failed');
  }catch(Throwable $e){flock($fp,LOCK_UN);fclose($fp);error_log('[Cikoko status] '.$e->getMessage());mobile_error('Status akun gagal disimpan.',503);}
  flock($fp,LOCK_UN);fclose($fp);
  if(!$active){
   $db->prepare('DELETE FROM mobile_tokens WHERE user_id=?')->execute([$id]);
   $db->prepare('DELETE FROM mobile_devices WHERE user_id=?')->execute([$id]);
  }
  mobile_json(['ok'=>true,'message'=>$active?'Akun diaktifkan.':'Akun dinonaktifkan dan sesi dicabut.']);
 }
 if($action==='accounts_password_reset'){
  $id=mobile_text($b['id']??'',80);$pass=(string)($b['new_password']??'');
  if($id===''||strlen($pass)<5||strlen($pass)>128)mobile_error('Password minimal 5 karakter, maksimal 128 karakter.',422);
  $path=data_path('portal_users');$fp=@fopen($path,'c+');
  if(!$fp||!flock($fp,LOCK_EX)){if($fp)fclose($fp);mobile_error('Data akun sedang digunakan.',503);}
  try{
   $raw=stream_get_contents($fp);$users=json_decode($raw?:'[]',true,512,JSON_THROW_ON_ERROR);
   if(!is_array($users))throw new RuntimeException('Invalid account store');
   $found=false;
   foreach($users as &$entry){
    if((string)($entry['id']??'')!==$id)continue;
    if(in_array((string)($entry['role']??''),['admin','warga'],true))mobile_error('Hanya akun petugas.',403);
    $entry['password_hash']=password_hash($pass,PASSWORD_DEFAULT);
    $entry['password_change_required']=true;$entry['password_reset_at']=date('c');$found=true;break;
   }unset($entry);
   if(!$found)mobile_error('Akun tidak ditemukan.',404);
   $json=json_encode($users,JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR);
   rewind($fp);if(!ftruncate($fp,0)||fwrite($fp,$json)!==strlen($json)||!fflush($fp))throw new RuntimeException('Write failed');
  }catch(Throwable $e){flock($fp,LOCK_UN);fclose($fp);error_log('[Cikoko reset] '.$e->getMessage());mobile_error('Gagal mereset password.',503);}
  flock($fp,LOCK_UN);fclose($fp);
  $db->prepare('DELETE FROM mobile_tokens WHERE user_id=?')->execute([$id]);
  $db->prepare('DELETE FROM mobile_password_otps WHERE user_id=?')->execute([$id]);
  mobile_json(['ok'=>true,'message'=>'Password diperbarui. Sesi lama dicabut.']);
 }
 if($action==='accounts_email_update'){
  $id=mobile_text($b['id']??'',80);
  $newEmail=strtolower(mobile_text($b['email']??'',160));
  if($id===''||!filter_var($newEmail,FILTER_VALIDATE_EMAIL))mobile_error('Masukkan alamat email yang valid.',422);
  $path=data_path('portal_users');
  $fp=@fopen($path,'c+');
  if(!$fp||!flock($fp,LOCK_EX)){if($fp)fclose($fp);mobile_error('Data akun sedang digunakan.',503);}
  $original='';$changed=false;
  try{
   $original=stream_get_contents($fp);
   $users=json_decode($original?:'[]',true,512,JSON_THROW_ON_ERROR);
   if(!is_array($users))throw new RuntimeException('Invalid account store');
   foreach($users as &$entry){
    if((string)($entry['id']??'')!==$id)continue;
    if(!($entry['active']??false)||in_array((string)($entry['role']??''),['admin','warga'],true))
     mobile_error('Hanya email akun petugas aktif yang dapat diatur.',403);
    $entry['email']=$newEmail;
    $changed=true;break;
   }unset($entry);
   if(!$changed){flock($fp,LOCK_UN);fclose($fp);mobile_error('Akun petugas tidak ditemukan.',404);}
   $payload=json_encode($users,JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR);
   rewind($fp);
   if(!ftruncate($fp,0)||fwrite($fp,$payload)!==strlen($payload)||!fflush($fp))
    throw new RuntimeException('Failed to save account email');
  }catch(Throwable $e){
   if($changed&&$original!==''){rewind($fp);ftruncate($fp,0);fwrite($fp,$original);fflush($fp);}
   flock($fp,LOCK_UN);fclose($fp);
   error_log('[Cikoko OTP] Admin account email update failed: '.$e->getMessage());
   mobile_error('Email akun belum dapat disimpan.',503);
  }
  flock($fp,LOCK_UN);fclose($fp);
  $db->prepare('DELETE FROM mobile_password_otps WHERE user_id=?')->execute([$id]);
  mobile_json(['ok'=>true,'message'=>'Email akun petugas berhasil diperbarui.']);
 }
 if($action==='accounts_jumantik_area_update'){
  $id=mobile_text($b['id']??'',80);
  $newRt=mobile_text($b['rt']??'',12);
  $newRw=mobile_text($b['rw']??'',12);
  if($id==='')mobile_error('ID akun wajib diisi.',422);
  require_once __DIR__.'/jumantik-weekly-core.php';
  ckjw_schema($db);
  $path=data_path('portal_users');
  $fp=@fopen($path,'c+');
  if(!$fp||!flock($fp,LOCK_EX)){
   if($fp)fclose($fp);
   mobile_error('Data akun sedang digunakan.',503);
  }
  $original='';$changed=false;
  try{
   rewind($fp);
   $original=stream_get_contents($fp);
   $entries=json_decode($original?:'[]',true,512,JSON_THROW_ON_ERROR);
   if(!is_array($entries))throw new RuntimeException('Invalid accounts');
   $found=false;
   foreach($entries as &$entry){
    if((string)($entry['id']??'')!==$id)continue;
    if(!in_array((string)($entry['role']??''),['jumantik_rt','jumantik_rw'],true))
     mobile_error('Hanya akun Jumantik RT/RW yang dapat diubah.',403);
    if(empty($entry['active']))throw new DomainException('Aktifkan akun sebelum menetapkan wilayah.',422);
    $area=ckjw_account_area($entry['role'],$newRt,$newRw);
    $entry['rt']=$area['rt'] ? $newRt : '';$entry['rw']=$newRw;
    unset($entry['jumantik_coordinator']);
    $found=true;break;
   }unset($entry);
   if(!$found)mobile_error('Akun Jumantik tidak ditemukan.',404);
   $json=json_encode($entries,JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT|
     JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR);
   $db->beginTransaction();
   ckjw_set_assignment($db,$id,$area);
   $changed=true;rewind($fp);
   if(!ftruncate($fp,0)||fwrite($fp,$json)!==strlen($json)||!fflush($fp))
    throw new RuntimeException('Failed to persist area');
   $db->commit();
  }catch(Throwable $e){
   if($db->inTransaction())$db->rollBack();
   if($changed&&$original!==''){rewind($fp);ftruncate($fp,0);fwrite($fp,$original);fflush($fp);}
   flock($fp,LOCK_UN);fclose($fp);
   if($e instanceof DomainException)mobile_error($e->getMessage(),422);
   throw $e;
  }
  flock($fp,LOCK_UN);fclose($fp);
  mobile_json(['ok'=>true,'message'=>'Wilayah Jumantik berhasil diperbarui.']);
 }
 if($action==='accounts_create'){
  $name=mobile_text($b['name']??'',120);$username=mobile_text($b['username']??'',80);
  $password=(string)($b['password']??'');$role=mobile_text($b['role']??'',50);
  $allowed=portal_roles();unset($allowed['warga']);
  if(!isset($allowed[$role])||mobile_strlen($name)<3||
    !preg_match('/^[a-zA-Z0-9_.-]{4,40}$/',$username)||strlen($password)<5)
   mobile_error('Periksa nama, username, password dan peran.',422);
  require_once __DIR__.'/jumantik-weekly-core.php';
  $rt=mobile_text($b['rt']??'',12);$rw=mobile_text($b['rw']??'',12);
  try{$area=ckjw_account_area($role,$rt,$rw);}
  catch(DomainException $e){mobile_error($e->getMessage(),422);}
  if($role==='jumantik_rw')$rt='';
  $email=mobile_text($b['email']??'',160);
  if(($role==='ppsu'&& !filter_var($email,FILTER_VALIDATE_EMAIL))||($email!==''&&!filter_var($email,FILTER_VALIDATE_EMAIL)))
   mobile_error('Akun PPSU wajib memiliki email yang valid untuk pemulihan OTP.',422);
  if($area!==null)ckjw_schema($db);
  $fp=@fopen(data_path('portal_users'),'c+');
  if(!$fp||!flock($fp,LOCK_EX)){if($fp)fclose($fp);mobile_error('Data akun sedang digunakan.',503);}
  $original='';$changed=false;$failure=null;
  try{
   $original=stream_get_contents($fp);
   $users=json_decode($original?:'[]',true,512,JSON_THROW_ON_ERROR);
   if(!is_array($users))throw new RuntimeException('Invalid accounts');
   if(strcasecmp((string)(db_read('admin')['username']??''),$username)===0)
    throw new DomainException('Username sudah digunakan.',409);
   foreach($users as $entry)if(strcasecmp((string)($entry['username']??''),$username)===0)
    throw new DomainException('Username sudah digunakan.',409);
   $id=bin2hex(random_bytes(12));
   $users[]=['id'=>$id,'name'=>$name,'username'=>$username,
    'password_hash'=>password_hash($password,PASSWORD_DEFAULT),'role'=>$role,
    'department'=>(string)$allowed[$role],'rt'=>$rt,'rw'=>$rw,
    'phone'=>mobile_text($b['phone']??'',40),'email'=>$email,'active'=>true,'created_at'=>date('c')];
   $json=json_encode($users,JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR);
   if($area!==null){$db->beginTransaction();ckjw_set_assignment($db,$id,$area);}
   $changed=true;rewind($fp);
   if(!ftruncate($fp,0)||fwrite($fp,$json)!==strlen($json)||!fflush($fp))
    throw new RuntimeException('Account write failed');
   if($area!==null)$db->commit();
  }catch(Throwable $e){
   if($db->inTransaction())$db->rollBack();
   if($changed){rewind($fp);ftruncate($fp,0);fwrite($fp,$original);fflush($fp);}
   $failure=$e;
  }finally{flock($fp,LOCK_UN);fclose($fp);}
  if($failure instanceof DomainException)mobile_error($failure->getMessage(),$failure->getCode());
  if($failure){error_log('[Cikoko account create] '.$failure->getMessage());mobile_error('Akun gagal disimpan.',503);}
  mobile_json(['ok'=>true,'message'=>'Akun petugas berhasil dibuat.']);
 }
 if($action==='accounts_delete'){
  $id=mobile_text($b['id']??'',80);
  $confirmation=mobile_text($b['confirm_username']??'',100);
  if($id===''||$confirmation==='')mobile_error('Konfirmasi akun diperlukan.',422);
  if($id===(string)$uid||$id==='admin')mobile_error('Akun Admin Utama tidak dapat dihapus.',403);
  $users=db_read('portal_users');$found=null;$remaining=[];
  foreach($users as $entry){
   if((string)($entry['id']??'')===$id){$found=$entry;continue;}
   $remaining[]=$entry;
  }
  if(!$found)mobile_error('Akun tidak ditemukan atau sudah dihapus.',404);
  if(($found['role']??'')==='admin'||($found['role']??'')==='warga')
   mobile_error('Hanya akun petugas dan pegawai yang dapat dihapus.',403);
  if(!hash_equals((string)($found['username']??''),$confirmation))
   mobile_error('Username konfirmasi tidak sesuai.',422);
  if(!db_write('portal_users',$remaining))mobile_error('Penghapusan akun gagal disimpan.',503);
  // Putus semua sesi dan token notifikasi milik akun terhapus.
  $db->prepare('DELETE FROM mobile_tokens WHERE user_id=?')->execute([$id]);
  $db->prepare('DELETE FROM mobile_devices WHERE user_id=?')->execute([$id]);
  mobile_json(['ok'=>true,'message'=>'Akun dihapus permanen. Riwayat laporan tetap tersimpan.']);
 }
}
if($action==='profile_update'&&$method==='POST'){
  if($u['user_role']==='admin')mobile_error('Perubahan profil administrator dilakukan melalui panel resmi.',403);
  $b=mobile_body();$name=mobile_text($b['name']??'',120);$phone=mobile_text($b['phone']??'',30);
  $email=mobile_text($b['email']??'',160);$address=mobile_text($b['address']??'',600);
  if(mobile_strlen($name)<3||!preg_match('/^[0-9+ ()-]{8,25}$/',$phone)||!filter_var($email,FILTER_VALIDATE_EMAIL)||mobile_strlen($address)<4)
    mobile_error('Periksa kembali nama, nomor telepon, alamat, dan email.',422);
  $users=db_read('portal_users');$updated=false;$result=null;
  foreach($users as &$entry){
    if((string)($entry['id']??'')!==(string)$uid)continue;
    if(!($entry['active']??false))mobile_error('Akun tidak aktif. Hubungi pengelola.',403);
    $entry['name']=$name;$entry['phone']=$phone;$entry['email']=$email;$entry['address']=$address;
    $result=['id'=>$uid,'name'=>$name,'username'=>(string)$entry['username'],'role'=>$u['user_role'],
      'phone'=>$phone,'email'=>$email,'address'=>$address,'nik'=>(string)($entry['nik']??'')];
    $updated=true;break;
  }
  unset($entry);
  if(!$updated)mobile_error('Profil akun tidak ditemukan. Silakan masuk kembali.',404);
  if(!db_write('portal_users',$users))mobile_error('Perubahan profil belum dapat disimpan. Silakan coba lagi.',503);
  mobile_json(['ok'=>true,'message'=>'Profil berhasil diperbarui.','user'=>$result]);
}
if($action==='logout'&&$method==='POST'){
 cikoko_chat_presence($db,$u,false);
 $h=$_SERVER['HTTP_AUTHORIZATION']??$_SERVER['REDIRECT_HTTP_AUTHORIZATION']??'';if(preg_match('/^Bearer\s+(.+)$/',$h,$m)){$s=$db->prepare('DELETE FROM mobile_tokens WHERE token_hash=?');$s->execute([hash('sha256',$m[1])]);}mobile_json(['ok'=>true]);
}
// Release only this account/device pair. Never delete another account's device.
if($action==='device_unregister'&&$method==='POST'){
 $b=mobile_body();$token=mobile_text($b['fcm_token']??'',255);
 if(strlen($token)<40)mobile_error('Token perangkat tidak valid',422);
 $st=$db->prepare('DELETE FROM mobile_devices WHERE user_id=? AND fcm_token=?');
 $st->execute([(string)$uid,$token]);
 mobile_json(['ok'=>true,'message'=>'Perangkat dilepas dari notifikasi akun.']);
}
if($action==='device'&&$method==='POST'){
 $b=mobile_body();$token=mobile_text($b['fcm_token']??'',255);if(strlen($token)<40)mobile_error('Token perangkat tidak valid',422);
 $st=$db->prepare('INSERT INTO mobile_devices(user_id,username,fcm_token) VALUES(?,?,?) ON DUPLICATE KEY UPDATE user_id=VALUES(user_id),username=VALUES(username)');$st->execute([$uid,$u['username'],$token]);mobile_json(['ok'=>true]);
}
if($action==='permissions'){
 $grants=[];foreach(mobile_permission_keys() as $key) $grants[$key]=mobile_can($u,$key);
 require_once __DIR__.'/asn-assignment-core.php';
 $profile=$u['user_role']==='lurah'?'lurah':($u['user_role']==='asn'?cikoko_asn_assignment($db,(string)$uid):null);
 mobile_json(['ok'=>true,'role'=>$u['user_role'],'role_label'=>mobile_role_names()[$u['user_role']]??$u['user_role'],'capabilities'=>$grants,
   'asn_profile'=>$profile,'asn_label'=>cikoko_asn_profiles()[$profile??'']??null]);
}
if($action==='role_permissions'){
 mobile_need($u,'role:manage');mobile_permission_schema($db);
 if($method==='POST'){
  $b=mobile_body();$role=mobile_text($b['role']??'',50);$key=mobile_text($b['capability']??'',70);$allow=$b['allowed']??null;
  if(!isset(mobile_role_names()[$role])||$role==='admin'||!in_array($key,mobile_permission_keys(),true)||$key==='role:manage'||($role==='warga'&&!in_array($key,['report:jumantik','waris:create'],true))||!is_bool($allow))mobile_error('Role, fitur, atau status izin tidak valid',422);
  $s=$db->prepare('INSERT INTO mobile_role_permissions(role,capability,allowed) VALUES(?,?,?) ON DUPLICATE KEY UPDATE allowed=VALUES(allowed)');$s->execute([$role,$key,$allow?1:0]);mobile_json(['ok'=>true]);
 }
 $rows=$db->query('SELECT role,capability,allowed FROM mobile_role_permissions ORDER BY role,capability')->fetchAll();
 mobile_json(['ok'=>true,'roles'=>mobile_role_names(),'keys'=>mobile_permission_keys(),'defaults'=>array_combine(array_keys(mobile_role_names()),array_map('mobile_default_permissions',array_keys(mobile_role_names()))),'overrides'=>$rows]);
}
if($action==='content_create'&&$method==='POST'){
 mobile_need($u,'content:create');$b=mobile_body();$type=mobile_text($b['type']??'',30);$title=mobile_text($b['title']??'',200);$body=mobile_text($b['body']??'',12000);
 if(!in_array($type,['berita','pengumuman'],true)||mobile_strlen($title)<5||mobile_strlen($body)<10)mobile_error('Judul (5 karakter) dan isi (10 karakter) wajib',422);
 $eventDate=mobile_text($b['event_date']??'',10);$eventTime=mobile_text($b['event_time']??'',5);
 if($eventDate!==''&&(!preg_match('/^\d{4}-\d{2}-\d{2}$/D',$eventDate)||!checkdate((int)substr($eventDate,5,2),(int)substr($eventDate,8,2),(int)substr($eventDate,0,4))))mobile_error('Tanggal kegiatan tidak valid.',422);
 if($eventTime!==''&&!preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/D',$eventTime))mobile_error('Waktu kegiatan harus berformat jam:menit.',422);
 $content=db_read('content');$id=bin2hex(random_bytes(12));
 $content[]=['id'=>$id,'type'=>$type,'title'=>$title,'body'=>nl2br(esc($body)),'image'=>'','event_date'=>$eventDate,'event_time'=>$eventTime,'created_at'=>date('c')];
 if(!db_write('content',$content))mobile_error('Konten gagal disimpan',503);
 // The content writer already sends this event; don't publish it twice.
 mobile_json(['ok'=>true,'id'=>$id]);
}
if($action==='archive_create'&&$method==='POST'){
 mobile_need($u,'archive:create');$b=mobile_body();$year=(int)($b['archive_year']??0);$ref=mobile_text($b['reference_no']??'',100);$app=mobile_text($b['applicant_name']??'',200);$dead=mobile_text($b['deceased_name']??'',200);$notes=mobile_text($b['notes']??'',5000);
 if($year<1900||$year>(int)date('Y')||$ref===''||$app===''||$dead==='')mobile_error('Tahun, nomor surat, pemohon dan pewaris wajib',422);
 $db->exec('CREATE TABLE IF NOT EXISTS aw_archives (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, archive_year SMALLINT UNSIGNED NOT NULL, reference_no VARCHAR(100) NOT NULL, applicant_name VARCHAR(200) NOT NULL, deceased_name VARCHAR(200) NOT NULL, notes TEXT, attachment VARCHAR(120) NULL, created_by VARCHAR(100) NOT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, INDEX idx_year(archive_year)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
 $st=$db->prepare('INSERT INTO aw_archives(archive_year,reference_no,applicant_name,deceased_name,notes,created_by) VALUES(?,?,?,?,?,?)');$st->execute([$year,$ref,$app,$dead,$notes,$uid]);
 mobile_json(['ok'=>true,'id'=>(int)$db->lastInsertId()]);
}
if($action==='archives'){
 mobile_need($u,'archive:view');
 $db->exec('CREATE TABLE IF NOT EXISTS aw_archives (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, archive_year SMALLINT UNSIGNED NOT NULL, reference_no VARCHAR(100) NOT NULL, applicant_name VARCHAR(200) NOT NULL, deceased_name VARCHAR(200) NOT NULL, notes TEXT, attachment VARCHAR(120) NULL, created_by VARCHAR(100) NOT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, INDEX idx_year(archive_year)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
 $rows=$db->query('SELECT id,archive_year,reference_no,applicant_name,deceased_name,created_at FROM aw_archives ORDER BY archive_year DESC,id DESC LIMIT 100')->fetchAll();
 mobile_json(['ok'=>true,'items'=>$rows]);
}
// Account inbox: never mix broadcast, other staff, or other applicants here.
// Public news and aggregate submission counts remain on the Beranda endpoints.
if($action==='events'){
 if(cikoko_chat_eligible_staff($u))cikoko_chat_presence($db,$u,true);
 waris_review_schema($db);
 $sql='SELECT e.id,e.category,e.title,e.message,e.created_at,e.audience,e.recipient,l.object_type,l.object_id,IF(r.event_id IS NULL,0,1) AS is_read
   FROM mobile_events e
   LEFT JOIN mobile_event_links l ON l.event_id=e.id
   LEFT JOIN mobile_event_reads r ON r.event_id=e.id AND r.user_id=:viewer
   WHERE e.audience="personal" AND e.recipient=:recipient
   ORDER BY e.id DESC LIMIT 60';
 $q=$db->prepare($sql);
 $q->execute(['viewer'=>(string)$uid,'recipient'=>(string)$uid]);
 $rows=$q->fetchAll(PDO::FETCH_ASSOC);
 mobile_json(['ok'=>true,'events'=>$rows,'unread_count'=>count(array_filter($rows,static fn($r)=>(int)$r['is_read']===0))]);
}
if($action==='event_read'&&$method==='POST'){
 $b=mobile_body();$id=(int)($b['id']??0);
 if($id<1)mobile_error('Pilih notifikasi yang ingin dibaca.',422);
 $q=$db->prepare('SELECT id FROM mobile_events WHERE id=? AND audience="personal" AND recipient=?');
 $q->execute([$id,(string)$uid]);
 if(!$q->fetchColumn())mobile_error('Notifikasi tidak tersedia untuk akun ini.',404);
 $db->prepare('INSERT IGNORE INTO mobile_event_reads(user_id,event_id) VALUES(?,?)')->execute([(string)$uid,$id]);
 mobile_json(['ok'=>true,'message'=>'Notifikasi telah dibaca.']);
}
// One account can mark only its own personal notifications as read.
if($action==='event_read_all'&&$method==='POST'){
 $q=$db->prepare('INSERT IGNORE INTO mobile_event_reads(user_id,event_id)
   SELECT ?,e.id FROM mobile_events e
   WHERE e.audience="personal" AND e.recipient=?');
 $q->execute([(string)$uid,(string)$uid]);
 mobile_json(['ok'=>true,'marked_count'=>$q->rowCount(),
   'message'=>'Notifikasi akun Anda telah ditandai dibaca.']);
}
if($action==='chat_send'&&$method==='POST'){
 if(cikoko_chat_eligible_staff($u))mobile_error('Petugas harus membalas melalui menu Pesan Masuk.',403);
 $b=mobile_body();$message=mobile_text($b['message']??'',2500);if(mobile_strlen($message)<2)mobile_error('Pesan terlalu pendek',422);
 $st=$db->prepare('SELECT created_at FROM mobile_chat WHERE user_id=? AND sender="warga" ORDER BY id DESC LIMIT 1');$st->execute([$uid]);$last=$st->fetchColumn();if($last && strtotime($last)>time()-3)mobile_error('Tunggu sebentar sebelum mengirim lagi',429);
 $result=cikoko_chat_store($db,(string)$uid,(string)$u['username'],'warga',$message);
 try{
  $auto=cikoko_chat_offline_ack($db,(string)$uid);
  if($auto!==null)$result['auto_reply']=$auto;
 }catch(Throwable $e){error_log('Chat offline acknowledgement failed: '.$e->getMessage());}
 mobile_emit('chat','Pesan warga baru','Ada pesan baru untuk petugas','admin');mobile_json($result);
}
if($action==='chat'&&$method==='GET'){
 mobile_json(cikoko_chat_page($db,(string)$uid,'warga'));
}
if($action==='chat_inbox'&&$method==='GET'){
 // A resident receives messages when the authenticated app polls its inbox.
 $q=$db->prepare('SELECT MAX(id) FROM mobile_chat WHERE user_id=? AND sender="admin"');
 $q->execute([(string)$uid]);$last=(int)$q->fetchColumn();
 if($last>0)cikoko_chat_ack($db,(string)$uid,'warga','delivered',$last);
 mobile_json(['ok'=>true,'latest_admin_id'=>$last]);
}
if($action==='chat_threads'){
 mobile_need($u,'chat:reply');cikoko_chat_presence($db,$u,true);
 $before=max(0,(int)($_GET['before_id']??0));$search=mobile_text($_GET['search']??'',100);
 $sql='SELECT m.id,m.user_id,m.name,m.message,m.created_at FROM mobile_chat m INNER JOIN (SELECT user_id,MAX(id) AS last_id FROM mobile_chat GROUP BY user_id) z ON m.id=z.last_id WHERE 1=1';$args=[];
 if($before>0){$sql.=' AND m.id<?';$args[]=$before;}
 if($search!==''){$sql.=' AND (m.name LIKE ? OR m.message LIKE ?)';$args[]='%'.$search.'%';$args[]='%'.$search.'%';}
 $q=$db->prepare($sql.' ORDER BY m.id DESC LIMIT 51');$q->execute($args);$rows=$q->fetchAll();$more=count($rows)>50;
 $rows=array_slice($rows,0,50);
 // Viewing the admin inbox means delivered, not read. Reading requires the thread.
 foreach($rows as $thread){
   $owner=(string)$thread['user_id'];if($owner==='')continue;
   $q=$db->prepare('SELECT MAX(id) FROM mobile_chat WHERE user_id=? AND sender="warga"');
   $q->execute([$owner]);$lastId=(int)$q->fetchColumn();
   if($lastId>0)cikoko_chat_ack($db,$owner,'admin','delivered',$lastId);
 }
 mobile_json(['ok'=>true,'threads'=>$rows,'has_more'=>$more]);
}
if($action==='chat_reply'&&$method==='POST'){
 mobile_need($u,'chat:reply');cikoko_chat_presence($db,$u,true);$b=mobile_body();$target=mobile_text($b['user_id']??'',80);$msg=mobile_text($b['message']??'',2500);if($target===''||$msg==='')mobile_error('Isi penerima dan pesan',422);
 $chk=$db->prepare('SELECT name FROM mobile_chat WHERE user_id=? LIMIT 1');$chk->execute([$target]);if(!$chk->fetch())mobile_error('Penerima tidak ditemukan',404);
 $senderLabels=['admin'=>'Admin Utama','admin_kelurahan'=>'Admin Kelurahan','asn'=>'Petugas ASN'];
 $senderName=$senderLabels[(string)$u['user_role']]??'Petugas Kelurahan';
 $result=cikoko_chat_store($db,(string)$target,$senderName,'admin',$msg);
 mobile_emit('chat','Pesan dibalas oleh Petugas','Buka Hubungi Kami untuk melihat balasan','personal',$target);mobile_json($result);
}
if($action==='report'&&$method==='POST'){
 $kind=mobile_text($_POST['kind']??'',60);if(!in_array($kind,['jumantik','kegiatan','fkdm','lmk','posyandu','pkk','kerja_bakti','ppsu'],true))mobile_error('Jenis laporan tidak diizinkan',422);
 // The role permission assigned by Super Admin is authoritative. A second
 // hard-coded role list would reject a newly granted report capability.
 mobile_need($u,'report:'.$kind);
 $address=mobile_text($_POST['address']??'',500);$phone=mobile_text($_POST['phone']??'',40);$notes=mobile_text($_POST['notes']??'',4000);if(!$address||!$notes)mobile_error('Alamat dan keterangan wajib',422);
 // Validate the existing auto-increment ID before moving a citizen photo.
 mobile_require_auto_id($db,['mobile_reports']);
 $photo=mobile_file('photo',true);
 try{
  require_once __DIR__.'/report_integrity_2546.php';
  $db->beginTransaction();
  $id=cikoko_report_create($db,$u,$kind,$address,$phone,$notes,$photo);
  $db->commit();
 }catch(Throwable $e){
  if($db->inTransaction())$db->rollBack();
  if(preg_match('/^[a-f0-9]{40}\.(?:jpg|png|webp)$/D',$photo))@unlink(__DIR__.'/private/'.$photo);
  error_log('[Cikoko report persistence] '.$e->getMessage());
  mobile_error('Laporan belum berhasil disimpan. Silakan mencoba kembali atau hubungi petugas kelurahan.',503);
 }
 mobile_emit('laporan_masuk','Laporan '.$kind.' baru','Laporan masuk #'.$id,'admin');
 mobile_emit('laporan_masuk','Laporan berhasil dikirim','Nomor laporan: '.$id,'personal',$uid);
 mobile_json(['ok'=>true,'id'=>$id,'stored'=>true]);
}
if($action==='waris'&&$method==='POST'){
 mobile_need($u,'waris:create');
 require_once dirname(__DIR__).'/ahli-waris/bootstrap.php';
 waris_review_schema($db);
 try {aw_prepare_schema($db);mobile_require_auto_id($db,['aw_applications','aw_attachments','aw_history']);}catch(Throwable $e){error_log('Cikoko waris migration failure: '.$e->getMessage());mobile_error('Struktur database Ahli Waris belum diperbarui. Admin perlu menjalankan migrasi.',503);} 
 $nik=mobile_text($_POST['nik']??'',16);if(!preg_match('/^[0-9]{16}$/',$nik))mobile_error('NIK wajib 16 angka',422);
 foreach(['name','phone','address','relation','deceased_name','heirs'] as $k)if(trim((string)($_POST[$k]??''))==='')mobile_error('Lengkapi '.$k,422);
 $children=min(10,max(0,(int)($_POST['child_count']??0)));
 $split=($_POST['document_format']??'')==='split_v1';
 $draft='';$staged=[];
 if($split){
  require_once __DIR__.'/waris_staging.php';
  $draft=cikoko_waris_stage_key($_POST['draft_key']??'');
  $staged=cikoko_waris_stage_collect((string)$uid,$draft,$children);
 }else{
  foreach(['r1','r2','r3','r4','r5','r6'] as $k)
   if(!isset($_FILES[$k])||$_FILES[$k]['error']!==UPLOAD_ERR_OK)
    mobile_error('Persyaratan foto belum lengkap: '.$k,422);
  for($i=1;$i<=$children;$i++)
   if(!isset($_FILES['child_'.$i]))mobile_error('Foto anak ke-'.$i.' belum ada',422);
 }
 $reference='AW-'.date('Ymd').'-'.strtoupper(bin2hex(random_bytes(4)));
 $db->beginTransaction();$paths=[];
 try {
  $names=[];for($i=1;$i<=$children;$i++)$names[]=['number'=>$i,'name'=>mobile_text($_POST['child_name_'.$i]??'',180)];
  $sql='INSERT INTO aw_applications(reference_no,account_id,applicant_name,applicant_nik,applicant_phone,applicant_address,relationship,deceased_name,marital_status,deceased_birthplace,deceased_birthdate,deceased_deathdate,deceased_marriage_date,heirs,children_json) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)';
  $db->prepare($sql)->execute([$reference,$uid,mobile_text($_POST['name'],160),$nik,mobile_text($_POST['phone'],40),mobile_text($_POST['address'],3000),mobile_text($_POST['relation'],100),mobile_text($_POST['deceased_name'],200),mobile_text($_POST['marital_status']??'Tidak diketahui',40),mobile_text($_POST['birthplace']??'',160),($_POST['birthdate']??'')?:null,($_POST['deathdate']??'')?:null,($_POST['marriage_date']??'')?:null,mobile_text($_POST['heirs'],12000),json_encode($names,JSON_UNESCAPED_UNICODE)]);
  $id=(int)$db->lastInsertId();$ins=$db->prepare('INSERT INTO aw_attachments(application_id,requirement_code,original_name,storage_name,mime_type,size_bytes) VALUES(?,?,?,?,?,?)');
  $dir=dirname(__DIR__).'/ahli-waris/private/uploads';if(!is_dir($dir))mkdir($dir,0750,true);
  if($split){cikoko_waris_stage_persist($staged,$dir,$id,$ins,$paths);}
  else {
  foreach(array_merge(['r1','r2','r3','r4','r5','r6','r7','r8'],($children>0?array_map(fn($n)=>'child_'.$n,range(1,$children)):[])) as $key){$f=$_FILES[$key]??null;if(!$f||($f['error']??4)===UPLOAD_ERR_NO_FILE)continue;
   $ext=cikoko_checked_upload($f,false);
   $mime=['jpg'=>'image/jpeg','png'=>'image/png','webp'=>'image/webp'][$ext];
   $size=filesize($f['tmp_name']);if($size===false)throw new RuntimeException('Ukuran dokumen tidak tersedia.');
   $name=bin2hex(random_bytes(20)).'.'.$ext;if(!move_uploaded_file($f['tmp_name'],$dir.'/'.$name))throw new RuntimeException('Simpan dokumen gagal');$paths[]=$dir.'/'.$name;$ins->execute([$id,$key,basename($f['name']),$name,$mime,$size]);
  }
  }
  $db->prepare('INSERT INTO aw_history(application_id,previous_status,new_status,actor_id,notes) VALUES (?,NULL,"masuk",?,"Permohonan dari Android")')->execute([$id,$uid]);$db->commit();
  if($split)cikoko_waris_stage_clean((string)$uid,$draft);
 }catch(Throwable $e){if($db->inTransaction())$db->rollBack();foreach($paths as $f)@unlink($f);error_log('Waris mobile upload error: '.$e->getMessage());mobile_error('Permohonan belum berhasil disimpan. Data tetap berada di formulir. Periksa dokumen atau hubungi admin jika masalah berulang.',503);}
 mobile_emit('surat','Surat Ahli Waris baru','Pengajuan '.$reference.' masuk','admin');waris_emit_link($db,'waris',$id,'progres_surat','Permohonan diterima',$reference,'personal',(string)$uid);mobile_json(['ok'=>true,'reference'=>$reference]);
}
if($action==='history'){
 $st=$db->prepare('SELECT id,kind AS title,"report" AS kind,status,created_at FROM mobile_reports WHERE user_id=? ORDER BY id DESC LIMIT 70');$st->execute([$uid]);$rows=$st->fetchAll();
 try{$st=$db->prepare('SELECT id,reference_no AS reference,"Ahli Waris" AS title,"waris" AS kind,status,created_at FROM aw_applications WHERE account_id=? ORDER BY id DESC LIMIT 70');$st->execute([$uid]);$rows=array_merge($rows,$st->fetchAll());}catch(Throwable $e){error_log('waris history: '.$e->getMessage());}
 usort($rows,fn($a,$b)=>strcmp($b['created_at'],$a['created_at']));mobile_json(['ok'=>true,'items'=>array_slice($rows,0,100)]);
}
if($action==='admin_reports'){
 mobile_need($u,'reports:view');
 $profile=cikoko_asn_user_profile($u);
 $sql='SELECT id,kind AS title,user_name AS name,"report" AS kind,status,created_at FROM mobile_reports';
 if($profile!==null){
  $kinds=cikoko_asn_report_kinds($profile);
  $filtered=$db->prepare($sql.' WHERE kind IN ('.implode(',',array_fill(0,count($kinds),'?')).') ORDER BY id DESC LIMIT 100');
  $filtered->execute($kinds);$rows=$filtered->fetchAll();
 }else $rows=$db->query($sql.' ORDER BY id DESC LIMIT 100')->fetchAll();
 if($profile===null || cikoko_asn_capability($profile,'waris:view')){
  try{$rows=array_merge($rows,$db->query('SELECT id,reference_no AS reference,applicant_name AS name,"waris" AS kind,status,created_at FROM aw_applications ORDER BY id DESC LIMIT 100')->fetchAll());}catch(Throwable $e){}
 }
 mobile_json(['ok'=>true,'items'=>$rows]);
}
if($action==='status'&&$method==='POST'){
 mobile_need($u,'reports:verify');$b=mobile_body();$status=mobile_text($b['status']??'',20);$kind=mobile_text($b['kind']??'',20);$id=(int)($b['id']??0);if(!$id||!in_array($status,['masuk','proses','revisi','selesai','ditolak'],true))mobile_error('Status salah',422);
 $profile=cikoko_asn_user_profile($u);
 if($profile!==null && $kind!=='waris')mobile_error('Gunakan tindakan verifikasi pada modul bidang terkait.',403);
 if($kind==='waris'){
  mobile_need($u,'waris:verify');
  $st=$db->prepare('SELECT account_id,status FROM aw_applications WHERE id=?');$st->execute([$id]);$row=$st->fetch();if(!$row)mobile_error('Permohonan tidak ditemukan',404);
  $db->prepare('UPDATE aw_applications SET status=? WHERE id=?')->execute([$status,$id]);$db->prepare('INSERT INTO aw_history(application_id,previous_status,new_status,actor_id,notes) VALUES (?,?,?,?,?)')->execute([$id,$row['status'],$status,$uid,'Pembaruan via aplikasi']);$owner=$row['account_id'];
 }else{
  $st=$db->prepare('SELECT user_id FROM mobile_reports WHERE id=?');$st->execute([$id]);$owner=$st->fetchColumn();if(!$owner)mobile_error('Laporan tidak ditemukan',404);
  $db->prepare('UPDATE mobile_reports SET status=? WHERE id=?')->execute([$status,$id]);
 }
 if($kind==='waris'){waris_review_schema($db);waris_emit_link($db,'waris',$id,'progres_surat','Status Ahli Waris: '.ucfirst($status),'Periksa rincian dan progres surat Anda.','personal',(string)$owner);}else{mobile_emit('progres_surat','Status permohonan: '.ucfirst($status),'Periksa rincian permohonan pada aplikasi','personal',(string)$owner);}mobile_json(['ok'=>true]);
}
if($action==='admin_waris_date'&&$method==='POST'){
 if(($u['user_role']??'')!=='admin')mobile_error('Perubahan tanggal pengajuan hanya dapat dilakukan Admin Utama.',403);
 mobile_need($u,'reports:verify');
 $b=mobile_body();if(!$b && !empty($_POST))$b=$_POST;
 $id=(int)($b['id']??0);$date=trim((string)($b['date']??''));
 if($id<1)mobile_error('ID permohonan tidak valid.',422);
 if(!preg_match('/^\d{4}-\d{2}-\d{2}$/',$date)||!checkdate((int)substr($date,5,2),(int)substr($date,8,2),(int)substr($date,0,4))||strtotime($date)>time()+86400)mobile_error('Format tanggal tidak valid atau masih di masa depan.',422);
 $db->beginTransaction();
 try{
  $st=$db->prepare('SELECT id,account_id,status,reference_no,created_at FROM aw_applications WHERE id=? FOR UPDATE');$st->execute([$id]);$app=$st->fetch(PDO::FETCH_ASSOC);if(!$app)throw new RuntimeException('Permohonan tidak ditemukan.');
  $old=(string)($app['created_at']??'');$oldDate=strlen($old)>=10?substr($old,0,10):'';
  if($oldDate===$date)throw new RuntimeException('Tanggal pengajuan tidak berubah.');
  $time=(strlen($old)>=19?substr($old,11,8):'00:00:00');$newDt=$date.' '.$time;
  $delta=strtotime($newDt)-strtotime($old);
  $db->prepare('UPDATE aw_applications SET created_at=? WHERE id=?')->execute([$newDt,$id]);
  // Geser SELURUH tanggal di riwayat progres (progres) agar konsisten dengan tanggal pengajuan baru.
  $db->prepare('UPDATE aw_history SET created_at=DATE_ADD(created_at, INTERVAL ? SECOND) WHERE application_id=?')->execute([$delta,$id]);
  $db->prepare('INSERT INTO aw_history(application_id,previous_status,new_status,actor_id,notes) VALUES(?,?,?,?,?)')->execute([$id,$app['status'],$app['status'],$uid,'Tanggal pengajuan diubah admin: '.$oldDate.' → '.$date.' (seluruh riwayat progres digeser otomatis)']);
  $db->commit();
 }catch(Throwable $e){if($db->inTransaction())$db->rollBack();mobile_error($e->getMessage(),422);}
 try{waris_review_schema($db);waris_emit_link($db,'waris',$id,'progres_surat','Tanggal pengajuan diperbarui','Tanggal pengajuan Ahli Waris diubah menjadi '.$date.'. Seluruh tanggal di riwayat progres (progres) digeser otomatis.','personal',(string)$app['account_id']);}catch(Throwable $e){error_log('admin_waris_date notify: '.$e->getMessage());}
 mobile_json(['ok'=>true,'message'=>'Tanggal pengajuan dan SELURUH tanggal di riwayat progres (progres) telah digeser otomatis.']);
}
mobile_error('Endpoint tidak tersedia',404);
