<?php
declare(strict_types=1);
require __DIR__.'/../cpanel/mobile-api/rt-rw-aa04-pdf.php';

function mobile_error(string $message,int $status): never {
    throw new RuntimeException("$status: $message");
}
$letter=['id'=>1,'rt'=>'01','rw'=>'03','created_at'=>'2026-12-21','rw_approved_at'=>'2026-12-21 08:40:00'];
$form=['nama'=>'Warga Contoh','tempat_lahir'=>'Jakarta','tanggal_lahir'=>'1990-01-01','no_ktp_kk'=>'[disamarkan]',
 'agama'=>'Islam','kewarganegaraan'=>'Indonesia','pendidikan'=>'SLTA','jenis_kelamin'=>'Laki-laki',
 'status'=>'Nikah','pekerjaan'=>'Karyawan','alamat'=>'Jl. Contoh No. 10, Kelurahan Cikoko',
 'maksud_keperluan'=>'Administrasi kependudukan'];
$files=[];
try{
    foreach(['TTD RT - CONTOH','STEMPEL RT - CONTOH','TTD RW - CONTOH','STEMPEL RW - CONTOH'] as $i=>$label){
        $file=tempnam(sys_get_temp_dir(),'aa04');
        $files[]=$file;
        $img=imagecreatetruecolor(200,100);
        imagefill($img,0,0,($i%2===1 ? imagecolorallocate($img,246,240,225) : imagecolorallocate($img,255,255,255)));
        $blue=imagecolorallocate($img,22,65,120);
        imagesetthickness($img,3);
        if($i%2===1) imageellipse($img,100,50,190,74,$blue);
        else imageline($img,36,60,160,43,$blue);
        imagestring($img,3,18,31,$label,$blue);
        imagepng($img,$file);
    }
    $sample=cikoko_aa04_pdf($letter,$form,$files);
    $long=cikoko_aa04_pdf($letter,array_fill_keys(array_keys($form),str_repeat('Deskripsi contoh ',65)),$files);
    if(substr_count($sample,'/SMask ')!==2 || !str_contains($sample,'/Count 1 /Kids') ||
       !preg_match('~/Im3 Do Q.*?/Im4 Do Q.*?/Im1 Do Q.*?/Im2 Do Q~s',$sample) ||
       str_contains($long,'/Count 1 /Kids'))throw new RuntimeException('Tata letak Model AA04 tidak sesuai.');
    if(isset($argv[1]))file_put_contents($argv[1],$sample);
    if(isset($argv[2]))file_put_contents($argv[2],$long);
}finally{
    foreach($files as $file)unlink($file);
}
echo "Model AA04: PDF satu halaman, urutan gambar RW/RT, dan dokumen panjang lulus.\n";
