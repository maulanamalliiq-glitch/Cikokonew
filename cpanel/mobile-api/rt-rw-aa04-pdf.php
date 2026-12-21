<?php
declare(strict_types=1);

require_once __DIR__.'/pdf_native.php';
require_once __DIR__.'/rt-rw-aa04-stamp.php';

function cikoko_aa04_date(string $value): string {
    return preg_match('/^(\d{4})-(\d{2})-(\d{2})/', $value, $m)
        ? "$m[3]-$m[2]-$m[1]" : trim($value);
}

function cikoko_aa04_pdf(array $letter, array $form, array $files): string {
    $logo=base64_decode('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',true);
    // The caller loads the archived RT signature and stamp, then the RW pair.
    $images=[$logo];
    foreach($files as $path)$images[]=cikoko_pdf_image($path);
    $objects=[1=>'<< /Type /Catalog /Pages 2 0 R >>',2=>'',
      3=>'<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>',
      4=>'<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>'];
    $dimensions=[];$resources='';
    foreach($images as $i=>$img){
        [$w,$h]=getimagesizefromstring($img);
        $dimensions[$i]=[$w,$h];
        $id=count($objects)+1;
        $resources.="/Im$i $id 0 R ";
        $stamp=in_array($i,[2,4],true)?cikoko_aa04_stamp($img):null;
        if($stamp!==null){
            $w=$stamp['width'];$h=$stamp['height'];$alphaId=$id+1;
            $dimensions[$i]=[$w,$h];
            $pixels=$stamp['pixels'];$alpha=$stamp['alpha'];
            $objects[$id]="<< /Type /XObject /Subtype /Image /Width $w /Height $h /ColorSpace /DeviceRGB " .
              "/BitsPerComponent 8 /Filter /FlateDecode /SMask $alphaId 0 R /Length ".strlen($pixels)." >>\nstream\n".$pixels."\nendstream";
            $objects[$alphaId]="<< /Type /XObject /Subtype /Image /Width $w /Height $h /ColorSpace /DeviceGray " .
              '/BitsPerComponent 8 /Filter /FlateDecode /Length '.strlen($alpha)." >>\nstream\n".$alpha."\nendstream";
            continue;
        }
        $objects[$id]="<< /Type /XObject /Subtype /Image /Width $w /Height $h /ColorSpace /DeviceRGB ".
          '/BitsPerComponent 8 /Filter /DCTDecode /Length '.strlen($img)." >>\nstream\n".$img."\nendstream";
    }

    $text=static function(string $str,float $x,float $top,float $size=9.5,bool $bold=false,bool $center=false):string{
        // Match the reference columns. A font-size-specific estimate is sufficient for centering
        // short fixed headings; variable identity data is left aligned.
        if($center)$x-=mb_strlen($str)*$size*($bold?.54:.49)/2;
        return sprintf("BT /F%d %.2F Tf %.2F %.2F Td (%s) Tj ET\n",$bold?2:1,$size,$x,842-$top,cikoko_pdf_escape($str));
    };
    $line=static fn(float $x1,float $y,float $x2,float $weight):string=>
      sprintf("%.2F w %.2F %.2F m %.2F %.2F l S\n",$weight,$x1,842-$y,$x2,842-$y);
    $place=static function(int $i,float $x,float $y,float $boxW,float $boxH)use($dimensions):string{
        if(!isset($dimensions[$i]))return '';
        [$w,$h]=$dimensions[$i];$scale=min($boxW/$w,$boxH/$h);
        $iw=$w*$scale;$ih=$h*$scale;
        return sprintf("q %s%.2F 0 0 %.2F %.2F %.2F cm /Im%d Do Q\n",
          in_array($i,[2,4],true)?'/StampBlend gs ':'',
          $iw,$ih,$x+($boxW-$iw)/2,842-$y-($boxH+$ih)/2,$i);
    };
    $rt=str_pad((string)(int)$letter['rt'],3,'0',STR_PAD_LEFT);
    $rw=str_pad((string)(int)$letter['rw'],3,'0',STR_PAD_LEFT);
    $number='RT/RW-'.(int)$letter['id'];
    $header="0.02 0.27 0.56 rg 0.02 0.27 0.56 RG\n".$place(0,44,27,45,49).
      $text('KELURAHAN : CIKOKO',297.5,35,10,true,true).
      $text('KECAMATAN : PANCORAN',297.5,49,10,true,true).
      $text('KOTA ADMINISTRASI JAKARTA SELATAN',297.5,63,10,true,true).
      $text('Lampiran XIII Model A.A. 04',446,34,7.5).$text('No. : '.$number,446,48,8).
      $line(40,88,555,1.2).$text('SURAT PENGANTAR',297.5,112,14,true,true).
      $text('No. : '.$number,297.5,130,10,false,true);
    $page=$header.
      $text("Yang bertanda tangan di bawah ini, Pengurus RT $rt / RW $rw KELURAHAN CIKOKO / KECAMATAN PANCORAN",58,155).
      $text('dengan ini menerangkan bahwa :',58,167);
    $rows=[
      'Nama'=>$form['nama']??$letter['applicant_name']??'',
      'Tempat/Tgl. Lahir'=>trim(($form['tempat_lahir']??'').' / '.cikoko_aa04_date((string)($form['tanggal_lahir']??'')),' /'),
      'No. KTP/KK'=>$form['no_ktp_kk']??'',
      'Agama'=>$form['agama']??'',
      'Kewarganegaraan'=>$form['kewarganegaraan']??'',
      'Pendidikan'=>$form['pendidikan']??'',
      'Jenis Kelamin'=>$form['jenis_kelamin']??'',
      'Status'=>$form['status']??'',
      'Pekerjaan'=>$form['pekerjaan']??'',
      'Alamat'=>$form['alamat']??$letter['applicant_address']??'',
      'Maksud/ Keperluan'=>$form['maksud_keperluan']??$letter['subject']??'',
    ];
    $pages=[];$y=187;
    foreach($rows as $label=>$value){
        $value=trim(preg_replace('/\s+/u',' ',(string)$value)??'');
        // Conservative wrap width also covers unusually wide characters and long legacy fields.
        $lines=[];
        while(mb_strlen($value)>40){
            $part=mb_substr($value,0,40);
            $space=mb_strrpos($part,' ');
            $cut=$space!==false&&$space>15?$space:40;
            $lines[]=mb_substr($value,0,$cut);
            $value=ltrim(mb_substr($value,$cut));
        }
        $lines[]=$value;
        foreach($lines as $i=>$part){
            if($y>725){
                $pages[]=$page;
                $page=$header.$text('Lanjutan keterangan pemohon',58,155,9,true);
                $y=187;
                if($i>0)$page.=$text($label.' (lanjutan)',58,$y,9,true);
            }
            if($i===0)$page.=$text($label,58,$y,9.5,true).$text(':',171,$y);
            $page.=$text($part,184,$y).$line(184,$y+3,535,.25);
            $y+=14;
        }
    }
    if($y>565){
        $pages[]=$page;
        $page=$header;$y=187;
    }
    $page.=$text('Demikian Surat Pengantar ini dibuat untuk dapat dipergunakan sebagaimana mestinya.',85,$y+12).
      $text('Nomor : '.$number,78,$y+52,9).
      $text('Jakarta, '.cikoko_aa04_date((string)($letter['rw_approved_at']??$letter['created_at']??'')),360,$y+52,9).
      $text('Mengetahui',297.5,$y+80,9.5,false,true).
      $text("KETUA/WAKIL/SEKRETARIS *) RW. $rw",160,$y+107,8.5,true,true).
      $text("KETUA/WAKIL/SEKRETARIS *) RT. $rt",435,$y+107,8.5,true,true).
      $place(3,105,$y+113,110,60).$place(4,192,$y+121,54,54).
      $place(1,380,$y+113,110,60).$place(2,467,$y+121,54,54).
      $text('(',105,$y+187,9).$text(')',212,$y+187,9).
      $text('(',380,$y+187,9).$text(')',487,$y+187,9).
      "[1 1] 0 d\n".$line(112,$y+186,208,.5).$line(387,$y+186,483,.5)."[] 0 d\n".
      $text('*) Coret yang tidak perlu',50,792,7.5).
      $text('*) Agar menyertakan Foto Copy KTP & KK Komputer.',50,804,7.5);
    $pages[]=$page;

    $refs=[];
    foreach($pages as $stream){
        $contentId=count($objects)+1;
        $objects[$contentId]='<< /Length '.strlen($stream)." >>\nstream\n".$stream."endstream";
        $pageId=$contentId+1;
        $objects[$pageId]="<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> /XObject << $resources >> /ExtGState << /StampBlend << /Type /ExtGState /BM /Multiply >> >> >> /Contents $contentId 0 R >>";
        $refs[]="$pageId 0 R";
    }
    $objects[2]='<< /Type /Pages /Count '.count($refs).' /Kids ['.implode(' ',$refs).'] >>';
    $pdf="%PDF-1.4\n";$offsets=[];
    foreach($objects as $id=>$object){
        $offsets[$id]=strlen($pdf);
        $pdf.="$id 0 obj\n$object\nendobj\n";
    }
    $xref=strlen($pdf);$size=count($objects)+1;
    $pdf.="xref\n0 $size\n0000000000 65535 f \n";
    foreach($offsets as $offset)$pdf.=sprintf("%010d 00000 n \n",$offset);
    return $pdf."trailer\n<< /Size $size /Root 1 0 R >>\nstartxref\n$xref\n%%EOF\n";
}
