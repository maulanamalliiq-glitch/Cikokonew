<?php
declare(strict_types=1);
require __DIR__.'/../cpanel/mobile-api/pjlp_sick_2624.php';
function check_sick(bool $ok,string $message):void {if(!$ok)throw new RuntimeException($message);}
$owner=['user_role'=>'pjlp','user_id'=>'fixture-owner'];
$other=['user_role'=>'pjlp','user_id'=>'fixture-other'];
$admin=['user_role'=>'admin','user_id'=>'fixture-admin'];
check_sick(ck_sick_can_view($owner,$owner),'owner denied');
check_sick(!ck_sick_can_view($other,$owner),'other owner allowed');
check_sick(ck_sick_can_view($admin,$owner),'admin denied');
check_sick(!ck_sick_can_view(['user_role'=>'warga','user_id'=>'fixture-owner'],$owner),'public allowed');
check_sick(!ck_sick_can_view(['user_role'=>'lurah','user_id'=>'fixture-owner'],$owner),'unassigned role allowed');
check_sick(ck_sick_dates('2026-12-01','2026-12-03'),'valid dates rejected');
check_sick(!ck_sick_dates('2026-02-30','2026-03-01'),'invalid date accepted');
check_sick(!ck_sick_dates('2026-12-03','2026-12-01'),'reversed dates accepted');
$image=imagecreatetruecolor(320,240);
ob_start();imagepng($image);$raw=(string)ob_get_clean();imagedestroy($image);
$photo=ck_sick_photo($raw);
check_sick(getimagesizefromstring($photo)['mime']==='image/jpeg','not JPEG');
try{ck_sick_photo('<?php echo "fixture";');throw new RuntimeException('invalid accepted');}catch(InvalidArgumentException $e){}
if(getenv('CIKOKO_DB_TEST')==='1'){
  $db=new PDO(getenv('CIKOKO_DB_DSN'),getenv('CIKOKO_DB_USER'),getenv('CIKOKO_DB_PASSWORD'),[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_EMULATE_PREPARES=>false]);
  ck_sick_schema($db);
  ck_sick_schema($db);
  $q=$db->prepare('INSERT INTO pjlp_sick_letters_2624(user_id,employee_name,start_date,end_date,client_key,photo_sha,photo) VALUES(?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE id=LAST_INSERT_ID(id)');
  $values=['fixture-owner','Synthetic','2026-12-01','2026-12-03',str_repeat('a',32),hash('sha256',$photo),$photo];
  $q->execute($values);$id=(int)$db->lastInsertId();
  $q->execute($values);check_sick((int)$db->lastInsertId()===$id,'duplicate id mismatch');
  check_sick((int)$db->query('SELECT COUNT(*) FROM pjlp_sick_letters_2624')->fetchColumn()===1,'duplicate record');
  $q=$db->prepare("UPDATE pjlp_sick_letters_2624 SET status='verified',reviewed_by=?,reviewed_at=NOW() WHERE id=? AND status='pending'");
  $q->execute(['fixture-admin',$id]);check_sick($q->rowCount()===1,'review failed');
  $q->execute(['fixture-admin',$id]);check_sick($q->rowCount()===0,'review repeated');
  $q=$db->prepare('SELECT photo FROM pjlp_sick_letters_2624 WHERE id=? AND user_id=?');
  $q->execute([$id,'fixture-other']);check_sick($q->fetchColumn()===false,'other owner photo leak');
  $q->execute([$id,'fixture-owner']);check_sick(hash('sha256',$q->fetchColumn())===hash('sha256',$photo),'stored photo differs');
}
echo "PJLP sick letter regression passed.\n";
