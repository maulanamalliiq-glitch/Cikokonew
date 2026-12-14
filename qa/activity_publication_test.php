<?php
declare(strict_types=1);
require_once __DIR__.'/../cpanel/mobile-api/governance_review.php';
require_once __DIR__.'/../cpanel/mobile-api/activity_publications.php';

function mobile_text(string $value,int $limit): string {return substr(trim($value),0,$limit);}
function mobile_error(string $message,int $status): never {throw new RuntimeException($message,$status);}
function mobile_emit(string $category,string $title,string $message,string $audience,?string $recipient): void {
    $GLOBALS['activity_notices'][]=[$audience,$recipient];
}
function expect_activity(bool $condition,string $message): void {
    if(!$condition)throw new RuntimeException($message);
}

$db=new PDO('sqlite::memory:',null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$db->exec('CREATE TABLE mobile_reports (id INTEGER PRIMARY KEY,user_id TEXT,kind TEXT,
    status TEXT,created_at TEXT,notes TEXT,photo_name TEXT,address TEXT,phone TEXT)');
$db->exec('CREATE TABLE mobile_ppsu_reports (id INTEGER PRIMARY KEY,user_id TEXT,created_at TEXT,activity TEXT)');
$db->exec("INSERT INTO mobile_reports VALUES
  (1,'warga-1','kerja_bakti','masuk','2026-12-14','Keterangan internal','photo.jpg','Alamat rahasia','0812'),
  (2,'warga-2','jumantik','selesai','2026-12-14','Laporan lama',NULL,'','')");
$db->exec("INSERT INTO mobile_ppsu_reports VALUES(1,'ppsu-1','2026-12-14','Keterangan PPSU')");
$admin=['user_role'=>'admin','user_id'=>'admin'];
$publish=['source'=>'report','id'=>1,'decision'=>'publish','title'=>'Kerja bakti','summary'=>'Pembersihan saluran bersama.'];

expect_activity(ck_activity_public($db,'')===[],'Pending and previously reviewed reports must not be auto-published');
$mine=ck_activity_list($db,'','warga-1');
expect_activity(count($mine)===1 && $mine[0]['category']==='kerja_bakti','Owner and kind filter must work');
expect_activity(!array_key_exists('report_text',$mine[0]),'Owner list should not include internal review fields');
try{
    ck_activity_decide($db,['user_role'=>'warga','user_id'=>'warga-1'],$publish);
    throw new LogicException('Resident must not publish');
}catch(RuntimeException $error){expect_activity($error->getCode()===403,'Only Admin Utama can publish');}
ck_activity_decide($db,$admin,$publish);
$items=ck_activity_public($db,'kerja_bakti');
expect_activity(count($items)===1,'Approved item was not visible in its category');
expect_activity(array_keys($items[0])===['category','title','summary','published_at'],'Public projection leaked fields');
expect_activity(ck_activity_public($db,'jumantik')===[],'Published report leaked into a different category');
expect_activity(ck_activity_public($db,'',1)===[],'Public pagination ignored its offset');
expect_activity($GLOBALS['activity_notices']===[['personal','warga-1']],'Notification must go only to the submitter');
ck_activity_decide($db,$admin,['source'=>'ppsu','id'=>1,'decision'=>'publish','title'=>'Kegiatan PPSU','summary'=>'Saluran dibersihkan.']);
expect_activity(count(ck_activity_public($db,'ppsu'))===1,'Separate PPSU reports must be publishable');
ck_activity_decide($db,$admin,['source'=>'report','id'=>1,'decision'=>'reject','reason'=>'Mohon periksa lokasi.']);
expect_activity(ck_activity_public($db,'kerja_bakti')===[],'Rejected item must disappear from public view');
ck_activity_decide($db,$admin,['source'=>'ppsu','id'=>1,'decision'=>'withdraw']);
expect_activity(ck_activity_public($db,'')===[],'Withdrawn item must disappear from public view');
echo "PASS: activity publication, authorization, separate PPSU, pagination, privacy, and personal notification.\n";
