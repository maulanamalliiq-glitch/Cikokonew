<?php
declare(strict_types=1);
require_once __DIR__.'/pdf_native.php';
require_once __DIR__.'/rt-rw-aa04-stamp.php';

// Read only the authenticated chair's registered pair. No paths from the client.
function ck_lpj_ink(string $name,string $label):array {
    if ($name==='' || basename($name)!==$name || !preg_match('/^[A-Za-z0-9_-]+\.(png|webp|jpg|jpeg)$/iD',$name))
        mobile_error('Daftarkan ulang '.$label.' di menu Surat RT/RW.',422);
    $file=__DIR__.'/private/'.$name;
    if(is_link($file)||!is_file($file)||!is_readable($file))
        mobile_error('Berkas '.$label.' tidak terbaca. Perbarui di menu Surat RT/RW.',422);
    $ink=cikoko_aa04_stamp(cikoko_pdf_image($file));
    if(!$ink)mobile_error('Tinta '.$label.' tidak terbaca. Gunakan foto jelas dengan kertas putih.',422);
    return $ink;
}
function ck_lpj_layer(array $ink,int $maxW,int $maxH):GdImage {
    $w=$ink['width']; $h=$ink['height'];
    $rgb=gzuncompress($ink['pixels']); $mask=gzuncompress($ink['alpha']);
    $source=imagecreatetruecolor($w,$h);
    for($y=0,$n=0;$y<$h;$y++){
        for($x=0;$x<$w;$x++,$n++){
            $a=ord($mask[$n]); $color=0;
            for($k=0;$k<3;$k++){
                $v=ord($rgb[3*$n+$k]);
                $color=($color<<8)|(255-(int)round((255-$v)*$a/255));
            }
            imagesetpixel($source,$x,$y,$color);
        }
    }
    $scale=min($maxW/$w,$maxH/$h);
    $tw=max(1,(int)round($w*$scale));$th=max(1,(int)round($h*$scale));
    $target=imagecreatetruecolor($tw,$th);
    imagecopyresampled($target,$source,0,0,0,0,$tw,$th,$w,$h);
    return $target;
}
function ck_lpj_compose(array $signature,array $stamp):string {
    $out=imagecreatetruecolor(1050,300);
    imagefill($out,0,0,0xffffff);
    $pen=ck_lpj_layer($signature,610,242);
    $seal=ck_lpj_layer($stamp,364,294);
    $px=460-intdiv(imagesx($pen),2);
    imagecopy($out,$pen,$px,150-intdiv(imagesy($pen),2),0,0,imagesx($pen),imagesy($pen));
    $overlap=(int)round(min(imagesx($pen)*0.23,imagesx($seal)*0.32));
    $left=min(1046-imagesx($seal),$px+imagesx($pen)-$overlap);
    $top=150-intdiv(imagesy($seal),2);
    // Multiply inks on white. A white stamp pixel leaves the signature unchanged.
    for($y=0;$y<imagesy($seal);$y++)for($x=0;$x<imagesx($seal);$x++){
        $a=imagecolorat($out,$left+$x,$top+$y);
        $b=imagecolorat($seal,$x,$y);
        $v=0;
        for($shift=0;$shift<=16;$shift+=8){
            $u=($a>>$shift)&255;$t=($b>>$shift)&255;
            $v|=((int)round($u*(0.18+0.82*$t/255)))<<$shift;
        }
        imagesetpixel($out,$left+$x,$top+$y,$v);
    }
    ob_start();$ok=imagejpeg($out,null,95);$jpeg=(string)ob_get_clean();
    if(!$ok||$jpeg==='')mobile_error('Gagal menyusun TTD dan stempel LPJ.',503);
    return $jpeg;
}
function ck_lpj_profile_seal(PDO $db,string $uid):string {
    if(!extension_loaded('gd')||!function_exists('imagejpeg')||!function_exists('gzuncompress'))
        mobile_error('Aktifkan GD JPEG dan zlib di PHP untuk mencetak stempel LPJ.',503);
    $table=cikoko_rt_signer_table($db);
    if(array_diff(['user_id','signature_name','stamp_name'],cikoko_rt_columns($db,$table)))
        mobile_error('Buka Surat RT/RW dan simpan TTD serta stempel Ketua terlebih dahulu.',422);
    $q=$db->prepare("SELECT signature_name,stamp_name FROM ".$table." WHERE user_id=?");
    $q->execute([$uid]);$row=$q->fetch(PDO::FETCH_ASSOC);
    if(!$row)mobile_error('Simpan TTD dan stempel Ketua di menu Surat RT/RW sebelum menyetujui LPJ.',422);
    return ck_lpj_compose(ck_lpj_ink((string)$row['signature_name'],'tanda tangan'),ck_lpj_ink((string)$row['stamp_name'],'stempel'));
}
