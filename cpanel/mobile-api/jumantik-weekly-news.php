<?php
declare(strict_types=1);
require_once __DIR__.'/bootstrap.php';
require_once __DIR__.'/jumantik-weekly-news-core.php';
require_once __DIR__.'/jumantik-public-summary.php';
if (($_SERVER['REQUEST_METHOD']??'GET')!=='GET') mobile_error('Metode tidak diizinkan.',405);
try {
    $db=ckj_summary_db();
    if (isset($_GET['foto'])) {
        $id=$_GET['foto'];
        if (!is_string($id)||!preg_match('/^[a-f0-9]{32}$/D',$id)) mobile_error('Foto tidak ditemukan.',404);
        $q=$db->prepare('SELECT d.photo FROM ckjw_weekly_news_photos p
          JOIN ckjw_inspection_details d USING(photo_id)
          JOIN ckjw_reviews r ON r.rw=p.rw AND r.monday=p.monday
          WHERE p.photo_id=? AND r.status="verified"');
        $q->execute([$id]);
        $photo=$q->fetchColumn();
        if (!is_string($photo)) mobile_error('Foto tidak ditemukan.',404);
        header('Content-Type: image/jpeg');
        echo $photo;
        exit;
    }
    mobile_json(['ok'=>true,'items'=>ckjw_public_news($db,60)]);
} catch(Throwable $e) {
    error_log('[Berita Jumantik] '.get_class($e));
    mobile_error('Berita mingguan belum tersedia.',503);
}
