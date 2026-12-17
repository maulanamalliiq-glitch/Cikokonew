<?php
declare(strict_types=1);
require __DIR__.'/../cpanel/mobile-api/civic-lpj-document.php';
$fixture=['kind'=>'lpj_rt','rt'=>'02','rw'=>'04','period'=>'2026-12','status'=>'menunggu_bendahara',
    'payload'=>['opening'=>0,'income'=>2500000,'total_expenses'=>2500000,'closing'=>0,'entries'=>[
        ['activity'=>'Honorarium petugas keamanan','amount'=>1000000,'notes'=>'Desember 2026'],
        ['activity'=>'Konsumsi pertemuan warga','amount'=>1500000,'notes'=>'Dua kegiatan'],
    ]]];
$pdf=cikoko_lpj_pdf($fixture,['chair'=>'Ketua Contoh','treasurer'=>'Bendahara Contoh']);
foreach (['/Count 2','002/04','DESEMBER','2.500.000','KETERANGAN','DRAF','Ketua Contoh'] as $needle) {
    if (!str_contains($pdf,$needle)) throw new RuntimeException("Missing LPJ field: $needle");
}
$fixture['kind']='lpj_rw';
$fixture['status']='selesai';
$fixture['payload']['entries']=array_fill(0,60,['activity'=>'Kegiatan warga sehari-hari','amount'=>10,'notes'=>str_repeat('Keterangan ',42)]);
$long=cikoko_lpj_pdf($fixture);
if (str_contains($long,'(DRAF)') || !str_contains($long,'RUKUN WARGA 04') ||
    substr_count($long,'Lanjutan rincian penggunaan uang')<1) throw new RuntimeException('Pagination or RW mismatch');
if (isset($argv[1])) file_put_contents($argv[1],$pdf);
echo "LPJ RT/RW: format, pagination and approval label passed.\n";
