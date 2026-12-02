<?php
declare(strict_types=1);
function ck_wp_path(): string { return dirname(__DIR__,3).'/private/cikoko-webpush-2625.json'; }
function ck_wp_config(): array {
 $path=ck_wp_path();
 if(!is_readable($path)) throw new RuntimeException('Web Push belum diaktifkan oleh admin server.');
 $v=json_decode((string)file_get_contents($path),true);
 if(!is_array($v)||!ck_wp_key($v['publicKey']??'',65)||!ck_wp_key($v['privateKey']??'',32)) throw new RuntimeException('Konfigurasi Web Push tidak valid.');
 return $v;
}
function ck_wp_key(mixed $value,int $length):bool {
 if(!is_string($value)||!preg_match('/^[A-Za-z0-9_-]{1,100}$/D',$value))return false;
 $b=base64_decode(strtr($value,'-_','+/'),true);
 return $b!==false&&strlen($b)===$length;
}
function ck_wp_endpoint(mixed $value):bool {
 if(!is_string($value)||strlen($value)>2048||preg_match('/[\x00-\x20\x7f]/',$value))return false;
 $p=parse_url($value);
 if(!$p||($p['scheme']??'')!=='https'||isset($p['user'],$p['pass'])||isset($p['user'])||isset($p['pass'])||isset($p['fragment'])||isset($p['port']))return false;
 $h=strtolower($p['host']??'');$path=$p['path']??'';
 return ($h==='web.push.apple.com'||preg_match('/^[a-z0-9-]+\.push\.apple\.com$/D',$h)||($h==='fcm.googleapis.com'&&str_starts_with($path,'/fcm/send/'))||($h==='updates.push.services.mozilla.com'&&str_starts_with($path,'/wpush/')))&&strlen($path)>1;
}
function ck_wp_schema(PDO $db):void {
 $db->exec("CREATE TABLE IF NOT EXISTS cikoko_webpush_2625 (
 endpoint_hash CHAR(64) PRIMARY KEY, endpoint VARCHAR(2048) NOT NULL,
 p256dh VARCHAR(100) NOT NULL, auth_key VARCHAR(100) NOT NULL,
 user_id VARCHAR(80) NOT NULL, token_hash CHAR(64) NOT NULL,
 cursor_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
 checked_at DATETIME NULL, registered_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 KEY by_user(user_id), KEY by_checked(checked_at)
 ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}
function ck_wp_actor_active(array $r,array $admin,array $users):bool {
 if($r['user_role']==='admin')return $r['user_id']==='admin'&&($admin['username']??'')===$r['username']&&!empty($admin['password_hash'])&&(!array_key_exists('active',$admin)||!empty($admin['active']));
 foreach($users as $u)if((string)($u['id']??'')===(string)$r['user_id']&& !empty($u['active'])&&($u['username']??'')===$r['username']&&($u['role']??'')===$r['user_role'])return true;
 return false;
}
function ck_wp_payload(int $id,int $unread):string {
 // No medical, chat, employee names, or document contents on the lock screen.
 return json_encode(['eventId'=>$id,'badge'=>min(99,max(0,$unread))],JSON_THROW_ON_ERROR);
}
