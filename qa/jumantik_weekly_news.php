<?php
declare(strict_types=1);
require __DIR__.'/../cpanel/mobile-api/jumantik-weekly-core.php';
require __DIR__.'/../cpanel/mobile-api/jumantik-weekly-news-core.php';
$db=new PDO('mysql:host=127.0.0.1;port=3306;dbname=jumantik_test','jumantik','jumantik',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
ckjw_schema($db);
ckjw_news_schema($db);
function news_assert(bool $ok,string $message): void {
    if (!$ok) throw new RuntimeException($message);
}
$points=['positive','positive','negative','skip','skip','skip','skip'];
news_assert(ckjw_point_results($points)===[$points,1,1],'Multiple positive points must count as one building');
$skipped=array_fill(0,7,'skip');
news_assert(ckjw_point_results($skipped)===[$skipped,0,0],'Unchecked building must not count');
$db->beginTransaction();
$monday='2026-12-14';
$id=str_repeat('a',32);
$key=hash('sha256','fixture',true);
$db->prepare("INSERT INTO ckjw_reviews(rw,monday,status) VALUES(5,?,'pending')")->execute([$monday]);
$db->prepare('INSERT INTO ckjw_inspections(rw,monday,rt,building_key,building,setting_id,inspected,positive,inspected_on) VALUES(5,?,1,?,"private",0,1,1,?)')
   ->execute([$monday,$key,$monday]);
$db->prepare('INSERT INTO ckjw_inspection_details VALUES(5,?,1,?,"[]",?,"fixture")')->execute([$monday,$key,$id]);
$rows=[['rt'=>1,'counts'=>array_merge([[53,4]],array_fill(0,6,[0,0]))],
    ['rt'=>2,'counts'=>array_merge([[7,1]],array_fill(0,6,[0,0]))]];
ckjw_publish_news($db,5,$monday,$rows,[]);
news_assert((int)$db->query('SELECT COUNT(*) FROM ckjw_weekly_news_photos')->fetchColumn()===0,'Unapproved photo leaked');
ckjw_publish_news($db,5,$monday,$rows,[$id]);
ckjw_publish_news($db,5,$monday,$rows,[$id]);
news_assert(ckjw_public_news($db,10)===[],'Pending recap must not appear in public feed');
$db->prepare("UPDATE ckjw_reviews SET status='verified' WHERE rw=5 AND monday=?")->execute([$monday]);
$news=ckjw_public_news($db,10);
news_assert(count($news)===1 && $news[0]['checked']===53 && $news[0]['positive']===4 &&
    $news[0]['photos']===[$id] && !str_contains(json_encode($news),'private'),'Wrong counting, duplication or exposure');
$db->rollBack();
echo "Jumantik weekly news passed.\n";
