<?php
declare(strict_types=1);
require __DIR__.'/core.php';
require __DIR__.'/vendor/autoload.php';
function ck_assert(bool $v,string $name):void{if(!$v)throw new RuntimeException($name);}
foreach(['https://web.push.apple.com/Qwerty','https://fcm.googleapis.com/fcm/send/Abcd','https://updates.push.services.mozilla.com/wpush/v2/test'] as $ep)ck_assert(ck_wp_endpoint($ep),'valid push service');
foreach(['http://web.push.apple.com/test','https://localhost/test','https://127.0.0.1/test','https://web.push.apple.com.evil.test/test','https://web.push.apple.com@evil.test/test','https://web.push.apple.com:444/test','https://fcm.googleapis.com/other','https://web.push.apple.com/test#fragment'] as $ep)ck_assert(!ck_wp_endpoint($ep),'reject unsafe endpoint');
$keys=\Minishlink\WebPush\VAPID::createVapidKeys();
ck_assert(ck_wp_key($keys['publicKey'],65)&&ck_wp_key($keys['privateKey'],32),'VAPID key generation');
ck_assert(!ck_wp_key('x',16),'reject invalid key');
ck_assert(json_decode(ck_wp_payload(123,120),true)===['eventId'=>123,'badge'=>99],'generic payload and bounded badge');
$r=['user_role'=>'pjlp','user_id'=>'42','username'=>'employee'];
ck_assert(ck_wp_actor_active($r,[],[['id'=>42,'role'=>'pjlp','active'=>true,'username'=>'employee']]),'active account');
ck_assert(!ck_wp_actor_active($r,[],[['id'=>42,'role'=>'pjlp','active'=>false,'username'=>'employee']]),'revoked account');
ck_assert(!ck_wp_actor_active($r,[],[['id'=>42,'role'=>'pppk','active'=>true,'username'=>'employee']]),'changed role');
$push=new \Minishlink\WebPush\WebPush(['VAPID'=>['subject'=>'https://datawebs.my.id','publicKey'=>$keys['publicKey'],'privateKey'=>$keys['privateKey']]],['TTL'=>3600,'urgency'=>'normal'],8,['allow_redirects'=>false,'connect_timeout'=>4]);
echo "Web Push library and validation tests passed (no network delivery).\n";
