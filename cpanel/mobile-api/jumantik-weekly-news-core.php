<?php
declare(strict_types=1);

const CKJW_POINTS = ['Bak mandi','Tatakan dispenser','Toren air','Tatakan pot bunga',
    'Tampungan air AC','Tampungan air kulkas','Titik air lainnya'];

function ckjw_news_schema(PDO $db): void {
    $db->exec("CREATE TABLE IF NOT EXISTS ckjw_inspection_details (
        rw TINYINT UNSIGNED NOT NULL, monday DATE NOT NULL, rt TINYINT UNSIGNED NOT NULL,
        building_key BINARY(32) NOT NULL, points TEXT NOT NULL,
        photo_id CHAR(32) UNIQUE, photo MEDIUMBLOB,
        PRIMARY KEY(rw,monday,rt,building_key)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $db->exec("CREATE TABLE IF NOT EXISTS ckjw_weekly_news (
        rw TINYINT UNSIGNED NOT NULL, monday DATE NOT NULL, rt TINYINT UNSIGNED NOT NULL,
        counts TEXT NOT NULL, published_at DATETIME NOT NULL,
        PRIMARY KEY(rw,monday,rt)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $db->exec("CREATE TABLE IF NOT EXISTS ckjw_weekly_news_photos (
        photo_id CHAR(32) PRIMARY KEY, rw TINYINT UNSIGNED NOT NULL,
        monday DATE NOT NULL, rt TINYINT UNSIGNED NOT NULL,
        KEY by_news(rw,monday,rt)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}

function ckjw_point_results(mixed $input): array {
    if (!is_array($input) || array_keys($input)!==range(0,count(CKJW_POINTS)-1)) {
        throw new DomainException('Lengkapi pilihan seluruh titik pemeriksaan.');
    }
    $points=[];
    foreach ($input as $result) {
        if (!is_string($result) || !in_array($result,['skip','negative','positive'],true)) {
            throw new DomainException('Hasil titik pemeriksaan tidak valid.');
        }
        $points[]=$result;
    }
    return [$points,(int)(count(array_unique($points))>1 || $points[0]!=='skip'),(int)in_array('positive',$points,true)];
}

function ckjw_publication_photo(array $file): string {
    if (!function_exists('imagecreatefromstring')) throw new DomainException('Server memerlukan ekstensi PHP GD untuk foto dokumentasi.');
    $original=ckjw_image($file,2*1024*1024);
    $source=@imagecreatefromstring($original);
    if (!$source) throw new DomainException('Foto tidak dapat dibaca.');
    $ratio=min(1,1280/max(imagesx($source),imagesy($source)));
    $width=max(1,(int)round(imagesx($source)*$ratio));
    $height=max(1,(int)round(imagesy($source)*$ratio));
    $output=imagecreatetruecolor($width,$height);
    imagefill($output,0,0,imagecolorallocate($output,255,255,255));
    imagecopyresampled($output,$source,0,0,0,0,$width,$height,imagesx($source),imagesy($source));
    ob_start();
    imagejpeg($output,null,84);
    $jpeg=(string)ob_get_clean();
    if ($jpeg==='') throw new DomainException('Foto belum dapat disiapkan.');
    return $jpeg;
}

function ckjw_detail_rows(PDO $db, int $rw, string $monday, int $rt): array {
    $q=$db->prepare('SELECT i.building,i.setting_id,i.inspected,i.positive,i.inspected_on,d.points,d.photo_id
      FROM ckjw_inspections i LEFT JOIN ckjw_inspection_details d USING(rw,monday,rt,building_key)
      WHERE i.rw=? AND i.monday=? AND i.rt=? ORDER BY i.setting_id,i.building');
    $q->execute([$rw,$monday,$rt]);
    return $q->fetchAll(PDO::FETCH_ASSOC);
}

function ckjw_photo_candidates(PDO $db, int $rw, string $monday): array {
    $q=$db->prepare('SELECT d.photo_id,d.rt FROM ckjw_inspection_details d
        JOIN ckjw_inspections i USING(rw,monday,rt,building_key)
        WHERE d.rw=? AND d.monday=? AND d.photo_id IS NOT NULL AND i.inspected=1
        ORDER BY d.rt,d.photo_id');
    $q->execute([$rw,$monday]);
    return $q->fetchAll(PDO::FETCH_ASSOC);
}

function ckjw_publish_news(PDO $db, int $rw, string $monday, array $rows, array $selected): void {
    $news=$db->prepare('INSERT INTO ckjw_weekly_news(rw,monday,rt,counts,published_at)
      VALUES(?,?,?,?,UTC_TIMESTAMP()) ON DUPLICATE KEY UPDATE counts=VALUES(counts)');
    $published=[];
    foreach ($rows as $row) {
        if (array_sum(array_column($row['counts'],0))<CKJW_MIN_BUILDINGS) continue;
        $published[$row['rt']]=true;
        $news->execute([$rw,$monday,$row['rt'],json_encode($row['counts'],JSON_THROW_ON_ERROR)]);
    }
    if (!$selected) return;
    $allowed=array_flip($selected);
    $photo=$db->prepare('INSERT INTO ckjw_weekly_news_photos(photo_id,rw,monday,rt) VALUES(?,?,?,?)
      ON DUPLICATE KEY UPDATE photo_id=VALUES(photo_id)');
    foreach (ckjw_photo_candidates($db,$rw,$monday) as $candidate) {
        if (isset($allowed[$candidate['photo_id']],$published[$candidate['rt']])) {
            $photo->execute([$candidate['photo_id'],$rw,$monday,$candidate['rt']]);
        }
    }
}

function ckjw_public_news(PDO $db, int $limit): array {
    $q=$db->query('SELECT n.rw,n.rt,n.monday,n.counts FROM ckjw_weekly_news n
      JOIN ckjw_reviews r USING(rw,monday) WHERE r.status="verified"
      ORDER BY n.monday DESC,n.rw,n.rt LIMIT '.max(1,min($limit,60)));
    $photos=$db->prepare('SELECT photo_id FROM ckjw_weekly_news_photos WHERE rw=? AND monday=? AND rt=? ORDER BY photo_id');
    $items=[];
    foreach ($q->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $photos->execute([$row['rw'],$row['monday'],$row['rt']]);
        $counts=json_decode($row['counts'],true,512,JSON_THROW_ON_ERROR);
        $checked=array_sum(array_column($counts,0));
        $positive=array_sum(array_column($counts,1));
        $items[]=['rw'=>(int)$row['rw'],'rt'=>(int)$row['rt'],'monday'=>$row['monday'],
            'sunday'=>(new DateTimeImmutable($row['monday']))->modify('+6 days')->format('Y-m-d'),
            'checked'=>$checked,'positive'=>$positive,'negative'=>$checked-$positive,
            'abj'=>$checked?round(100*($checked-$positive)/$checked,2):null,
            'photos'=>$photos->fetchAll(PDO::FETCH_COLUMN)];
    }
    return $items;
}
