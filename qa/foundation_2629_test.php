<?php
declare(strict_types=1);
require __DIR__.'/../cpanel/mobile-api/foundation_2629.php';
require __DIR__.'/../cpanel/site-v3/modules/portal-gateway.php';
function ck2629(bool $v,string $m):void{if(!$v)throw new RuntimeException($m);}
$routes=ck_portal_actions();
foreach(['foundation_status','pjlp_preview','rt_rw_detail','civic_detail'] as $a)
 ck2629(isset($routes[$a]['GET'])&&!isset($routes[$a]['POST']),'GET whitelist '.$a);
foreach(['pjlp_cancel','pjlp_review','civic_edit','civic_review','rt_rw_decide'] as $a)
 ck2629(isset($routes[$a]['POST'])&&!isset($routes[$a]['GET']),'POST whitelist '.$a);
$index=file_get_contents(__DIR__.'/../cpanel/mobile-api/index.php');
ck2629(str_contains($index,"if(\$u['user_role']!=='admin')mobile_error('Khusus Admin Utama.',403)")&&str_contains($index,'cikoko_foundation_inventory($db)'),'Diagnostics restricted to Admin Utama');
$js=file_get_contents(__DIR__.'/../cpanel/assets/js/cikoko-portal.js');
ck2629(str_contains($js,"detail.review_stage==='supervisor'")&&str_contains($js,"detail.review_stage==='lurah'")&&str_contains($js,"confirm:'TIDAK_CUTI'"),'Portal decisions use authoritative stages and confirmation');
ck2629(str_contains($js,'generation!==loadGeneration')&&str_contains($js,"method==='POST'&&data.ok!==true"),'Reject stale and ambiguous writes');
ck2629(count(cikoko_foundation_contracts())>=15,'Core inventory covers all major groups');
if(getenv('CIKOKO_DB_TEST')==='1'){
 $db=new PDO(getenv('CIKOKO_DB_DSN'),getenv('CIKOKO_DB_USER'),getenv('CIKOKO_DB_PASSWORD'),[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
 ck2629($db->query('SELECT DATABASE()')->fetchColumn()==='cikoko_test','Isolated database only');
 $db->exec('DROP TABLE IF EXISTS mobile_tokens');
 $db->exec('CREATE TABLE mobile_tokens(id BIGINT NOT NULL,token_hash CHAR(64),user_id VARCHAR(80),username VARCHAR(100),user_role VARCHAR(40),expires_at DATETIME) ENGINE=InnoDB');
 $db->exec("INSERT INTO mobile_tokens VALUES(0,REPEAT('a',64),'synthetic','fixture','warga',NOW()),(0,REPEAT('b',64),'synthetic','fixture','warga',NOW())");
 $report=cikoko_foundation_inventory($db);
 $session=array_values(array_filter($report['items'],fn($x)=>$x['module']==='akun_sesi'))[0];
 $states=array_column($session['issues'],'state');
 ck2629(in_array('check_unique_key',$states,true)&&in_array('check_primary_auto_increment',$states,true),'Detect legacy missing session keys');
 ck2629((int)$db->query('SELECT COUNT(*) FROM mobile_tokens')->fetchColumn()===2,'No data modified');
 ck2629(!str_contains(json_encode($report),str_repeat('a',64))&&!str_contains(json_encode($report),'synthetic'),'No user/token data exposed');
 $db->exec('DROP TABLE mobile_tokens');
}
echo "Foundation diagnostics, gateway and API guards passed.\n";
