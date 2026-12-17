<?php
declare(strict_types=1);

function ckjw_pdf(array $rows, int $rw, DateTimeImmutable $date, string $name, ?string $signature, ?string $verifier=null): string {
    $objects=[1=>'',2=>'',3=>'<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>',
        4=>'<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>'];
    $image='';
    if ($signature!==null) {
        [$w,$h,$type]=getimagesizefromstring($signature);
        if ($type!==IMAGETYPE_JPEG) throw new DomainException('Tanda tangan perlu berupa JPG.');
        $image='/XObject << /Sig 5 0 R >>';
        $space=match(getimagesizefromstring($signature)['channels']??3){1=>'/DeviceGray',4=>'/DeviceCMYK',default=>'/DeviceRGB'};
        $objects[5]="<< /Type /XObject /Subtype /Image /Width $w /Height $h /ColorSpace $space /BitsPerComponent 8 /Filter /DCTDecode /Length ".strlen($signature)." >>\nstream\n".$signature."\nendstream";
    }
    $total=array_fill(0,7,[0,0]);
    foreach ($rows as $row) foreach ($row['counts'] as $i=>$pair) {
        $total[$i][0]+=$pair[0];
        $total[$i][1]+=$pair[1];
    }
    $pages=array_chunk($rows,12)?:[[]];
    $pageRefs=[];
    foreach ($pages as $number=>$items) {
        $out="0.45 w\n";
        $text=static function(string $value,float $x,float $y,float $size=8,bool $bold=false) use (&$out):void {
            $encoded=iconv('UTF-8','Windows-1252//TRANSLIT',$value);
            $value=$encoded===false?'':$encoded;
            $value=str_replace(["\\","(",")","\r","\n"],["\\\\","\\(","\\)"," "," "],$value);
            $out.=sprintf("BT /F%d %.2F Tf 1 0 0 1 %.2F %.2F Tm (%s) Tj ET\n",$bold?2:1,$size,$x,595-$y,$value);
        };
        $line=static function(float $x,float $y,float $x2,float $y2) use (&$out):void {
            $out.=sprintf("%.2F %.2F m %.2F %.2F l S\n",$x,595-$y,$x2,595-$y2);
        };
        $months=['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
        $text('Rekapitulasi Kegiatan Pemantauan Jentik di 7 (Tujuh) Tatanan',249,27,11,true);
        $text('Tingkat RW',391,41,10,true);
        $text('Kelurahan       : Cikoko',24,62,9,true);
        $text('Kecamatan    : Pancoran',24,75,9,true);
        $text('Hari/Tanggal : Kamis, '.$date->format('j').' '.$months[(int)$date->format('n')-1].' '.$date->format('Y'),24,88,9,true);
        $text('Minggu ke : '.(1+intdiv((int)$date->format('j')-1,7)),244,88,9,true);
        $text(sprintf('RW %02d',$rw),746,88,9,true);
        $x=[23,46,145];
        for ($i=0;$i<14;$i++) $x[]=$x[count($x)-1]+36;
        foreach ([41,39,41,46] as $width) $x[]=$x[count($x)-1]+$width;
        $line(23,102,816,102); $line(145,120,649,120); $line(145,138,649,138);
        $text('Tatanan Diperiksa',366,114,8,true);
        $text('RT',30,137,8,true); $text('Nama Jumantik',60,137,8,true);
        foreach (CKJW_SETTINGS as $i=>$label) {
            $text($label,$x[2+$i*2]+3,132,6.8,true);
            $text('Diperiksa',$x[2+$i*2]+3,152,6.5,true);
            $text('Jentik (+)',$x[3+$i*2]+3,152,6.5,true);
        }
        foreach (['Diperiksa','Jentik (+)','Jentik (-)'] as $i=>$label) {
            $text('Jumlah',$x[16+$i]+4,121,7.1,true);
            $text('Total',$x[16+$i]+4,132,7.1,true);
            $text($label,$x[16+$i]+4,143,7.1,true);
        }
        $text('ABJ',$x[19]+9,137,8,true);
        $line(23,162,816,162);
        for ($i=1;$i<=13;$i++) $line(23,162+22*$i,816,162+22*$i);
        foreach ($x as $i=>$edge) {
            $top=$i<=2 || $i>=16?102:($i%2===0?120:138);
            $line($edge,$top,$edge,$i===1?426:448);
        }
        $draw=static function(array $counts,float $y) use ($text,$x):void {
            $checked=0;$positive=0;
            foreach ($counts as $i=>[$n,$p]) {
                $checked+=$n;$positive+=$p;
                $text((string)$n,$x[2+$i*2]+5,$y);
                $text((string)$p,$x[3+$i*2]+5,$y);
            }
            $negative=$checked-$positive;
            foreach ([$checked,$positive,$negative,$checked?number_format(100*$negative/$checked,2,',','').'%':'-'] as $i=>$v) {
                $text((string)$v,$x[16+$i]+4,$y,7.8,true);
            }
        };
        foreach ($items as $i=>$item) {
            $y=177+22*$i;
            $text(sprintf('%02d',$item['rt']),29,$y);
            $officer=trim((string)$item['officer']);
            $text(mb_strimwidth($officer,0,23,'…'),50,$y,7.2);
            $draw($item['counts'],$y);
        }
        if ($number===count($pages)-1) {
            $text('Jumlah',58,441,8,true);
            $draw($total,441);
        }
        $text('Keterangan:',24,466,8,true);
        $text('TTU : Tempat Tempat Umum',24,480,8);
        $text('TPM : Tempat Pengolahan Makanan',24,493,8);
        $text('ABJ : (Jumlah Total Jentik (-) / Jumlah Total Diperiksa) x 100%',24,506,8);
        if ($number===count($pages)-1) {
            if ($verifier!==null) {
                $text('Terverifikasi ASN Kasikesra',24,536,9,true);
                $text(mb_strimwidth($verifier,0,65,'…'),24,550,9);
            }
            $text(sprintf('Koordinator Jumantik RW%02d',$rw),658,482,9,true);
            if ($signature!==null) {
                $scale=min(125/$w,56/$h);
                $out.=sprintf("q %.2F 0 0 %.2F %.2F 45 cm /Sig Do Q\n",$w*$scale,$h*$scale,674+(125-$w*$scale)/2);
            } else {
                $text('Draf — belum ditandatangani',663,522,8);
            }
            $text('( '.mb_strimwidth($name,0,34,'…').' )',659,564,9,true);
        }
        $text(($number+1).'/'.count($pages),24,570,7);
        $content=count($objects)+1;
        $objects[$content]="<< /Length ".strlen($out)." >>\nstream\n".$out."endstream";
        $page=$content+1;
        $objects[$page]="<< /Type /Page /Parent 2 0 R /MediaBox [0 0 842 595] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> $image >> /Contents $content 0 R >>";
        $pageRefs[]="$page 0 R";
    }
    $objects[1]='<< /Type /Catalog /Pages 2 0 R >>';
    $objects[2]='<< /Type /Pages /Count '.count($pageRefs).' /Kids ['.implode(' ',$pageRefs).'] >>';
    ksort($objects);
    $pdf="%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";$offsets=[0];
    foreach ($objects as $id=>$obj) {
        $offsets[$id]=strlen($pdf);
        $pdf.="$id 0 obj\n$obj\nendobj\n";
    }
    $xref=strlen($pdf);$size=count($offsets);
    $pdf.="xref\n0 $size\n0000000000 65535 f \n";
    foreach (array_slice($offsets,1) as $offset) $pdf.=sprintf("%010d 00000 n \n",$offset);
    return $pdf."trailer\n<< /Size $size /Root 1 0 R >>\nstartxref\n$xref\n%%EOF\n";
}
