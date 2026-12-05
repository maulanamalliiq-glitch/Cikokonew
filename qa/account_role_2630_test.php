<?php
declare(strict_types=1);
require __DIR__.'/../cpanel/mobile-api/account_role_2630.php';
function ck(bool $ok,string $msg):void{if(!$ok)throw new RuntimeException($msg);}
function denied(callable $f,int $status):void{try{$f();}catch(DomainException $e){ck($e->getCode()===$status,'Unexpected denial: '.$e->getMessage());return;}throw new RuntimeException('Expected rejection');}
class RoleResponse extends RuntimeException{public function __construct(public array $data,public int $status){parent::__construct('response');}}
function mobile_json(array $a,int $code=200):void{throw new RoleResponse($a,$code);}
function mobile_error(string $s,int $code=400):void{mobile_json(['ok'=>false,'error'=>$s],$code);}
function data_path(string $name):string{return $GLOBALS['fixturePath'];}
function portal_roles():array{return ['warga'=>'Warga','rt'=>'RT','rw'=>'RW','bendahara_rt'=>'Bendahara RT','bendahara_rw'=>'Bendahara RW','asn'=>'ASN','pppk'=>'PPPK','pjlp'=>'PJLP','ppsu'=>'PPSU','jumantik_rt'=>'Jumantik RT','jumantik_rw'=>'Jumantik RW','admin_kelurahan'=>'Admin Kelurahan'];}
$catalog=portal_roles();
$base=['id'=>'fixture-warga','name'=>'Fixture','username'=>'fixture','password_hash'=>'fixture-hash','email'=>'fixture@example.invalid','active'=>true,'role'=>'warga','rt'=>'01','rw'=>'02','other_data'=>['retain'=>true]];
$users=[$base,['id'=>'other-rt','role'=>'rt','rt'=>'02','rw'=>'02','active'=>true]];
$body=['id'=>'fixture-warga','expected_role'=>'warga','role'=>'bendahara_rt'];
$result=ck2630_role_change($users,$body,$catalog,'admin');
$new=$result['users'][0];
ck($new['role']==='bendahara_rt'&&$new['department']==='Bendahara RT','Role and label updated');
foreach(['id','name','username','password_hash','email','active','rt','rw','other_data'] as $key)ck($new[$key]===$base[$key],'Unchanged '.$key);
ck($result['users'][1]===$users[1]&&$new['role_history'][0]['from']==='warga','Other account and audit preserved');
denied(fn()=>ck2630_role_change($users,$body,$catalog,'asn'),403);
denied(fn()=>ck2630_role_change($users,array_replace($body,['role'=>'admin']),$catalog,'admin'),422);
denied(fn()=>ck2630_role_change($users,array_replace($body,['expected_role'=>'asn']),$catalog,'admin'),409);
denied(fn()=>ck2630_role_change($users,array_replace($body,['role'=>'rt','rt'=>'02']),$catalog,'admin'),409);
denied(fn()=>ck2630_role_change($users,array_replace($body,['rw'=>'']),$catalog,'admin'),422);
denied(fn()=>ck2630_role_change($users,array_replace($body,['role'=>'jumantik_rt']),$catalog,'admin'),422);
$fixturePath=tempnam(sys_get_temp_dir(),'ckrole');file_put_contents($fixturePath,json_encode($users));
$db=new PDO('sqlite::memory:',null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
foreach(['mobile_tokens','mobile_devices','mobile_password_otps'] as $table){$db->exec("CREATE TABLE $table(user_id TEXT)");$db->exec("INSERT INTO $table VALUES('fixture-warga'),('other-rt')");}
try{
 try{ck2630_role_dispatch($db,$body,['user_id'=>'admin','user_role'=>'admin']);}catch(RoleResponse $r){ck($r->data['ok']===true&&$r->data['login_required']===true,'Successful persisted response');}
 $saved=json_decode(file_get_contents($fixturePath),true);
 ck($saved[0]['role']==='bendahara_rt'&&$saved[0]['password_hash']===$base['password_hash'],'Stored role and original credentials');
 foreach(['mobile_tokens','mobile_devices','mobile_password_otps'] as $t)ck($db->query("SELECT user_id FROM $t")->fetchColumn()==='other-rt'&&(int)$db->query("SELECT COUNT(*) FROM $t")->fetchColumn()===1,'Only target sessions revoked');
 $before=file_get_contents($fixturePath);
 try{ck2630_role_dispatch($db,$body,['user_id'=>'admin','user_role'=>'admin']);}catch(RoleResponse $r){ck($r->status===409,'Stale change denied');}
 ck(file_get_contents($fixturePath)===$before,'Stale submission preserves data');
 $db->exec('DROP TABLE mobile_devices');
 try{ck2630_role_dispatch($db,array_replace($body,['expected_role'=>'bendahara_rt','role'=>'warga']),['user_id'=>'admin','user_role'=>'admin']);}catch(RoleResponse $r){ck($r->status===503,'Database failure denied');}
 ck(file_get_contents($fixturePath)===$before,'Failed revocation preserves original data');
}finally{unlink($fixturePath);}
require __DIR__.'/../cpanel/site-v3/modules/portal-gateway.php';
ck(isset(ck_portal_actions()['accounts_role_update']['POST'])&&!isset(ck_portal_actions()['accounts_role_update']['GET']),'Gateway POST only');
echo "Account role conversion, identity retention, stale/territory/admin guards and session revocation passed.\n";
