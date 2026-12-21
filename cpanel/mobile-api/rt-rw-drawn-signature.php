<?php
declare(strict_types=1);

/** Accept only the bounded JPEG produced by the app's signature pad. */
function cikoko_rt_drawn_signature(mixed $encoded): ?string {
    if (!is_string($encoded) || strlen($encoded) > 700000) return null;
    $jpeg=base64_decode($encoded,true);
    if ($jpeg===false || strlen($jpeg)>512*1024) return null;
    $info=@getimagesizefromstring($jpeg);
    if (!$info || $info[2]!==IMAGETYPE_JPEG || $info[0]<1 || $info[1]<1 ||
        $info[0]>1800 || $info[1]>1200 || ($info['channels']??0)!==3) return null;
    return $jpeg;
}
