<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(403);exit;}
require __DIR__.'/core.php';
require __DIR__.'/vendor/autoload.php';
$p=ck_wp_path();$dir=dirname($p);
umask(0077);
if(!is_dir($dir)&&!mkdir($dir,0700,true)){fwrite(STDERR,"Cannot create private directory\n");exit(1);}
if(is_file($p)){ck_wp_config();echo "Existing keys retained.\n";exit(0);}
$keys=\Minishlink\WebPush\VAPID::createVapidKeys();
$f=fopen($p,'x');if(!$f){fwrite(STDERR,"Cannot create key file\n");exit(1);}
try { $json=json_encode($keys,JSON_THROW_ON_ERROR);if(fwrite($f,$json)!==strlen($json))throw new RuntimeException('Key write failed'); } finally { fclose($f); }
chmod($p,0600);echo "Web Push keys created outside public_html.\n";
