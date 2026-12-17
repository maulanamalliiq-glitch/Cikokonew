<?php
declare(strict_types=1);
require_once __DIR__.'/bootstrap.php';
require_once __DIR__.'/jumantik-public-summary.php';

if (($_SERVER['REQUEST_METHOD']??'GET') !== 'GET') mobile_error('Metode tidak diizinkan.',405);
header('Cache-Control: public, max-age=60');
$month=(string)($_GET['bulan']??(new DateTimeImmutable('now',new DateTimeZone('Asia/Jakarta')))->format('Y-m'));
try {
    mobile_json(['ok'=>true,'summary'=>ckj_public_summary(ckj_summary_db(),$month)]);
} catch (DomainException $e) {
    mobile_error($e->getMessage(),422);
} catch (Throwable $e) {
    error_log('[Jumantik public summary] '.get_class($e));
    mobile_error('Ringkasan belum tersedia.',503);
}
