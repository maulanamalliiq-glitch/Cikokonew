<?php
declare(strict_types=1);

/**
 * Extract ink from a photo of a stamp on light paper. Retain the original
 * image in the approval archive; only the PDF representation is processed.
 */
function cikoko_aa04_stamp(string $jpeg): ?array {
    $source=imagecreatefromstring($jpeg);
    if($source===false)return null;
    $srcW=imagesx($source);$srcH=imagesy($source);
    $scale=min(1,640/max($srcW,$srcH));
    $w=max(1,(int)round($srcW*$scale));$h=max(1,(int)round($srcH*$scale));
    $sample=imagecreatetruecolor($w,$h);
    imagecopyresampled($sample,$source,0,0,0,0,$w,$h,$srcW,$srcH);
    imagedestroy($source);

    // Estimate the paper from the brighter pixels, by channel. The tint
    // correction handles warm paper and moderate changes in illumination.
    $hist=array_fill(0,3,array_fill(0,256,0));$count=0;
    for($y=0;$y<$h;$y+=3){
        for($x=0;$x<$w;$x+=3){
            $rgb=imagecolorat($sample,$x,$y);
            $hist[0][($rgb>>16)&255]++;$hist[1][($rgb>>8)&255]++;$hist[2][$rgb&255]++;
            $count++;
        }
    }
    $paper=[];
    foreach($hist as $channel){
        $sum=0;
        for($v=255;$v>=0;$v--){
            $sum+=$channel[$v];
            if($sum>=max(1,ceil($count*.12)))break;
        }
        $paper[]=max(160,$v);
    }

    $left=$w;$top=$h;$right=-1;$bottom=-1;$inkPixels=0;
    $colors=[];$masks=[];
    for($y=0;$y<$h;$y++){
        $row='';$mask='';
        for($x=0;$x<$w;$x++){
            $pixel=imagecolorat($sample,$x,$y);
            $r=min(255,(int)round((($pixel>>16)&255)*255/$paper[0]));
            $g=min(255,(int)round((($pixel>>8)&255)*255/$paper[1]));
            $b=min(255,(int)round(($pixel&255)*255/$paper[2]));
            $density=255-min($r,$g,$b);
            $alpha=$density<25?0:(int)round(min(255,($density-24)*255/145));
            if($alpha>=42){
                $inkPixels++;
                $left=min($left,$x);$right=max($right,$x);
                $top=min($top,$y);$bottom=max($bottom,$y);
            }
            // Reconstruct ink colors against white paper to avoid faint halos.
            if($alpha>0){
                $r=max(0,255-(int)round((255-$r)*255/max($alpha,$density)));
                $g=max(0,255-(int)round((255-$g)*255/max($alpha,$density)));
                $b=max(0,255-(int)round((255-$b)*255/max($alpha,$density)));
            }
            $row.=chr($r).chr($g).chr($b);$mask.=chr($alpha);
        }
        $colors[]=$row;$masks[]=$mask;
    }
    imagedestroy($sample);
    if($inkPixels<max(5,(int)($w*$h*.0005)))return null;
    $left=max(0,$left-3);$top=max(0,$top-3);
    $right=min($w-1,$right+3);$bottom=min($h-1,$bottom+3);
    $cropW=$right-$left+1;$cropH=$bottom-$top+1;
    $rgb='';$alpha='';
    for($y=$top;$y<=$bottom;$y++){
        $rgb.=substr($colors[$y],$left*3,$cropW*3);
        $alpha.=substr($masks[$y],$left,$cropW);
    }
    return ['width'=>$cropW,'height'=>$cropH,'pixels'=>gzcompress($rgb),
      'alpha'=>gzcompress($alpha)];
}
