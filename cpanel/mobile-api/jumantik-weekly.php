<?php
declare(strict_types=1);
define('CKJW_NATIVE_API', true);
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: private, no-store');
ini_set('display_errors','0');
require_once __DIR__.'/bootstrap.php';
if (!in_array($_SERVER['REQUEST_METHOD']??'', ['GET','POST'],true)) mobile_error('Metode tidak tersedia.',405);
require dirname(__DIR__).'/site-v3/pages/jumantik-weekly.php';
