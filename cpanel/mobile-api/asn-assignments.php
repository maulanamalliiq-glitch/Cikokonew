<?php
declare(strict_types=1);
require_once __DIR__.'/bootstrap.php';
require_once __DIR__.'/asn-assignment-core.php';

$actor=mobile_auth();
$method=$_SERVER['REQUEST_METHOD']??'GET';
$db=mobile_db();
if ($method==='GET' && ($_GET['mode']??null)==='mine') {
    $role=$actor['user_role'];
    $profile=$role==='lurah'?'lurah':($role==='asn'?cikoko_asn_assignment($db,(string)$actor['user_id']):null);
    mobile_json(['ok'=>true,'profile'=>$profile,'label'=>cikoko_asn_profiles()[$profile??'']??null]);
}
if ($actor['user_role']!=='admin' || $actor['user_id']!=='admin') mobile_error('Khusus Admin Utama.',403);
try {
    if ($method==='POST') {
        $body=mobile_body();
        if (!is_string($body['uid']??null)||!is_string($body['profile']??null)) mobile_error('Penetapan tidak lengkap.',422);
        cikoko_asn_assign($db,$body['uid'],$body['profile']);
        mobile_json(['ok'=>true]);
    }
    if ($method!=='GET') mobile_error('Metode tidak diizinkan.',405);
    cikoko_asn_schema($db);
    $assigned=$db->query('SELECT uid,profile FROM mobile_asn_assignments')->fetchAll(PDO::FETCH_KEY_PAIR);
    $items=[];
    foreach (cikoko_asn_accounts() as $id=>$account) {
        $items[]=['uid'=>(string)$id,'name'=>(string)($account['name']??$id),
            'role'=>$account['role'],'profile'=>$assigned[$id]??null];
    }
    mobile_json(['ok'=>true,'profiles'=>cikoko_asn_profiles(),'items'=>$items]);
} catch (DomainException $e) {
    mobile_error($e->getMessage(),422);
} catch (Throwable $e) {
    error_log('[ASN assignment] '.get_class($e));
    mobile_error('Penugasan ASN belum dapat dibuka atau disimpan.',503);
}
