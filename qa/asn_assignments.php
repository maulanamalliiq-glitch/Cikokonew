<?php
declare(strict_types=1);
require __DIR__.'/../cpanel/mobile-api/asn-assignment-core.php';
$fixture=[
    ['id'=>'a','active'=>true,'name'=>'Pemeriksa A','role'=>'asn'],
    ['id'=>'b','active'=>true,'name'=>'Pemeriksa B','role'=>'asn'],
    ['id'=>'c','active'=>true,'name'=>'Warga','role'=>'warga'],
    ['id'=>'d','active'=>false,'name'=>'ASN Nonaktif','role'=>'asn'],
];
function db_read(string $name): array {return $GLOBALS['fixture'];}
function verifyAsn(bool $condition,string $message): void {
    if (!$condition) throw new RuntimeException($message);
}
function expectDenied(callable $operation): void {
    try {$operation();} catch(DomainException $e){return;}
    throw new RuntimeException('Penetapan seharusnya ditolak.');
}
$db=new PDO('mysql:host=127.0.0.1;port=3306;dbname=cikoko_test','cikoko','cikoko',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
cikoko_asn_schema($db);
expectDenied(static fn()=>cikoko_asn_assign($db,'c','kasikesra'));
expectDenied(static fn()=>cikoko_asn_assign($db,'d','kasikesra'));
cikoko_asn_assign($db,'a','kasikesra');
cikoko_asn_assign($db,'b','staf_kesra');
expectDenied(static fn()=>cikoko_asn_assign($db,'b','kasikesra'));
verifyAsn(cikoko_asn_assignment($db,'b')==='staf_kesra','Penetapan staf hilang saat konflik.');
verifyAsn((cikoko_asn_holder($db,'kasikesra')['id']??null)==='a','Pengesah harus akun Kasikesra yang ditunjuk.');
cikoko_asn_assign($db,'a','');
cikoko_asn_assign($db,'b','kasikesra');
verifyAsn((cikoko_asn_holder($db,'kasikesra')['id']??null)==='b','Penggantian Kasikesra gagal.');
$fixture[1]['active']=false;
verifyAsn(cikoko_asn_holder($db,'kasikesra')===null,'Akun nonaktif masih terdaftar sebagai pengesah.');
echo "Penugasan ASN dan pemegang pengesahan Kasikesra lulus.\n";
