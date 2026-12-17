<?php
declare(strict_types=1);
require_once __DIR__.'/bootstrap.php';
require_once __DIR__.'/asn-assignment-core.php';

if (($_SERVER['REQUEST_METHOD']??'GET')!=='GET') mobile_error('Metode tidak diizinkan.',405);
$actor=mobile_auth();
$db=mobile_db();
$role=$actor['user_role'];
$profile=$role==='lurah'?'lurah':($role==='asn'?cikoko_asn_assignment($db,(string)$actor['user_id']):null);
$types=[
    'lurah'=>['kegiatan','kerja_bakti','fkdm','lmk','jumantik','posyandu','pkk','ppsu'],
    'sekkel'=>['kegiatan','kerja_bakti','fkdm','lmk','jumantik','posyandu','pkk','ppsu'],
    'kasiekbang'=>['kegiatan','kerja_bakti','fkdm','lmk','jumantik','posyandu','pkk','ppsu'],
    'kasipem'=>['kegiatan','kerja_bakti','fkdm','lmk'],
    'kasikesra'=>['kegiatan','jumantik','fkdm','lmk','posyandu','pkk','ppsu'],
];
$team=['staf_ekbang'=>'kasiekbang','staf_pem'=>'kasipem','staf_kesra'=>'kasikesra'];
$allowed=$types[$team[$profile??'']??($profile??'')]??[];
if (!$allowed) mobile_error('Admin Utama belum menetapkan bidang pemantauan.',403);
$kind=$_GET['jenis']??'';
if (!is_string($kind)||($kind!==''&&!in_array($kind,$allowed,true))) mobile_error('Jenis laporan berada di luar bidang akun Anda.',403);
$visible=$kind===''?$allowed:[$kind];
$placeholders=implode(',',array_fill(0,count($visible),'?'));
$q=$db->prepare("SELECT id,kind,status,created_at FROM mobile_reports WHERE kind IN ($placeholders) ORDER BY id DESC LIMIT 100");
$q->execute($visible);
mobile_json(['ok'=>true,'label'=>cikoko_asn_profiles()[$profile],'kinds'=>$allowed,'items'=>$q->fetchAll(PDO::FETCH_ASSOC)]);
