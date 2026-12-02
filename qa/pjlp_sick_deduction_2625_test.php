<?php
declare(strict_types=1);
require __DIR__.'/../cpanel/mobile-api/pjlp_sick_2624.php';
if(getenv('CIKOKO_DB_TEST')!=='1')throw new RuntimeException('Synthetic DB only.');
$db=new PDO(getenv('CIKOKO_DB_DSN'),getenv('CIKOKO_DB_USER'),getenv('CIKOKO_DB_PASSWORD'),[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_EMULATE_PREPARES=>false]);
function ck_assert(bool $ok,string $message):void{if(!$ok)throw new RuntimeException($message);}
function ck_expect_block(callable $fn):void{try{$fn();}catch(DomainException $e){return;}throw new RuntimeException('Expected rejection.');}
foreach(explode(';',file_get_contents(__DIR__.'/../cpanel/mobile-api/migrate_pjlp_leave.sql')) as $sql)if(trim($sql)!=='')$db->exec($sql);
ck_sick_schema($db);
$db->exec("INSERT INTO pjlp_employees(user_id,id_phl,full_name,position_name,work_unit,hired_on,supervisor_user_id) VALUES('fixture-sick-2625','PHL-FIXTURE-2625','Synthetic 2625','PJLP','Fixture','2020-01-01','fixture-supervisor')");
$employee=(int)$db->lastInsertId();
$db->exec("INSERT INTO pjlp_leave_balances(employee_id,leave_year,allowance_days,adjustment_days,updated_by) VALUES($employee,2026,12,0,'fixture-admin')");
$db->exec("INSERT INTO pjlp_holidays(holiday_date,description) VALUES('2026-12-04','Fixture holiday')");
function ck_fixture(PDO $db,string $from,string $to,string $key):int{
 $q=$db->prepare("INSERT INTO pjlp_sick_letters_2624(user_id,employee_name,start_date,end_date,client_key,photo_sha,photo) VALUES('fixture-sick-2625','Synthetic',?,?,?,?,?)");
 $q->execute([$from,$to,str_repeat($key,32),hash('sha256','fixture'),'fixture']);
 return (int)$db->lastInsertId();
}
function ck_adj(PDO $db,int $id):int{return (int)$db->query("SELECT adjustment_days FROM pjlp_leave_balances WHERE employee_id=$id AND leave_year=2026")->fetchColumn();}
$id=ck_fixture($db,'2026-12-02','2026-12-06','b');
ck_assert(ck_adj($db,$employee)===0,'Pending changed balance');
ck_assert(ck_sick_verify($db,$id,'fixture-admin','','verified')===2,'Expected 2 workdays');
ck_assert(ck_adj($db,$employee)===-2,'Incorrect deduction');
ck_expect_block(fn()=>ck_sick_verify($db,$id,'fixture-admin','','verified'));
ck_assert(ck_adj($db,$employee)===-2,'Double deduction');
$overlap=ck_fixture($db,'2026-12-03','2026-12-03','c');
ck_expect_block(fn()=>ck_sick_verify($db,$overlap,'fixture-admin','','verified'));
ck_assert(ck_sick_verify($db,$overlap,'fixture-admin','Duplicate date','rejected')===0,'Reject deducted');
ck_assert(ck_adj($db,$employee)===-2,'Reject changed balance');
$long=ck_fixture($db,'2026-12-07','2026-12-31','d');
ck_expect_block(fn()=>ck_sick_verify($db,$long,'fixture-admin','','verified'));
ck_assert(ck_adj($db,$employee)===-2,'Insufficient balance changed balance');
ck_assert($db->query("SELECT status FROM pjlp_sick_letters_2624 WHERE id=$long")->fetchColumn()==='pending','Failed verification changed status');
$q=$db->prepare("INSERT INTO pjlp_leave_requests(employee_id,leave_year,start_date,end_date,requested_days,reason,leave_address,phone,status) VALUES(?,2026,'2026-12-08','2026-12-08',1,'Fixture','Fixture','000000000','pending_lurah')");
$q->execute([$employee]);
$clash=ck_fixture($db,'2026-12-08','2026-12-08','e');
ck_expect_block(fn()=>ck_sick_verify($db,$clash,'fixture-admin','','verified'));
ck_assert(ck_adj($db,$employee)===-2,'Overlapping leave changed balance');
ck_assert((int)$db->query("SELECT COUNT(*) FROM pjlp_sick_deductions_2625 WHERE employee_id=$employee")->fetchColumn()===1,'Ledger not unique');
echo "PJLP sick deduction transaction tests passed.\n";
