<?php
declare(strict_types=1);
require_once __DIR__.'/../cpanel/mobile-api/pppk_staff.php';
function mobile_error(string $message,int $status):void {throw new RuntimeException($message,$status);}
function check2623(bool $ok,string $message):void {if(!$ok)throw new RuntimeException($message);}
function reject2623(callable $fn):void {
    try{$fn();}catch(RuntimeException $e){check2623($e->getCode()===422,'Expected validation error');return;}
    throw new RuntimeException('Invalid input accepted');
}
check2623(pppk_staff_gps(['latitude'=>'-6.2','longitude'=>'106.8','accuracy_m'=>'10'])===[-6.2,106.8,10.0],'Valid GPS rejected');
foreach([
 ['latitude'=>91,'longitude'=>106,'accuracy_m'=>10],
 ['latitude'=>-6,'longitude'=>181,'accuracy_m'=>10],
 ['latitude'=>-6,'longitude'=>106,'accuracy_m'=>0],
 ['latitude'=>-6,'longitude'=>106,'accuracy_m'=>101],
 ['latitude'=>'NaN','longitude'=>106,'accuracy_m'=>10],
 ['latitude'=>-6,'longitude'=>INF,'accuracy_m'=>10],
] as $gps)reject2623(fn()=>pppk_staff_gps($gps));
reject2623(fn()=>pppk_staff_json_photo('invalid base64!'));
reject2623(fn()=>pppk_staff_json_photo(base64_encode(str_repeat('not a photo',30))));
check2623(function_exists('imagejpeg'),'GD required for photo regression');
$image=imagecreatetruecolor(8,8);
ob_start();imagejpeg($image);$jpg=(string)ob_get_clean();imagedestroy($image);
check2623(pppk_staff_json_photo(base64_encode($jpg))===$jpg,'Valid JPEG rejected');
$sof=strpos($jpg,"\xff\xc0");
check2623($sof!==false,'Fixture SOF not found');
$huge=substr_replace($jpg,pack('nn',20000,20000),$sof+5,4);
reject2623(fn()=>pppk_staff_json_photo(base64_encode($huge)));
$root=dirname(__DIR__);
$chat=file_get_contents($root.'/cpanel/mobile-api/chat_v2548.php');
$push=file_get_contents($root.'/cpanel/mobile-api/cron_dispatch.php');
$jumantik=file_get_contents($root.'/cpanel/mobile-api/jumantik_mandiri_2607.php');
check2623(str_contains($chat,'dirname($file)!==$directory')&&str_contains($chat,'$mime!==(string)$photo[\'mime\']'),'Private chat photo response contract missing');
check2623(str_contains($push,'SELECT GET_LOCK(?,0)')&&str_contains($push,'SELECT RELEASE_LOCK(?)'),'Push lock contract missing');
check2623(strpos($push,'SELECT GET_LOCK(?,0)')<strpos($push,'cikoko_distribute_legacy_website_events('),'Lock must precede event dispatch');
check2623(!str_contains($push,'substr((string)$response,0,400)'),'Raw FCM response must not be logged');
check2623(str_contains($jumantik,'array_diff(CKJM_CHECKS,array_keys($checks))')&&str_contains($jumantik,'array_replace(array_fill_keys(CKJM_CHECKS,null),$checks)'),'Unordered form key contract missing');
check2623(str_contains($jumantik,'$retry->execute([$uid,$key])'),'Jumantik duplicate lookup must be scoped to owner');
echo "2623 PPPK input runtime and chat/push/Jumantik source checks passed.\n";
