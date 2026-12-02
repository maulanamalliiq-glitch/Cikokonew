<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(403);exit;}
require dirname(__DIR__).'/bootstrap.php';
require __DIR__.'/core.php';
require __DIR__.'/vendor/autoload.php';
use Minishlink\WebPush\WebPush;
use Minishlink\WebPush\Subscription;
try {
 $cfg=ck_wp_config();$db=mobile_db();ck_wp_schema($db);
 $lock='ck_webpush_'.substr(hash('sha256',(string)$db->query('SELECT DATABASE()')->fetchColumn()),0,32);
 $q=$db->prepare('SELECT GET_LOCK(?,0)');$q->execute([$lock]);if((int)$q->fetchColumn()!==1)exit(0);
 register_shutdown_function(static function()use($db,$lock){try{$q=$db->prepare('SELECT RELEASE_LOCK(?)');$q->execute([$lock]);}catch(Throwable $e){}});
 // Independent of FCM dispatched_at. Never re-send Android or modify original events.
 $db->exec('DELETE s FROM cikoko_webpush_2625 s LEFT JOIN mobile_tokens t ON t.token_hash=s.token_hash AND t.user_id=s.user_id AND t.expires_at>NOW() WHERE t.token_hash IS NULL');
 $push=new WebPush(['VAPID'=>['subject'=>'https://datawebs.my.id','publicKey'=>$cfg['publicKey'],'privateKey'=>$cfg['privateKey']]],['TTL'=>3600,'urgency'=>'normal'],8,['allow_redirects'=>false,'connect_timeout'=>4]);
 $users=db_read('portal_users');$admin=db_read('admin');
 $rows=$db->query('SELECT s.*,t.username,t.user_role FROM cikoko_webpush_2625 s JOIN mobile_tokens t ON t.token_hash=s.token_hash AND t.user_id=s.user_id AND t.expires_at>NOW() ORDER BY s.checked_at ASC LIMIT 30')->fetchAll();
 $started=microtime(true);$accepted=0;$failed=0;
 $delete=$db->prepare('DELETE FROM cikoko_webpush_2625 WHERE endpoint_hash=? AND token_hash=?');
 $advance=$db->prepare('UPDATE cikoko_webpush_2625 SET cursor_id=GREATEST(cursor_id,?) WHERE endpoint_hash=? AND token_hash=?');
 $touch=$db->prepare('UPDATE cikoko_webpush_2625 SET checked_at=NOW() WHERE endpoint_hash=? AND token_hash=?');
 foreach($rows as $r){
  if(microtime(true)-$started>45)break;
  $key=[$r['endpoint_hash'],$r['token_hash']];$touch->execute($key);
  if(!ck_wp_actor_active($r,$admin,$users)||!ck_wp_endpoint($r['endpoint'])){$delete->execute($key);continue;}
  $q=$db->prepare("SELECT e.id, (e.created_at < NOW()-INTERVAL 1 DAY OR rr.event_id IS NOT NULL OR dd.event_id IS NOT NULL) AS skip_event FROM mobile_events e LEFT JOIN mobile_event_reads rr ON rr.user_id=e.recipient AND rr.event_id=e.id LEFT JOIN mobile_event_deletes dd ON dd.user_id=e.recipient AND dd.event_id=e.id WHERE e.audience='personal' AND e.recipient=? AND e.id>? ORDER BY e.id LIMIT 8");
  $q->execute([$r['user_id'],$r['cursor_id']]);$events=$q->fetchAll();
  foreach($events as $e){
   if(microtime(true)-$started>45)break;
   $id=(int)$e['id'];
   if($e['skip_event']){$advance->execute([$id,...$key]);continue;}
   // Recheck active session before each send; no sensitive text in payload.
   $q=$db->prepare('SELECT 1 FROM cikoko_webpush_2625 s JOIN mobile_tokens t ON t.token_hash=s.token_hash AND t.user_id=s.user_id WHERE s.endpoint_hash=? AND s.token_hash=? AND t.expires_at>NOW()');
   $q->execute($key);if(!$q->fetchColumn())break;
   $q=$db->prepare("SELECT COUNT(*) FROM mobile_events e LEFT JOIN mobile_event_reads r ON r.user_id=e.recipient AND r.event_id=e.id LEFT JOIN mobile_event_deletes d ON d.user_id=e.recipient AND d.event_id=e.id WHERE e.audience='personal' AND e.recipient=? AND r.event_id IS NULL AND d.event_id IS NULL");
   $q->execute([$r['user_id']]);$badge=(int)$q->fetchColumn();
   try{
    $sub=Subscription::create(['endpoint'=>$r['endpoint'],'publicKey'=>$r['p256dh'],'authToken'=>$r['auth_key'],'contentEncoding'=>'aes128gcm']);
    $report=$push->sendOneNotification($sub,ck_wp_payload($id,$badge),['topic'=>substr(hash('sha256',(string)$id),0,24)]);
    if($report->isSuccess()){$advance->execute([$id,...$key]);$accepted++;continue;}
    if($report->isSubscriptionExpired()){$delete->execute($key);break;}
    $failed++;break;
   }catch(Throwable $e){$failed++;break;}
  }
 }
 echo "Web Push accepted: $accepted; retry: $failed\n";
}catch(Throwable $e){fwrite(STDERR,"Web Push unavailable: ".get_class($e)."\n");exit(1);}
