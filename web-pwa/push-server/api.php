<?php
declare(strict_types=1);
require dirname(__DIR__).'/bootstrap.php';
require __DIR__.'/core.php';
header('Content-Type: application/json; charset=utf-8');
try {
 $method=$_SERVER['REQUEST_METHOD']??'GET';$action=$_GET['action']??'';
 $actor=mobile_auth();$db=mobile_db();ck_wp_schema($db);
 $header=$_SERVER['HTTP_AUTHORIZATION']??$_SERVER['REDIRECT_HTTP_AUTHORIZATION']??'';
 if(!preg_match('/^Bearer\s+([A-Za-z0-9_-]{40,128})$/D',$header,$m))mobile_error('Sesi tidak valid',401);
 $hash=hash('sha256',$m[1]);$uid=(string)$actor['user_id'];
 if($action==='key'&&$method==='GET'){ $cfg=ck_wp_config();mobile_json(['ok'=>true,'publicKey'=>$cfg['publicKey']]); }
 if($method!=='POST')mobile_error('Metode tidak diizinkan',405);
 if((int)($_SERVER['CONTENT_LENGTH']??0)>8192)mobile_error('Permintaan terlalu besar',413);
 $b=mobile_body();$ep=$b['endpoint']??'';
 if(!ck_wp_endpoint($ep))mobile_error('Endpoint browser tidak didukung',422);
 $id=hash('sha256',$ep);
 if($action==='disable'){
  $q=$db->prepare('DELETE FROM cikoko_webpush_2625 WHERE endpoint_hash=? AND user_id=? AND token_hash=?');
  $q->execute([$id,$uid,$hash]);mobile_json(['ok'=>true]);
 }
 if($action!=='enable')mobile_error('Aksi tidak tersedia',404);
 ck_wp_config();
 $keys=$b['keys']??[];
 if(!is_array($keys)||!ck_wp_key($keys['p256dh']??'',65)||!ck_wp_key($keys['auth']??'',16))mobile_error('Kunci langganan tidak valid',422);
 $db->beginTransaction();
 // Serialize per user through the authenticated token row; cap registrations.
 $q=$db->prepare('SELECT user_id FROM mobile_tokens WHERE token_hash=? AND expires_at>NOW() FOR UPDATE');$q->execute([$hash]);
 if((string)$q->fetchColumn()!==$uid){$db->rollBack();mobile_error('Sesi berakhir',401);}
 $q=$db->prepare('SELECT COUNT(*) FROM cikoko_webpush_2625 WHERE user_id=? AND endpoint_hash<>?');$q->execute([$uid,$id]);
 if((int)$q->fetchColumn()>=8){$db->rollBack();mobile_error('Batas 8 perangkat tercapai. Nonaktifkan perangkat lama.',409);}
 $cursor=(int)$db->query('SELECT COALESCE(MAX(id),0) FROM mobile_events')->fetchColumn();
 $q=$db->prepare('INSERT INTO cikoko_webpush_2625(endpoint_hash,endpoint,p256dh,auth_key,user_id,token_hash,cursor_id) VALUES(?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE cursor_id=IF(user_id=VALUES(user_id) AND token_hash=VALUES(token_hash),cursor_id,VALUES(cursor_id)), endpoint=VALUES(endpoint),p256dh=VALUES(p256dh),auth_key=VALUES(auth_key),user_id=VALUES(user_id),token_hash=VALUES(token_hash),registered_at=NOW()');
 $q->execute([$id,$ep,$keys['p256dh'],$keys['auth'],$uid,$hash,$cursor]);$db->commit();
 mobile_json(['ok'=>true]);
} catch(Throwable $e){if(isset($db)&&$db->inTransaction())$db->rollBack();error_log('Cikoko Web Push API error: '.get_class($e));mobile_error('Web Push belum siap. Hubungi admin.',503);}
