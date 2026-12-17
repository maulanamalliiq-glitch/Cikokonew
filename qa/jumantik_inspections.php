<?php
declare(strict_types=1);
require __DIR__.'/../cpanel/mobile-api/jumantik-weekly-core.php';
require __DIR__.'/../cpanel/mobile-api/jumantik-weekly-pdf.php';
$totals=ckjw_inspection_totals([
    ['setting_id'=>0,'inspected'=>1,'positive'=>1],
    ['setting_id'=>0,'inspected'=>1,'positive'=>0],
    ['setting_id'=>1,'inspected'=>0,'positive'=>0],
    ['setting_id'=>6,'inspected'=>1,'positive'=>1],
]);
if ($totals[0]!==[2,1] || $totals[1]!==[0,0] || $totals[6]!==[1,1]) {
    throw new RuntimeException('Rekap tatanan salah.');
}
$pdf=ckjw_pdf([['rt'=>1,'officer'=>'RT 01','counts'=>$totals]],1,new DateTimeImmutable('2026-12-17'),'Koordinator',null,'Kasipem Uji');
if (!str_contains($pdf,'Terverifikasi ASN Kasipem') || !str_contains($pdf,'Kasipem Uji')) {
    throw new RuntimeException('Keterangan Kasipem tidak ditampilkan pada PDF.');
}
echo "Agregasi Jumantik dan PDF Kasipem lulus.\n";
