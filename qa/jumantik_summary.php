<?php
declare(strict_types=1);
require __DIR__.'/../cpanel/mobile-api/jumantik-public-summary.php';
$db=new PDO('mysql:host=127.0.0.1;port=3306;dbname=jumantik_test','jumantik','jumantik',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$month=gmdate('Y-m',time()-86400*32);
[$start,$end]=ckj_summary_period($month);
$db->exec('CREATE TABLE mobile_reports (created_at DATE, kind VARCHAR(30))');
$db->exec('CREATE TABLE mobile_jumantik_mandiri_2607 (created_at DATE)');
$db->exec('CREATE TABLE mobile_civic_lpj (created_at DATE)');
$db->exec('CREATE TABLE pppk_monthly_reports (created_at DATE)');
foreach (['mobile_jumantik_mandiri_2607','mobile_civic_lpj','pppk_monthly_reports'] as $table) {
    $db->prepare("INSERT INTO $table VALUES (?)")->execute([$start]);
}
$db->prepare("INSERT INTO mobile_reports VALUES (?,'jumantik'),(?,'kerja_bakti'),(?,'jumantik')")->execute([$start,$start,$end]);
$db->prepare('INSERT INTO ckjw_inspections VALUES (1,?,1,UNHEX(SHA2("A",256)),"A",?,0,1,1),(1,?,1,UNHEX(SHA2("B",256)),"B",?,0,1,0)')
   ->execute([$start,$start,$start,$start]);
$db->prepare('INSERT INTO ckjw_dbd(uid,rw,rt,patient,address,age,image,submitted_at) VALUES ("fixture",1,1,"dummy","dummy",20,"",?)')->execute([$start]);
$summary=ckj_public_summary($db,$month);
$expected=['month'=>$month,'total'=>8,'jumantik'=>4,'dbd'=>1,'other'=>3,'checked'=>2,'abj'=>50.0];
if ($summary!==$expected) throw new RuntimeException('Total atau periode salah: '.json_encode($summary));
echo "Ringkasan Jumantik lulus.\n";
