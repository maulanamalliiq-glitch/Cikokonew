<?php
declare(strict_types=1);
// Standalone regression test. Run from the repository root:
// php tests/pjlp_pdf_regression.php
// No production database or credentials are used.
require_once __DIR__.'/../cpanel/mobile-api/pjlp_leave_pdf.php';

function pjlp_valid_official(PDO $db,string $uid): ?array {
    return ['title'=>$uid==='lurah'?'Lurah':'Kasi Ekonomi dan Pembangunan','full_name'=>'Pejabat Uji','nip'=>'123'];
}
function pjlp_private_dir(string $kind):string { return sys_get_temp_dir(); }
function pjlp_fail(string $message,int $status):void { throw new RuntimeException($message,$status); }
function check(bool $condition,string $message):void {
    if(!$condition)throw new RuntimeException($message);
}

check(pjlp_pdf_safe('ééééé',5)==='ééééé','Text within character limit must remain intact');
check(pjlp_pdf_safe('éééééé',5)==='éé...','Long Unicode text must truncate by character');
$db=new PDO('sqlite::memory:');
$db->setAttribute(PDO::ATTR_ERRMODE,PDO::ERRMODE_EXCEPTION);
$db->exec('CREATE TABLE pjlp_leave_approvals(id INTEGER PRIMARY KEY,request_id INTEGER,stage TEXT,decision TEXT,reason TEXT)');
$db->exec('CREATE TABLE pjlp_officials(user_id TEXT,title TEXT)');
$db->exec("INSERT INTO pjlp_officials VALUES ('lurah','Lurah')");
$db->exec('CREATE TABLE pjlp_leave_balances(employee_id INTEGER,leave_year INTEGER,allowance_days INTEGER,adjustment_days INTEGER)');
$db->exec('CREATE TABLE pjlp_leave_requests(employee_id INTEGER,leave_year INTEGER,status TEXT,requested_days INTEGER)');
$db->exec('INSERT INTO pjlp_leave_balances VALUES (1,2026,12,0)');
$r=['id'=>1,'supervisor_user_id'=>'kasi','employee_id'=>1,'leave_year'=>2026,'hired_on'=>'2020-01-01','submitted_at'=>'2026-11-23','official_number'=>'','verified_at'=>'','full_name'=>'Pegawai Uji','id_phl'=>'1','position_name'=>'PJLP','work_unit'=>'Kelurahan Cikoko','reason'=>'Pengujian','requested_days'=>1,'start_date'=>'2026-11-24','end_date'=>'2026-11-24','leave_address'=>'Alamat Uji','phone'=>'000'];
set_error_handler(static function(int $severity,string $message,string $file,int $line):bool {
    if(!(error_reporting()&$severity))return false;
    throw new ErrorException($message,0,$severity,$file,$line);
});
$pdf=pjlp_pdf_build($db,$r,true);
restore_error_handler();
check(str_starts_with($pdf,'%PDF-1.4'),'Missing PDF header');
check(preg_match('/startxref\n(\d+)\n%%EOF/',$pdf,$m)===1,'Missing startxref');
$xref=(int)$m[1];
check(substr($pdf,$xref,4)==='xref','startxref must point to xref');
check(preg_match('/^xref\n0 7\n((?:[^\n]+\n){7})trailer\n<< \/Root 1 0 R \/Size 7 >>/',substr($pdf,$xref),$entries)===1,'Draft must have exactly six objects and the free entry');
$rows=explode("\n",trim($entries[1]));
for($i=1;$i<=6;$i++){
    $offset=(int)substr($rows[$i],0,10);
    check(substr($pdf,$offset,strlen("$i 0 obj"))==="$i 0 obj","Invalid xref entry $i");
}
check(!str_contains($pdf,'/Im1'),'Draft must not include a QR image');
echo "PJLP PDF draft regression passed\n";
