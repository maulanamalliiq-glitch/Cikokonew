<?php
declare(strict_types=1);

require_once __DIR__.'/pdf_native.php';

function cikoko_lpj_wrap(string $value, int $width): array {
    $value=trim(preg_replace('/\s+/u',' ',$value)??'');
    if ($value==='') return [''];
    $pieces=[];
    foreach (explode(' ',$value) as $word) {
        while (mb_strlen($word)>$width) {
            $pieces[]=mb_substr($word,0,$width);
            $word=mb_substr($word,$width);
        }
        if ($word!=='') $pieces[]=$word;
    }
    $lines=[];$line='';
    foreach ($pieces as $piece) {
        $candidate=$line===''?$piece:$line.' '.$piece;
        if (mb_strlen($candidate)>$width) {
            $lines[]=$line;
            $line=$piece;
        } else {
            $line=$candidate;
        }
    }
    $lines[]=$line;
    return $lines;
}

function cikoko_lpj_money(mixed $value): string {
    if (!is_numeric($value)) return '-';
    return (float)$value===0.0 ? '-' : number_format((float)$value,0,',','.');
}

function cikoko_lpj_pdf(array $document, array $names=[], ?string $chairSignature=null): string {
    $monthNames=['JANUARI','FEBRUARI','MARET','APRIL','MEI','JUNI','JULI','AGUSTUS','SEPTEMBER','OKTOBER','NOVEMBER','DESEMBER'];
    $period=(string)($document['period']??'');
    $month=$monthNames[(int)substr($period,5,2)-1]??'';
    $year=substr($period,0,4);
    $isRt=($document['kind']??'')==='lpj_rt';
    $formatArea=static fn(mixed $value,int $length): string =>
        ctype_digit((string)$value) ? str_pad((string)(int)$value,$length,'0',STR_PAD_LEFT) : '-';
    $rw=$formatArea($document['rw']??'',2);
    $rt=$isRt ? $formatArea($document['rt']??'',3) : '-';
    $area=($isRt?'Rukun Tetangga '.$rt.'/'.$rw:'Rukun Warga '.$rw).' Cikoko';
    $payload=is_array($document['payload']??null)?$document['payload']:[];
    $opening=$payload['opening']??0;
    $income=$payload['income']??0;
    $receipt=(is_numeric($opening)?(float)$opening:0)+(is_numeric($income)?(float)$income:0);
    $isDraft=($document['status']??'')!=='selesai';
    $text=static function(string $value,float $x,float $top,int $size=11,bool $bold=false): string {
        $font=$bold?'F2':'F1';
        return sprintf("BT /%s %d Tf 1 0 0 1 %.2F %.2F Tm (%s) Tj ET\n",$font,$size,$x,842-$top,cikoko_pdf_escape($value));
    };
    $center=static function(string $value,int $top,int $size=11,bool $bold=false,float $mid=297.5)use($text): string {
        // Approximate Times-Roman width for the centered headings.
        $width=0;
        foreach (str_split($value) as $char) {
            $width+=str_contains(' ilI.,:;!', $char)?0.28:(str_contains('MWmw', $char)?0.86:(ctype_upper($char)?0.66:0.48));
        }
        return $text($value,$mid-($width*$size)/2,$top,$size,$bold);
    };
    $line=static fn(float $x,float $y,float $x2,float $y2): string =>
        sprintf("%.2F %.2F m %.2F %.2F l S\n",$x,842-$y,$x2,842-$y2);
    $title='PENGGUNAAN UANG PENYELENGGARAAN TUGAS DAN FUNGSI';
    $cover="1.15 w 48 55 499 732 re S\n".
      $center('LAPORAN',105,12,true).$center($title,123,12,true).$center(strtoupper($area),141,12,true).
      $center($month,739,12,true).$center('TAHUN '.$year,756,12,true);
    if ($isDraft) $cover.=$center('DRAF',769,9);
    $pages=[$cover];
    $bodyHeader=static function(bool $repeat)use($center,$text,$line,$month,$year,$rt,$rw,$isDraft): string {
        $body="0.55 w\n".$center('LAPORAN PENGGUNAAN UANG PENYELENGGARAAN TUGAS DAN FUNGSI',65,11).
            $center('RUKUN TETANGGA DAN RUKUN WARGA',80,11);
        $body.=$text('BULAN',40,108).$text(': '.$month.' '.$year,302,108).
          $text('RT / RW',40,123).$text(': '.$rt.'/'.$rw,302,123).
          $text('KELURAHAN',40,138).$text(': CIKOKO',302,138);
        if ($isDraft) $body.=$text('DRAF',522,138,9,true);
        if ($repeat) $body.=$text('Lanjutan rincian penggunaan uang',40,153,9);
        $body.=$line(40,162,555,162);
        return $body;
    };
    $columnEdges=[40,70,340,443,555];
    $drawRow=static function(array $cells,int $top,bool $bold=false)use($text,$line,$columnEdges): array {
        $lines=[];
        foreach ([4,38,0,11] as $index=>$limit) {
            $lines[]=$index===3 ? explode("\n",(string)$cells[$index]) :
                ($limit ? cikoko_lpj_wrap((string)$cells[$index],$limit) : [(string)$cells[$index]]);
        }
        $height=8+13*max(array_map('count',$lines));
        $draw='';
        foreach ($columnEdges as $x) $draw.=$line($x,$top,$x,$top+$height);
        $draw.=$line(40,$top+$height,555,$top+$height);
        foreach ($lines as $index=>$cell) foreach ($cell as $i=>$value) {
            // Monetary values use the same right edge; the Rp marker stays left.
            $x=$columnEdges[$index]+5;
            if ($index===2 && str_starts_with($value,'Rp ')) {
                $number=substr($value,3);
                $draw.=$text('Rp',$x,$top+13+$i*13,10,$bold);
                $x=438-strlen($number)*5.2;
                $value=$number;
            }
            $draw.=$text($value,$x,$top+13+$i*13,10,$bold);
        }
        return [$draw,$height];
    };
    $newBody=static function(bool $repeat)use($bodyHeader,$drawRow): array {
        [$row,$height]=$drawRow(['NO','KEGIATAN','JUMLAH','KETERANGAN'],162,true);
        return [$bodyHeader($repeat).$row,162+$height];
    };
    [$body,$y]=$newBody(false);
    $rows=[
      [['I','SALDO BULAN LALU','Rp '.cikoko_lpj_money($opening),''],false],
      [['II','PENERIMAAN UANG PENYELENGGARAAN BULAN INI','Rp '.cikoko_lpj_money($income),''],false],
      [['','JUMLAH PENERIMAAN (saldo + penerimaan)','Rp '.cikoko_lpj_money($receipt),''],true],
      [['III','PENGELUARAN','',''],true],
    ];
    foreach (($payload['entries']??[]) as $index=>$entry) {
        if (!is_array($entry)) continue;
        $notes=array_chunk(cikoko_lpj_wrap((string)($entry['notes']??''),11),24);
        foreach ($notes as $chunk=>$noteLines) {
            $rows[]=[[$chunk===0?(string)($index+1):'',$chunk===0?(string)($entry['activity']??''):'(lanjutan)',
                $chunk===0?'Rp '.cikoko_lpj_money($entry['amount']??null):'',implode("\n",$noteLines)],false];
        }
    }
    $rows[]=[['','JUMLAH PENGELUARAN','Rp '.cikoko_lpj_money($payload['total_expenses']??null),''],true];
    $rows[]=[['','SISA UANG PENYELENGGARAAN menjadi saldo bulan berikutnya','Rp '.cikoko_lpj_money($payload['closing']??null),''],true];
    foreach ($rows as [$cells,$bold]) {
        [$draw,$height]=$drawRow($cells,$y,$bold);
        if ($y+$height>671) {
            $pages[]=$body;
            [$body,$y]=$newBody(true);
            [$draw,$height]=$drawRow($cells,$y,$bold);
        }
        $body.=$draw;
        $y+=$height;
    }
    $body.=$center('Ketua '.$area,$y+23,10,false,170).
      $center('Bendahara Pengeluaran',$y+20,10,false,431).
      $center($area,$y+33,10,false,431).
      $center((string)($names['chair']??'____________________'),$y+87,10,true,170).
      $center((string)($names['treasurer']??'____________________'),$y+87,10,true,431).
      $text('Tembusan:',40,$y+105,10).$text('Lurah Kelurahan Cikoko',40,$y+119,10);
    $signatureInfo=$chairSignature===null?false:@getimagesizefromstring($chairSignature);
    if($signatureInfo && $signatureInfo[2]===IMAGETYPE_JPEG){
        $scale=min(155/$signatureInfo[0],43/$signatureInfo[1]);
        $w=$signatureInfo[0]*$scale;$h=$signatureInfo[1]*$scale;
        $body.=sprintf("q %.3F 0 0 %.3F %.3F %.3F cm /ChairSign Do Q\n",
          $w,$h,170-$w/2,842-($y+78));
    }
    $pages[]=$body;
    $objects=[1=>'<< /Type /Catalog /Pages 2 0 R >>',2=>'',
        3=>'<< /Type /Font /Subtype /Type1 /BaseFont /Times-Roman /Encoding /WinAnsiEncoding >>',
        4=>'<< /Type /Font /Subtype /Type1 /BaseFont /Times-Bold /Encoding /WinAnsiEncoding >>'];
    $imageResources='';
    if($signatureInfo && $signatureInfo[2]===IMAGETYPE_JPEG){
        $objects[5]="<< /Type /XObject /Subtype /Image /Width ".$signatureInfo[0].
          " /Height ".$signatureInfo[1]." /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /DCTDecode /Length ".
          strlen($chairSignature)." >>\nstream\n".$chairSignature."\nendstream";
        $imageResources=' /XObject << /ChairSign 5 0 R >>';
    }
    $refs=[];
    foreach ($pages as $stream) {
        $content=count($objects)+1;
        $objects[$content]='<< /Length '.strlen($stream)." >>\nstream\n".$stream."endstream";
        $page=$content+1;
        $objects[$page]="<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 3 0 R /F2 4 0 R >>$imageResources >> /Contents $content 0 R >>";
        $refs[]="$page 0 R";
    }
    $objects[2]='<< /Type /Pages /Count '.count($pages).' /Kids ['.implode(' ',$refs).'] >>';
    $pdf="%PDF-1.4\n";$offsets=[0];
    foreach ($objects as $id=>$object) {
        $offsets[$id]=strlen($pdf);
        $pdf.="$id 0 obj\n$object\nendobj\n";
    }
    $xref=strlen($pdf);
    $pdf.="xref\n0 ".count($offsets)."\n0000000000 65535 f \n";
    foreach (array_slice($offsets,1) as $offset) $pdf.=sprintf("%010d 00000 n \n",$offset);
    return $pdf."trailer\n<< /Size ".count($offsets)." /Root 1 0 R >>\nstartxref\n".$xref."\n%%EOF\n";
}
