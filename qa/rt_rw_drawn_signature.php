<?php
declare(strict_types=1);
require __DIR__.'/../cpanel/mobile-api/rt-rw-drawn-signature.php';
require __DIR__.'/../cpanel/mobile-api/civic-lpj-document.php';

$image=imagecreatetruecolor(160,70);
imageline($image,5,45,150,12,imagecolorallocate($image,255,255,255));
ob_start();
imagejpeg($image);
$jpeg=ob_get_clean();
if(cikoko_rt_drawn_signature(base64_encode($jpeg))!==$jpeg ||
   cikoko_rt_drawn_signature('invalid')!==null ||
   cikoko_rt_drawn_signature(base64_encode(str_repeat('x',524289)))!==null){
    throw new RuntimeException('Validasi JPEG tanda tangan gagal.');
}
$document=['kind'=>'lpj_rt','period'=>'2026-12','rt'=>'01','rw'=>'02','payload'=>[]];
$pdf=cikoko_lpj_pdf($document,[],$jpeg);
if(!str_contains($pdf,'/ChairSign Do') || !str_contains($pdf,$jpeg) ||
   str_contains(cikoko_lpj_pdf($document),'/ChairSign')){
    throw new RuntimeException('Gambar Ketua pada PDF LPJ salah.');
}
echo "Validasi tanda tangan dan PDF LPJ lulus.\n";
