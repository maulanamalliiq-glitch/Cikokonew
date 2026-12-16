<?php
declare(strict_types=1);

require __DIR__.'/../cpanel/mobile-api/account_role_2630.php';

function db_read(string $name): array {
    return $GLOBALS['fixtureAccounts'];
}

function verify(bool $condition, string $message): void {
    if (!$condition) throw new RuntimeException($message);
}

$db = new PDO('mysql:host=127.0.0.1;port=3306;dbname=jumantik_test', 'jumantik', 'jumantik');
ckjw_schema($db);
$fixtureAccounts = [
    ['id'=>'a','active'=>true,'name'=>'Koordinator Awal','role'=>'jumantik_rw'],
    ['id'=>'b','active'=>true,'name'=>'Petugas Baru','role'=>'warga'],
    ['id'=>'r','active'=>true,'name'=>'Petugas RT','role'=>'jumantik_rt'],
];

ckjw_set_assignment($db, 'r', ckjw_account_area('jumantik_rt', '02', '01'));
verify(ckjw_assignment($db,'r')['rw']===1 && ckjw_coordinator($db,1)===null, 'RT bisa ditetapkan sebelum koordinator');
ckjw_set_assignment($db, 'a', ckjw_account_area('jumantik_rw', '', '01'));
verify(ckjw_coordinator($db,1)['name']==='Koordinator Awal', 'Nama berasal dari akun');
$result=ck2630_role_change($fixtureAccounts,['id'=>'b','expected_role'=>'warga','role'=>'jumantik_rw','rw'=>'01'],['jumantik_rw'=>'Kordinator JRW'],'admin');
$fixtureAccounts=$result['users'];
ckjw_set_assignment($db, 'b', $result['area']);
verify(ckjw_coordinator($db,1)['uid']==='b' && ckjw_assignment($db,'a')===null, 'Satu koordinator per RW');
verify(ckjw_assignment($db,'r')['rt']===2, 'Penetapan RT tetap ada setelah penggantian koordinator');
ckjw_set_assignment($db, 'b', ckjw_account_area('jumantik_rw', '', '02'));
verify(ckjw_coordinator($db,1)===null && ckjw_coordinator($db,2)['uid']==='b', 'Pindah RW mengosongkan RW lama');
try {
    ckjw_account_area('jumantik_rw','','06');
    throw new RuntimeException('RW 06 harus ditolak');
} catch (DomainException $error) {
    verify($error->getCode()===422, 'Validasi RW');
}
echo "Penetapan Jumantik lulus.\n";
