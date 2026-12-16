<?php
declare(strict_types=1);
require __DIR__.'/../cpanel/mobile-api/jumantik-weekly-core.php';
require __DIR__.'/../cpanel/mobile-api/jumantik-weekly-pdf.php';
function verify(bool $ok,string $name):void { if(!$ok)throw new RuntimeException($name); echo "PASS $name\n"; }
foreach (['lurah','asn','pejabat'] as $role) verify(ckjw_can_monitor($role),'read-only monitor '.$role);
verify(!ckjw_can_monitor('warga')&&!ckjw_can_monitor('jumantik_rt'),'no extra monitoring roles');
$empty=array_fill(0,7,[0,0]);
$sample=$empty;
$sample[0]=[50,4];$sample[3]=[3,1];
verify(ckjw_counts($sample)===$sample,'seven settings and valid counts');
foreach ([[49,0],[50,51]] as $invalid) {
    $counts=$empty;$counts[0]=$invalid;
    try { ckjw_counts($counts); throw new RuntimeException('Invalid counts accepted'); }
    catch (DomainException) {}
}
verify(true,'minimum 50 and positive count bounded');
[$m,$s,$date]=ckjw_range('2026-07-02');
verify($m==='2026-06-29'&&$s==='2026-07-05'&&$date->format('j')==='2','Jakarta week across month boundary');
verify(ckjw_case_scope(false,['role'=>'jumantik_rt','uid'=>'rt01','rw'=>1,'rt'=>1])[1]===['rt01',1,1],'DBD RT scope');
verify(ckjw_case_scope(false,['role'=>'jumantik_rw','rw'=>2])[1]===[2],'DBD coordinator scope');
$pdf=ckjw_pdf([
    ['rt'=>1,'officer'=>'Petugas Contoh 1','counts'=>$sample],
    ['rt'=>2,'officer'=>'Petugas Contoh 2','counts'=>ckjw_counts([[55,0],[3,0],[0,0],[2,0],[2,0],[2,0],[2,0]])],
],1,$date,'Koordinator Contoh',null);
verify(str_starts_with($pdf,'%PDF-1.4')&&str_contains($pdf,'(95,80%)'),'weighted ABJ in landscape PDF');
verify(str_contains($pdf,'(0) Tj'),'zero counts remain visible');
file_put_contents($argv[1],$pdf);
