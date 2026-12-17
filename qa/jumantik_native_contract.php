<?php
declare(strict_types=1);
$root=dirname(__DIR__);
$page=file_get_contents($root.'/cpanel/site-v3/pages/jumantik-weekly.php');
$begin=strpos($page,'    mobile_json([');
if ($begin===false) throw new RuntimeException('Missing native response');
$end=strpos($page,'    ]);',$begin);
if ($end===false) throw new RuntimeException('Native response not found');
$payload=substr($page,$begin,$end-$begin);
foreach (["'points'=>CKJW_POINTS", "'photo_candidates'=>", "ckjw_photo_candidates(", "'inspections'=>", "ckjw_detail_rows("] as $name) {
    if (!str_contains($payload,$name)) throw new RuntimeException('Missing Jumantik native field: '.$name);
}
echo "Jumantik native form response contract passed.\n";
