<?php
declare(strict_types=1);
// Synthetic isolated DB ONLY. No production dump or accounts.
if(getenv('CIKOKO_DB_TEST')!=='1')throw new RuntimeException('Synthetic DB only');
$db=new PDO(getenv('CIKOKO_DB_DSN'),getenv('CIKOKO_DB_USER'),getenv('CIKOKO_DB_PASSWORD'),[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_EMULATE_PREPARES=>false,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
if($db->query('SELECT DATABASE()')->fetchColumn()!=='cikoko_wilayah_test')throw new RuntimeException('Wrong database');
require __DIR__.'/../cpanel/mobile-api/rt_rw_service.php';
require __DIR__.'/../cpanel/mobile-api/civic_lpj.php';
class ApiResult2628 extends RuntimeException{public function __construct(public array $data){parent::__construct('API result');}}
function mobile_json(array $a,int $code=200):void{throw new ApiResult2628($a);}
function mobile_error(string $m,int $c=400):void{throw new DomainException($m,$c);}
function mobile_body():array{return $GLOBALS['body'];}
function mobile_text($s,int $max=1000):string{return mb_substr(trim((string)$s),0,$max);}
function mobile_strlen(string $s):int{return mb_strlen($s);}
function db_read(string $key):array{return $key==='portal_users'?$GLOBALS['accounts']:[];}
function mobile_emit(string $category,string $title,string $message,string $audience='public',?string $recipient=null):void{
 $GLOBALS['db']->prepare('INSERT INTO mobile_events(category,title,message,audience,recipient) VALUES(?,?,?,?,?)')->execute([$category,$title,$message,$audience,$recipient]);
}
function ck(bool $ok,string $label):void{if(!$ok)throw new RuntimeException($label);}
$accounts=[];$pw=password_hash('fixture-password',PASSWORD_DEFAULT);
foreach([['rt1','rt','01','01'],['rt2','rt','02','01'],['rt3','rt','01','02'],['rw1','rw','','01'],['rw2','rw','','02'],['brt1','bendahara_rt','01','01'],['brt2','bendahara_rt','02','01'],['brw1','bendahara_rw','','01'],['brw2','bendahara_rw','','02'],['office','admin_kelurahan','',''],['lurah1','lurah','',''],['asn1','asn','',''],['citizen','warga','01','01'],['citizen2','warga','02','01'],['lmk1','lmk','','01'],['disabled','asn','','']] as [$id,$role,$rt,$rw]){
 $accounts[]=['id'=>$id,'role'=>$role,'rt'=>$rt,'rw'=>$rw,'name'=>'Fixture '.$id,'active'=>$id!=='disabled','password_hash'=>$pw];
}
function role2628(string $id):string{if($id==='admin')return 'admin';foreach($GLOBALS['accounts'] as $a)if($a['id']===$id)return $a['role'];throw new RuntimeException('Unknown fixture');}
function call2628(string $uid,string $action,array $body=[],array $get=[],?string $forcedRole=null):array{
 $GLOBALS['body']=$body;$_GET=$get;$auth=['user_id'=>$uid,'user_role'=>$forcedRole??role2628($uid)];
 $method=in_array($action,['civic_catalog','civic_list','civic_recap','civic_detail','civic_pdf','rt_rw_list','rt_rw_detail','rt_rw_pdf','rt_rw_signer_status'],true)?'GET':'POST';
 try{if(str_starts_with($action,'civic_'))cikoko_civic_dispatch($action,$method,$GLOBALS['db'],$auth,$uid);else cikoko_rt_dispatch($action,$method,$GLOBALS['db'],$auth,$uid);}
 catch(ApiResult2628 $r){return $r->data;}
 finally{if($GLOBALS['db']->inTransaction())$GLOBALS['db']->rollBack();}
 throw new RuntimeException('Missing API response');
}
function deny2628(callable $fn,array $codes=[403,404,409,422]):void{
 try{$fn();}catch(DomainException $e){ck(in_array($e->getCode(),$codes,true),'Unexpected error '.$e->getCode().': '.$e->getMessage());return;}throw new RuntimeException('Expected API denial');
}
if(($argv[1]??'')==='pdf'){
 call2628($argv[2],$argv[3],[],['id'=>(int)$argv[4]]);exit;
}
$legacy=($argv[1]??'')==='legacy';
foreach(['mobile_rt_rw_letters','mobile_rt_rw_signers','mobile_rt_rw_signers_2628','mobile_rt_rw_letter_history','mobile_civic_revisions_2628','mobile_civic_approvals','mobile_civic_lpj','mobile_civic_pins','mobile_events'] as $table)$db->exec("DROP TABLE IF EXISTS `$table`");
$db->exec("CREATE TABLE mobile_events(id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,category VARCHAR(40),title VARCHAR(240),message TEXT,audience VARCHAR(20),recipient VARCHAR(80)) ENGINE=InnoDB");
if($legacy){
 $db->exec("CREATE TABLE mobile_rt_rw_letters(id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,applicant_id VARCHAR(80) NOT NULL,applicant_name VARCHAR(160) NOT NULL,applicant_address VARCHAR(600) NOT NULL,rt CHAR(3) NOT NULL,rw CHAR(3) NOT NULL,rt_officer_id VARCHAR(80) NOT NULL,rw_officer_id VARCHAR(80) NOT NULL,subject VARCHAR(180) NOT NULL,notes TEXT NOT NULL,form_json LONGTEXT NULL,status VARCHAR(25) NOT NULL DEFAULT 'menunggu_rt',created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP) ENGINE=InnoDB");
 $db->exec("CREATE TABLE mobile_rt_rw_signers(officer_id VARCHAR(80) NOT NULL,officer_role VARCHAR(20) NOT NULL,signature_file VARCHAR(90) NOT NULL,stamp_file VARCHAR(90) NOT NULL,updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB");
 $db->exec("INSERT INTO mobile_rt_rw_signers(officer_id,officer_role,signature_file,stamp_file) VALUES('rt1','rt','old1.jpg','old2.jpg'),('rt1','rt','old3.jpg','old4.jpg')");
 $db->exec("INSERT INTO mobile_rt_rw_letters(applicant_id,applicant_name,applicant_address,rt,rw,rt_officer_id,rw_officer_id,subject,notes,form_json,status) VALUES('citizen','Old fixture','Fixture','01','01','rt1','rw1','Old approved','','{}','terverifikasi'),('citizen','Old pending','Fixture','01','01','rt1','rw1','Old pending','','{}','menunggu_rw')");
 $old=call2628('citizen','rt_rw_list')['items'];
 ck(count($old)===2&&$old[1]['status']==='terverifikasi'&&$old[1]['pdf_ready']===false,'Legacy verified row retained without fabricated PDF');
 ck((int)$db->query("SELECT COUNT(*) FROM mobile_rt_rw_signers")->fetchColumn()===2,'Duplicate legacy signer records untouched');
 ck(call2628('rt1','rt_rw_signer_status')['ready']===false,'Do not choose arbitrary legacy signer');
}
$fields=['opening'=>100,'income'=>500,'entries'=>[['activity'=>'Fixture activity','amount'=>250,'notes'=>'Receipt fixture']]];
$submit=['kind'=>'lpj_rt','period'=>'2031-01','fields'=>$fields,'rt'=>'99','rw'=>'99','status'=>'selesai'];
$id=call2628('brt1','civic_submit',$submit)['id'];
$detail=fn(string $u,int $i)=>call2628($u,'civic_detail',[],['id'=>$i])['item'];
$d=$detail('rt1',$id);
ck($d['rt']==='01'&&$d['rw']==='01'&&$d['payload']['closing']===350&&$d['status']==='menunggu_ketua','Server recalculates finance and trusted area/status');
foreach(['admin','office','asn1','rt1','rw1','brt1','brw1'] as $u)ck($detail($u,$id)['id']===$id,'Authorized LPJ monitor '.$u);
foreach(['rt2','rt3','rw2','brt2','brw2','citizen','disabled'] as $u)deny2628(fn()=>$detail($u,$id));
deny2628(fn()=>call2628('brt1','civic_submit',$submit),[409]);
deny2628(fn()=>call2628('citizen','civic_submit',$submit),[403]);
deny2628(fn()=>call2628('brt1','civic_submit',array_replace($submit,['period'=>'2031-02','fields'=>['opening'=>1,'income'=>1,'entries'=>[['activity'=>'Excess','amount'=>3]]]])),[422]);
foreach(['rt1','brt1','rw1','brw1','office','asn1','lmk1','lurah1'] as $u)call2628($u,'civic_pin_set',['current_password'=>'fixture-password','pin'=>'654321']);
$approve=fn(string $u,int $i,string $version,string $pin='654321')=>call2628($u,'civic_review',['id'=>$i,'version'=>$version,'decision'=>'approve','pin'=>$pin]);
deny2628(fn()=>$approve('office',$id,$d['version']),[403]);
deny2628(fn()=>$approve('rt1',$id,$d['version'],'111111'),[403]);
ck($approve('rt1',$id,$d['version'])['status']==='menunggu_bendahara','Chair stage');
$after=$detail('brt1',$id);
$edit=array_replace($submit,['id'=>$id,'version'=>$after['version'],'fields'=>array_replace($fields,['income'=>600])]);
deny2628(fn()=>call2628('rt2','civic_edit',$edit));
deny2628(fn()=>call2628('brw1','civic_edit',$edit));
ck(call2628('rt1','civic_edit',$edit)['status']==='menunggu_ketua','Chair edit resets approval');
ck((int)$db->query('SELECT COUNT(*) FROM mobile_civic_revisions_2628')->fetchColumn()===1,'Prior payload archived');
deny2628(fn()=>$approve('rt1',$id,$d['version']),[409]);
$d=$detail('rt1',$id);ck($d['payload']['closing']===450,'Edited finance visible');
$approve('rt1',$id,$d['version']);
$d=$detail('brt1',$id);ck($approve('brt1',$id,$d['version'])['status']==='menunggu_kelurahan','Treasurer author can confirm own separate stage');
$d=$detail('asn1',$id);
deny2628(fn()=>$approve('admin',$id,$d['version']),[403]);
ck($approve('asn1',$id,$d['version'])['status']==='selesai','ASN final verification');
deny2628(fn()=>$approve('office',$id,$d['version']),[403,409]);
deny2628(fn()=>call2628('rt1','civic_edit',$edit),[403,409]);
ck($detail('office',$id)['can_edit']===false,'Final document immutable');
$rwDoc=call2628('rw1','civic_submit',array_replace($submit,['kind'=>'lpj_rw']))['id'];
$d=$detail('rw1',$rwDoc);$approve('rw1',$rwDoc,$d['version']);
$d=$detail('brw1',$rwDoc);$approve('brw1',$rwDoc,$d['version']);
$d=$detail('office',$rwDoc);
ck(call2628('office','civic_review',['id'=>$rwDoc,'version'=>$d['version'],'decision'=>'return','notes'=>'Fixture correction'])['status']==='dikembalikan','Office return for correction');
$d=$detail('brw1',$rwDoc);
ck(call2628('brw1','civic_edit',['kind'=>'lpj_rw','period'=>'2031-01','id'=>$rwDoc,'version'=>$d['version'],'fields'=>$fields])['status']==='menunggu_ketua','Treasurer edit and resubmit returned LPJ');
ck(count(call2628('rw1','civic_list')['items'])===2&&count(call2628('rt1','civic_list')['items'])===1,'Scoped list');
ck((int)$db->query("SELECT COUNT(*) FROM mobile_events WHERE category='lpj_rt' AND recipient='asn1'")->fetchColumn()===1,'Office personal notice');
// Lurah: full read, final verification only, no edit, separate monthly recap.
ck($detail('lurah1',$id)['status']==='selesai','Lurah reads finalized RT');
$d=$detail('lurah1',$rwDoc);ck($d['can_edit']===false&&$d['can_review']===false,'Lurah cannot edit or skip chair');
deny2628(fn()=>$approve('lurah1',$rwDoc,$d['version']),[403]);
deny2628(fn()=>call2628('lurah1','civic_submit',$submit),[403]);
deny2628(fn()=>call2628('lurah1','civic_edit',array_replace($submit,['id'=>$rwDoc,'version'=>$d['version']])),[403]);
$approve('rw1',$rwDoc,$detail('rw1',$rwDoc)['version']);
$approve('brw1',$rwDoc,$detail('brw1',$rwDoc)['version']);
$d=$detail('lurah1',$rwDoc);
ck($d['can_review']===true,'Lurah gets final RT/RW verification');
deny2628(fn()=>$approve('lurah1',$rwDoc,$d['version'],'111111'),[403]);
ck($approve('lurah1',$rwDoc,$d['version'])['status']==='selesai','Lurah final RW verification');
deny2628(fn()=>$approve('office',$rwDoc,$d['version']),[403,409]);
$lmk=call2628('lmk1','civic_submit',array_replace($submit,['kind'=>'lpj_lmk_a']))['id'];
$lmk2=call2628('lmk1','civic_submit',array_replace($submit,['kind'=>'lpj_lmk_b']))['id'];
$d=$detail('lurah1',$lmk);
ck($d['can_review']===false,'Lurah cannot skip LMK');
deny2628(fn()=>$approve('lurah1',$lmk,$d['version']),[403]);
ck($approve('lmk1',$lmk,$detail('lmk1',$lmk)['version'])['status']==='menunggu_kelurahan','New LMK goes to Lurah');
$d=$detail('lurah1',$lmk);
ck($d['can_review']===true,'LMK Lurah verification');
deny2628(fn()=>$detail('asn1',$lmk),[404]);
ck(call2628('lurah1','civic_review',['id'=>$lmk,'version'=>$d['version'],'decision'=>'return','notes'=>'Fixture LMK correction'])['status']==='dikembalikan','Lurah can return LMK');
$d=$detail('lmk1',$lmk);
ck($d['can_edit']===true,'LMK can revise returned report');
ck(call2628('lmk1','civic_edit',array_replace($submit,['kind'=>'lpj_lmk_a','id'=>$lmk,'version'=>$d['version']]))['status']==='menunggu_lmk','LMK correction resets stage');
$approve('lmk1',$lmk,$detail('lmk1',$lmk)['version']);
ck($approve('lurah1',$lmk,$detail('lurah1',$lmk)['version'])['status']==='selesai','Lurah final LMK');
ck(count(call2628('lurah1','civic_list')['items'])===4,'Lurah sees all four LPJ kinds');
ck((int)$db->query("SELECT COUNT(*) FROM mobile_events WHERE category='lpj_rw' AND recipient='lurah1'")->fetchColumn()===2,'Lurah notified at final stage only');
$recap=call2628('lurah1','civic_recap',[],['period'=>'2031-01']);
$groups=array_column($recap['items'],null,'kind');
ck(count($groups)===4&&$groups['lpj_rt']['closing']===450&&$groups['lpj_rw']['closing']===350&&$groups['lpj_lmk_a']['verified']===1&&$groups['lpj_lmk_b']['pending']===1&&$groups['lpj_lmk_b']['income']===0,'Recap includes only valid final finances separately by kind and RW');
deny2628(fn()=>call2628('rt1','civic_recap',[],['period'=>'2031-01']),[403]);
deny2628(fn()=>call2628('lurah1','civic_recap',[],['period'=>'2031-13']),[422]);
ck(call2628('lurah1','civic_recap',[],['period'=>'2031-02'])['items']===[],'Recap period filter');
$directory=__DIR__.'/../cpanel/mobile-api/private';if(!is_dir($directory))mkdir($directory,0750,true);
$files=['fixture2628-rt-sign.jpg','fixture2628-rt-stamp.jpg','fixture2628-rw-sign.jpg','fixture2628-rw-stamp.jpg'];
foreach($files as $file){$im=imagecreatetruecolor(150,150);imagefill($im,0,0,imagecolorallocate($im,250,250,250));imagejpeg($im,$directory.'/'.$file);imagedestroy($im);}
cikoko_rt_schema($db);$table=cikoko_rt_signer_table($db);
$q=$db->prepare("INSERT INTO $table(user_id,signature_name,stamp_name) VALUES(?,?,?)");
$q->execute(['rt1',$files[0],$files[1]]);$q->execute(['rw1',$files[2],$files[3]]);
ck(call2628('rt1','rt_rw_signer_status')['ready']===true,'Signer files available');
$form=['nama'=>'Fixture citizen','tempat_lahir'=>'Jakarta','tanggal_lahir'=>'2000-01-01','no_ktp_kk'=>'0000000000000000','agama'=>'Fixture','kewarganegaraan'=>'WNI','pendidikan'=>'Fixture','jenis_kelamin'=>'Laki-laki','status'=>'Fixture','pekerjaan'=>'Fixture','alamat'=>'Fixture','maksud_keperluan'=>'Fixture letter'];
$letter=call2628('citizen','rt_rw_submit',['form'=>$form,'rt'=>'99','rw'=>'99'])['id'];
$letterDetail=fn(string $u,int $i)=>call2628($u,'rt_rw_detail',[],['id'=>$i])['item'];
$rtDecide=fn(string $u,int $i)=>call2628($u,'rt_rw_decide',['id'=>$i,'decision'=>'approve','current_password'=>'fixture-password']);
ck($letterDetail('rt1',$letter)['rt']==='01','Letter uses trusted profile area');
foreach(['admin','office','asn1','lurah1','rw1','citizen'] as $u)ck($letterDetail($u,$letter)['id']===$letter,'Authorized letter monitor '.$u);
foreach(['citizen2','rt2','rw2','brt1','brw1'] as $u)deny2628(fn()=>$letterDetail($u,$letter));
foreach(['admin','office','asn1','lurah1','brt1','rw1','rt2'] as $u)deny2628(fn()=>$rtDecide($u,$letter));
ck($rtDecide('rt1',$letter)['status']==='menunggu_rw','RT approval');
deny2628(fn()=>$rtDecide('lurah1',$letter));
ck(count(call2628('lurah1','rt_rw_list')['items'])>=1,'Lurah monitors letters');
deny2628(fn()=>$rtDecide('rt1',$letter));
ck($rtDecide('rw1',$letter)['status']==='terverifikasi','RW only final approval');
ck($letterDetail('citizen',$letter)['pdf_ready']===true,'Both signature snapshots preserved');
deny2628(fn()=>$rtDecide('rw1',$letter));
if($legacy){
 ck(call2628('rt1','rt_rw_reaffirm',['id'=>2,'current_password'=>'fixture-password'])['status']==='menunggu_rw','Original RT confirms legacy pending letter');
 ck($rtDecide('rw1',2)['status']==='terverifikasi','Legacy pending letter can finish');
 ck($letterDetail('citizen',1)['pdf_ready']===false,'Legacy final archive never silently fabricated');
}
foreach([['asn1','civic_pdf',$id],['lurah1','civic_pdf',$lmk],['lurah1','rt_rw_pdf',$letter],['citizen','rt_rw_pdf',$letter]] as [$u,$action,$num]){
 $command=escapeshellarg(PHP_BINARY).' '.escapeshellarg(__FILE__).' pdf '.escapeshellarg($u).' '.escapeshellarg($action).' '.(int)$num;
 $pdf=shell_exec($command);ck(is_string($pdf)&&str_starts_with($pdf,'%PDF-')&&str_contains($pdf,'%%EOF'),'Actual PDF generation '.$action);
}
foreach($db->query("SELECT rt_signature_name,rt_stamp_name,rw_signature_name,rw_stamp_name FROM mobile_rt_rw_letters")->fetchAll(PDO::FETCH_ASSOC) as $row)
 foreach($row as $file)if($file&&basename($file)===$file)@unlink($directory.'/approved/'.$file);
foreach($files as $file)@unlink($directory.'/'.$file);
echo "PASS ".($legacy?'legacy':'fresh').": LPJ create/edit/review/return/PDF/role/area, RT/RW submit/detail/approve/PDF and legacy preservation.\n";
