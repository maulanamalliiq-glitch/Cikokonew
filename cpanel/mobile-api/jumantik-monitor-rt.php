<?php
declare(strict_types=1);
require_once __DIR__.'/bootstrap.php';
require_once __DIR__.'/jumantik-weekly-core.php';
require_once __DIR__.'/jumantik-weekly-news-core.php';

header('Cache-Control: private, no-store');
header('X-Content-Type-Options: nosniff');
if(($_SERVER['REQUEST_METHOD']??'GET')!=='GET')mobile_error('Metode tidak diizinkan.',405);
$actor=mobile_auth();
if(!in_array($actor['user_role']??'',['admin','admin_kelurahan','asn','lurah','pejabat'],true))
    mobile_error('Akses khusus pejabat pemantau.',403);
$db=mobile_db();
$action=$_GET['action']??'list';
if($action==='photo'){
    $photo=$_GET['id']??'';
    if(!is_string($photo)||!preg_match('/^[a-f0-9]{32}$/D',$photo))mobile_error('Foto tidak ditemukan.',404);
    $q=$db->prepare('SELECT photo FROM ckjw_inspection_details WHERE photo_id=?');
    $q->execute([$photo]);$bytes=$q->fetchColumn();
    if(!is_string($bytes)||$bytes==='')mobile_error('Foto tidak ditemukan.',404);
    header('Content-Type: image/jpeg');echo $bytes;exit;
}
try{
    $date=$_GET['tanggal']??(new DateTimeImmutable('now',new DateTimeZone('Asia/Jakarta')))->format('Y-m-d');
    if(!is_string($date))throw new DomainException('Tanggal tidak valid.');
    [$monday,$sunday]=ckjw_range($date);
    $rw=ckjw_integer($_GET['rw']??1,1,5);
}catch(DomainException $e){mobile_error($e->getMessage(),422);}
$from=' FROM ckjw_inspections i
 LEFT JOIN ckjw_inspection_details d USING(rw,monday,rt,building_key)
 LEFT JOIN ckjw_reports r USING(rw,monday,rt)
 WHERE i.rw=? AND i.monday=?';
if($action==='list'){
    $offset=filter_var($_GET['offset']??0,FILTER_VALIDATE_INT,['options'=>['min_range'=>0,'max_range'=>100000]]);
    if($offset===false)mobile_error('Posisi daftar tidak valid.',422);
    $q=$db->prepare('SELECT HEX(i.building_key) AS id,i.rt,i.rw,
       i.inspected_on AS reported_on,d.photo_id,r.officer'.$from.
       ' ORDER BY i.inspected_on DESC,i.rt,i.building_key LIMIT 40 OFFSET '.(int)$offset);
    $q->execute([$rw,$monday]);
    mobile_json(['ok'=>true,'items'=>$q->fetchAll(PDO::FETCH_ASSOC),'monday'=>$monday,'sunday'=>$sunday]);
}
if($action==='detail'){
    $id=$_GET['id']??'';
    $rt=filter_var($_GET['rt']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>99]]);
    if(!$rt||!is_string($id)||!preg_match('/^[a-f0-9]{64}$/iD',$id))
        mobile_error('Laporan tidak valid.',422);
    $q=$db->prepare('SELECT i.building,i.rt,i.rw,i.setting_id,i.inspected,i.positive,
      i.inspected_on,d.points,d.photo_id,r.officer'.$from.' AND i.rt=? AND i.building_key=UNHEX(?)');
    $q->execute([$rw,$monday,$rt,$id]);$item=$q->fetch(PDO::FETCH_ASSOC);
    if(!$item)mobile_error('Laporan tidak ditemukan.',404);
    $item['tatanan']=CKJW_SETTINGS[(int)$item['setting_id']]??'';
    $marks=json_decode((string)$item['points'],true);
    $item['checks']=[];
    if(is_array($marks))foreach(CKJW_POINTS as $index=>$label){
        $item['checks'][$label]=match($marks[$index]??null){
            'positive'=>'Ditemukan jentik','negative'=>'Tidak ada jentik',default=>'Dilewati',
        };
    }
    unset($item['points']);
    mobile_json(['ok'=>true,'item'=>$item]);
}
mobile_error('Aksi pemantauan tidak tersedia.',404);
