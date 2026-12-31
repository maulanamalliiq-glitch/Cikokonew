<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit;
$dir=dirname(__DIR__).'/cpanel/mobile-api/';
foreach(['rt_rw_service','civic_lpj','lpj-profile-seal','civic-lpj-document'] as $part)require_once $dir.$part.'.php';
function verify2654($test){if(!$test)throw new RuntimeException('LPJ check failed');}
foreach(['rw','rt'] as $role){
 $data=['kind'=>'lpj_'.$role,'rw'=>'02','rt'=>$role==='rt'?'01':'','status'=>'menunggu_ketua'];
 $scope=['duty'=>$role,'rw'=>'02','rt'=>'01'];
 verify2654(cikoko_civic_can_review($data,$scope,'one'));
 $scope['rw']='01';verify2654(!cikoko_civic_can_review($data,$scope,'two'));
 $scope['rw']='02';$scope['duty']='bendahara_'.$role;
 $data['status']='menunggu_bendahara';verify2654(cikoko_civic_can_review($data,$scope,'three'));
 $data['status']='menunggu_kelurahan';
 foreach(['kasipem','kasikesra','lurah','sekkel','staf_pem'] as $profile)
  verify2654(cikoko_civic_can_review($data,['duty'=>'asn','profile'=>$profile],'four')===($profile==='kasipem'));
 $data['status']='selesai';verify2654(!cikoko_civic_editor($data,$scope));
}
function mark2654(bool $stamp):array {
 $im=imagecreatetruecolor(240,130);imagefill($im,0,0,0xffffff);imagesetthickness($im,6);
 if($stamp)imageellipse($im,120,65,110,110,0x003399);
 else imageline($im,10,60,220,70,0x111111);
 ob_start();imagejpeg($im,null,96);return cikoko_aa04_stamp(ob_get_clean());
}
$jpg=ck_lpj_compose(mark2654(false),mark2654(true));
$im=imagecreatefromstring($jpg);$blue=0;$black=0;
for($y=0;$y<300;$y+=3)for($x=0;$x<1050;$x+=3){
 $c=imagecolorat($im,$x,$y);if($x>600&&($c&255)>(($c>>16)&255)+45)$blue++;
 if($x<600&&($c&255)<70)$black++;
}
verify2654($blue>50&&$black>50);
$data['period']='2026-12';
$data['payload']=['opening'=>100,'income'=>1000,'entries'=>array_fill(0,60,['activity'=>'Contoh','notes'=>'Simulasi','amount'=>10]),'total_expenses'=>600,'closing'=>500];
$pdf=cikoko_lpj_pdf($data,['chair'=>'UJI','treasurer'=>'UJI'],$jpg);
verify2654(str_starts_with($pdf,'%PDF')&&str_contains($pdf,$jpg)&&str_contains($pdf,'/ChairSign Do'));
echo "LPJ 2654 PASS\n";
