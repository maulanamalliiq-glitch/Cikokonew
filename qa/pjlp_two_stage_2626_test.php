<?php
declare(strict_types=1);
if(getenv('CIKOKO_DB_TEST')!=='1')throw new RuntimeException('Synthetic DB only.');
require __DIR__.'/../cpanel/mobile-api/pjlp_leave.php';
$db=new PDO(getenv('CIKOKO_DB_DSN'),getenv('CIKOKO_DB_USER'),getenv('CIKOKO_DB_PASSWORD'),[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_EMULATE_PREPARES=>false,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
class FixtureResult extends RuntimeException{public function __construct(public array $data){parent::__construct('API response');}}
function mobile_json(array $a,int $code=200):void{throw new FixtureResult($a);}
function mobile_error(string $m,int $c=400):void{throw new DomainException($m,$c);}
function mobile_auth():array{return $GLOBALS['actor'];}
function mobile_db():PDO{return $GLOBALS['db'];}
function mobile_body():array{return $GLOBALS['body'];}
function mobile_text($s,int $max=1000):string{return substr(trim((string)$s),0,$max);}
function db_read(string $key):array{return $key==='portal_users'?$GLOBALS['accounts']:[];}
function check2626(bool $v,string $msg):void{if(!$v)throw new RuntimeException($msg);}
function invoke2626(string $uid,string $role,string $action,array $body=[],string $method='POST'):array{
 $GLOBALS['actor']=['user_id'=>$uid,'user_role'=>$role];$GLOBALS['body']=$body;
 try{pjlp_mobile_dispatch($action,$method);}catch(FixtureResult $r){return $r->data;}
 throw new RuntimeException('Missing result');
}
function blocked2626(callable $fn,int $code=403):void{
 try{$fn();}catch(DomainException $e){check2626($e->getCode()===$code,'Unexpected rejection '.$e->getCode());return;}
 throw new RuntimeException('Expected rejection');
}
$accounts=[
 ['id'=>'fixture-ekbang-2626','role'=>'asn','active'=>true],
 ['id'=>'fixture-lurah-2626','role'=>'lurah','active'=>true],
 ['id'=>'fixture-asn-2626','role'=>'asn','active'=>true],
 ['id'=>'fixture-employee-2626','role'=>'pjlp','active'=>true]
];
foreach(explode(';',file_get_contents(__DIR__.'/../cpanel/mobile-api/migrate_pjlp_leave.sql')) as $sql)if(trim($sql)!=='')$db->exec($sql);
$db->exec("CREATE TABLE IF NOT EXISTS mobile_events(id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,category VARCHAR(40),title VARCHAR(240),message TEXT,audience VARCHAR(20),recipient VARCHAR(80)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$qr='fixture-2626.png';$dir=pjlp_private_dir('qr');$im=imagecreatetruecolor(360,360);imagefill($im,0,0,imagecolorallocate($im,255,255,255));imagepng($im,$dir.'/'.$qr);imagedestroy($im);
$q=$db->prepare("INSERT INTO pjlp_officials(user_id,full_name,title,nip,qr_file) VALUES(?,?,?,?,?)");
$q->execute(['fixture-ekbang-2626','Ekbang fixture','Kasi Ekonomi dan Pembangunan','111',$qr]);$q->execute(['fixture-lurah-2626','Lurah fixture','Lurah','222',$qr]);
$db->exec("INSERT INTO pjlp_employees(user_id,id_phl,full_name,position_name,work_unit,hired_on,supervisor_user_id) VALUES('fixture-employee-2626','FIXTURE-2626','Pegawai fixture','PJLP','Fixture','2020-01-01','fixture-asn-2626')");
$employee=(int)$db->lastInsertId();$db->exec("INSERT INTO pjlp_leave_balances(employee_id,leave_year,allowance_days,updated_by) VALUES($employee,2031,12,'fixture-admin')");
$route=pjlp_route_officials($db);check2626($route['ekbang']['user_id']==='fixture-ekbang-2626','Select official rather than outdated supervisor assignment');
$apply=invoke2626('fixture-employee-2626','pjlp','pjlp_apply',['start_date'=>'2031-01-06','end_date'=>'2031-01-06','reason'=>'Fixture leave','leave_address'=>'Fixture','phone'=>'08123456789']);
$id=(int)$apply['id'];$read=fn()=>pjlp_request($db,$id);
check2626($read()['status']==='pending_supervisor','First step');
$events=fn(string $uid)=>(int)$db->query("SELECT COUNT(*) FROM mobile_events WHERE recipient=".$db->quote($uid)." AND category='leave'")->fetchColumn();
check2626($events('fixture-ekbang-2626')===1&&$events('fixture-lurah-2626')===0,'First notification only Ekbang');
$decision=['request_id'=>$id,'decision'=>'approve','reason'=>''];
blocked2626(fn()=>invoke2626('fixture-lurah-2626','lurah','pjlp_review',$decision));
blocked2626(fn()=>invoke2626('fixture-asn-2626','asn','pjlp_review',$decision));
blocked2626(fn()=>invoke2626('admin','admin','pjlp_review',$decision));
$ek=invoke2626('fixture-ekbang-2626','asn','pjlp_list',[],'GET');
check2626($ek['items'][0]['review_stage']==='supervisor','Ekbang gets decision');
$lr=invoke2626('fixture-lurah-2626','lurah','pjlp_list',[],'GET');
check2626($lr['items'][0]['review_stage']==='','Lurah cannot decide yet');
invoke2626('fixture-ekbang-2626','asn','pjlp_review',$decision);
$r=$read();check2626($r['status']==='pending_lurah'&&empty($r['official_number'])&&empty($r['pdf_sha256']),'No final PDF after first approval');
check2626($events('fixture-lurah-2626')===1,'Lurah notified after Ekbang');
blocked2626(fn()=>invoke2626('fixture-ekbang-2626','asn','pjlp_review',$decision));
invoke2626('fixture-lurah-2626','lurah','pjlp_review',$decision);
$r=$read();check2626($r['status']==='approved'&&!empty($r['official_number'])&&!empty($r['pdf_sha256']),'Final issuance');
$file=pjlp_private_dir('letters').'/'.$id.'.pdf';
check2626(is_file($file)&&hash_file('sha256',$file)===$r['pdf_sha256'],'Persisted PDF hash');
check2626(str_contains(file_get_contents($file),'Keputusan Kasi: disetujui'),'Actual Kasi decision printed');
check2626($events('fixture-employee-2626')===2,'Employee gets both status notices');
blocked2626(fn()=>invoke2626('fixture-lurah-2626','lurah','pjlp_review',$decision));
$q=$db->prepare("INSERT INTO pjlp_leave_requests(employee_id,leave_year,start_date,end_date,requested_days,reason,leave_address,phone,status) VALUES(?,2031,'2031-01-07','2031-01-07',1,'Legacy','Fixture','08123456789','pending_lurah')");$q->execute([$employee]);$old=(int)$db->lastInsertId();
check2626(pjlp_route_status($db,pjlp_request($db,$old),$route)==='pending_supervisor','Legacy pending Lurah requires Ekbang');
blocked2626(fn()=>invoke2626('fixture-lurah-2626','lurah','pjlp_review',['request_id'=>$old,'decision'=>'approve']));
invoke2626('fixture-ekbang-2626','asn','pjlp_review',['request_id'=>$old,'decision'=>'reject','reason'=>'Fixture rejection']);
check2626(pjlp_request($db,$old)['status']==='rejected','Rejection stops flow');
check2626($events('fixture-lurah-2626')===1,'Rejected at Ekbang never notifies Lurah');
// Refund an approved leave without mutating the annual allowance, sick adjustment,
// number or immutable issued PDF. Dates become available again.
$before=$read();$hash=$before['pdf_sha256'];
$db->exec("UPDATE pjlp_leave_balances SET adjustment_days=-2 WHERE employee_id=$employee AND leave_year=2031");
$remaining=fn()=>(int)$db->query("SELECT b.allowance_days+b.adjustment_days-COALESCE((SELECT SUM(r.requested_days) FROM pjlp_leave_requests r WHERE r.employee_id=b.employee_id AND r.leave_year=b.leave_year AND r.status IN ('approved','pending_admin','pending_supervisor','pending_lurah')),0) FROM pjlp_leave_balances b WHERE b.employee_id=$employee AND b.leave_year=2031")->fetchColumn();
check2626($remaining()===9,'Original approved day reserved');
$cancel=['request_id'=>$id,'reason'=>'Fixture employee worked instead','expected_days'=>1,'confirm'=>'TIDAK_CUTI'];
blocked2626(fn()=>invoke2626('fixture-employee-2626','pjlp','pjlp_cancel',$cancel));
blocked2626(fn()=>invoke2626('fixture-lurah-2626','lurah','pjlp_cancel',$cancel));
blocked2626(fn()=>invoke2626('admin','admin','pjlp_cancel',array_merge($cancel,['expected_days'=>2])),409);
blocked2626(fn()=>invoke2626('admin','admin','pjlp_cancel',array_merge($cancel,['confirm'=>''])),422);
// Earlier fixture rejection also sends a status notification to this employee.
$noticeCountBefore=$events('fixture-employee-2626');
check2626($noticeCountBefore===3,'Two approvals and one earlier rejection notified');
$refundNotices=fn()=>(int)$db->query("SELECT COUNT(*) FROM mobile_events WHERE recipient='fixture-employee-2626' AND category='leave' AND audience='personal' AND title='Cuti PJLP dibatalkan'")->fetchColumn();
check2626($refundNotices()===0,'Rejected/unauthorized cancellation must not create refund notices');
$refund=invoke2626('admin','admin','pjlp_cancel',$cancel);
check2626($refund['returned_days']===1&&$refund['leave_year']===2031,'Correct original day/year returned');
check2626($remaining()===10,'Exactly one day restored');
$after=$read();
check2626($after['official_number']===$before['official_number']&&$after['pdf_sha256']===$hash&&hash_file('sha256',$file)===$hash,'Issued PDF archive and number preserved');
check2626((int)$db->query("SELECT COUNT(*) FROM pjlp_leave_approvals WHERE request_id=$id")->fetchColumn()===2,'Approval history preserved');
check2626($events('fixture-employee-2626')===$noticeCountBefore+1,'Employee receives exactly one additional refund notification');
check2626($refundNotices()===1,'Exactly one personal cancellation event');
$notice=$db->query("SELECT message FROM mobile_events WHERE recipient='fixture-employee-2626' AND category='leave' AND audience='personal' AND title='Cuti PJLP dibatalkan'")->fetchColumn();
check2626(is_string($notice)&&str_contains($notice,'Pengajuan nomor '.$id.' ')&&str_contains($notice,'Saldo 1 hari tahun 2031 telah dikembalikan.'),'Refund notice identifies correct request, days and year');
blocked2626(fn()=>invoke2626('admin','admin','pjlp_cancel',$cancel),409);
check2626($remaining()===10,'No double refund');
check2626($refundNotices()===1&&$events('fixture-employee-2626')===$noticeCountBefore+1,'Duplicate cancellation must not send another notification');
$history=invoke2626('fixture-employee-2626','pjlp','pjlp_list',[],'GET');
$cancelled=array_values(array_filter($history['items'],fn($r)=>(int)$r['id']===$id))[0];
check2626($cancelled['status']==='cancelled'&&$cancelled['returned_days']===1&&$cancelled['can_cancel']===false,'Cancellation visible to employee');
$_GET=['id'=>$id];blocked2626(fn()=>invoke2626('fixture-employee-2626','pjlp','pjlp_pdf',[],'GET'),409);
$_GET=['from'=>'2031-01-06','to'=>'2031-01-06'];
$calendar=invoke2626('fixture-employee-2626','pjlp','pjlp_calendar',[],'GET');
check2626($calendar['blocked_dates']===[],'Unused leave date released');
unset($_GET);
echo "Unused leave cancellation, exact refund, duplicate protection and archive tests passed.\n";
unlink($file);unlink($dir.'/'.$qr);
echo "Two-stage PJLP approval, recipient, authorization and PDF tests passed.\n";
