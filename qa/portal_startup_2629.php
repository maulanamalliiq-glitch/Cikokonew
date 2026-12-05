<?php
declare(strict_types=1);
// Render the real portal PHP with synthetic identity and helper stubs.
// No production credentials or user records.
$base=$argv[1]??'';
if(!is_dir($base.'/site-v3/pages'))throw new RuntimeException('Fixture path required');
$fixtureRole=($argv[2]??'admin')==='lurah'?'lurah':'admin';
if($fixtureRole==='lurah')$_SESSION=['portal_uid'=>'fixture-lurah','portal_role'=>'lurah'];
function is_admin():bool{return $GLOBALS['fixtureRole']==='admin';}
function db_read(string $key):array{return $key==='admin'?['username'=>'fixture']:($key==='portal_users'?[['id'=>'fixture-lurah','username'=>'fixture','name'=>'Fixture Lurah','active'=>true,'role'=>'lurah']]:[]);}
function v3_h($value):string{return htmlspecialchars((string)$value,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
function v3_path(string $p=''):string{return '/'.ltrim($p,'/');}
function csrf():string{return 'fixture-csrf';}
function portal_roles():array{return ['admin'=>'Super Admin','lurah'=>'Lurah'];}
function v3_display_name():string{return 'Fixture';}
function v3_page_start(string $title):void{echo '<!doctype html><html><head><title>'.v3_h($title).'</title></head><body>';}
function v3_page_end():void{echo '</body></html>';}
function ckj_is_staff(string $role):bool{return false;}
if($fixtureRole==='lurah'){
 require $base.'/site-v3/pages/portal-hub.php';exit;
}
$GLOBALS['ck_portal_embedded']=true;
echo '<!doctype html><html><head><title>Admin fixture</title></head><body><main class="admin-workspace"><div id="fixture-wrapper">';
require $base.'/site-v3/pages/portal-hub.php';
echo '</div></main></body></html>';
