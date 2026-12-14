<?php
declare(strict_types=1);

ini_set('display_errors','0');
require_once __DIR__.'/bootstrap.php';
require_once __DIR__.'/permissions.php';
require_once __DIR__.'/governance_review.php';
require_once __DIR__.'/activity_publications.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: private, no-store');

$action=(string)($_GET['action']??'');
$method=(string)($_SERVER['REQUEST_METHOD']??'GET');
$allowed=[
    'activity_public'=>'GET','activity_mine'=>'GET',
    'activity_admin'=>'GET','activity_decide'=>'POST',
];
if(!isset($allowed[$action])) mobile_error('Layanan laporan tidak ditemukan.',404);
if($allowed[$action]!==$method) mobile_error('Metode tidak diizinkan.',405);
try {
    $category=ck_activity_category((string)($_GET['category']??''));
    $offset=ck_activity_offset($_GET['offset']??0);
    $page=static fn(array $items)=>[
        'ok'=>true,'items'=>array_slice($items,0,50),
        'next_offset'=>count($items)>50?$offset+50:null,
    ];
    if($action==='activity_public') {
        // Exact projection excludes names, addresses, phones and evidence files.
        mobile_json($page(ck_activity_public(mobile_db(),$category,$offset)));
    }
    $actor=mobile_auth();
    if($action==='activity_mine') {
        mobile_json($page(ck_activity_list(mobile_db(),$category,(string)$actor['user_id'],$offset)));
    }
    if(($actor['user_role']??'')!=='admin') mobile_error('Hanya Admin Utama.',403);
    if($action==='activity_admin') {
        mobile_json($page(ck_activity_list(mobile_db(),$category,null,$offset)));
    }
    mobile_json(ck_activity_decide(mobile_db(),$actor,mobile_body()));
} catch(InvalidArgumentException $error) {
    mobile_error($error->getMessage(),422);
} catch(Throwable $error) {
    error_log('[Cikoko publikasi kegiatan] '.$error->getMessage());
    mobile_error('Layanan publikasi laporan belum dapat diakses.',503);
}
