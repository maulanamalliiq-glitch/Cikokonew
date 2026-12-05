<?php
declare(strict_types=1);
// Render the real portal PHP with synthetic identity and helper stubs.
// No production credentials or user records.
$base=$argv[1]??'';
if(!is_dir($base.'/site-v3/pages'))throw new RuntimeException('Fixture path required');
function is_admin():bool{return true;}
function db_read(string $key):array{return $key==='admin'?['username'=>'fixture']:[];}
function v3_h($value):string{return htmlspecialchars((string)$value,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
function v3_path(string $p=''):string{return '/'.ltrim($p,'/');}
function csrf():string{return 'fixture-csrf';}
function portal_roles():array{return ['admin'=>'Super Admin'];}
function v3_display_name():string{return 'Fixture';}
function v3_page_start(string $title):void{echo '<!doctype html><html><head><title>'.v3_h($title).'</title></head><body>';}
function v3_page_end():void{echo '</body></html>';}
$GLOBALS['ck_portal_embedded']=true;
echo '<!doctype html><html><head><title>Admin fixture</title></head><body><main class="admin-workspace"><div id="fixture-wrapper">';
require $base.'/site-v3/pages/portal-hub.php';
echo '</div></main></body></html>';
