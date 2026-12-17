<?php
declare(strict_types=1);

const CKJW_SETTINGS = ['Permukiman','Institusi Pendidikan','Tempat Kerja','TTU','TPM','Sarana Olahraga','Sarana Kesehatan'];
const CKJW_MIN_BUILDINGS = 50;

function ckjw_can_monitor(string $role): bool {
    return in_array($role,['lurah','asn','pejabat'],true);
}

function ckjw_schema(PDO $db): void {
    $db->exec("CREATE TABLE IF NOT EXISTS ckjw_kasipem (
        slot TINYINT UNSIGNED PRIMARY KEY, uid VARCHAR(80) NOT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $db->exec("CREATE TABLE IF NOT EXISTS ckjw_reviews (
        rw TINYINT UNSIGNED NOT NULL, monday DATE NOT NULL, status VARCHAR(16) NOT NULL,
        coordinator VARCHAR(160), signature MEDIUMBLOB, verifier VARCHAR(160), verified_at DATETIME,
        PRIMARY KEY(rw,monday)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $db->exec("CREATE TABLE IF NOT EXISTS ckjw_inspections (
        rw TINYINT UNSIGNED NOT NULL, monday DATE NOT NULL, rt TINYINT UNSIGNED NOT NULL,
        building_key BINARY(32) NOT NULL, building VARCHAR(160) NOT NULL, inspected_on DATE NOT NULL,
        setting_id TINYINT UNSIGNED NOT NULL, inspected TINYINT NOT NULL, positive TINYINT NOT NULL,
        PRIMARY KEY(rw,monday,rt,building_key)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $db->exec("CREATE TABLE IF NOT EXISTS ckjw_assignments (
        uid VARCHAR(80) PRIMARY KEY, rw TINYINT UNSIGNED NOT NULL, rt TINYINT UNSIGNED NOT NULL,
        UNIQUE KEY coverage(rw,rt)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $db->exec("CREATE TABLE IF NOT EXISTS ckjw_periods (
        rw TINYINT UNSIGNED NOT NULL, monday DATE NOT NULL, document MEDIUMBLOB,
        PRIMARY KEY(rw,monday)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $db->exec("CREATE TABLE IF NOT EXISTS ckjw_reports (
        rw TINYINT UNSIGNED NOT NULL, monday DATE NOT NULL, rt TINYINT UNSIGNED NOT NULL,
        uid VARCHAR(80) NOT NULL, officer VARCHAR(160) NOT NULL, counts TEXT NOT NULL,
        PRIMARY KEY(rw,monday,rt)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $db->exec("CREATE TABLE IF NOT EXISTS ckjw_signatures (
        uid VARCHAR(80) PRIMARY KEY, image MEDIUMBLOB NOT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $db->exec("CREATE TABLE IF NOT EXISTS ckjw_dbd (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, uid VARCHAR(80) NOT NULL,
        rw TINYINT UNSIGNED NOT NULL, rt TINYINT UNSIGNED NOT NULL,
        patient VARCHAR(160) NOT NULL, address VARCHAR(500) NOT NULL, age TINYINT UNSIGNED NOT NULL,
        image MEDIUMBLOB NOT NULL, submitted_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        KEY by_rw(rw,id), KEY by_owner(uid,id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}

function ckjw_accounts(): array {
    $result=[];
    foreach (db_read('portal_users') as $row) {
        if (is_array($row) && !empty($row['active']) && isset($row['id'], $row['role'])) {
            $result[(string)$row['id']]=$row;
        }
    }
    return $result;
}

function ckjw_assignment(PDO $db, string $uid): ?array {
    $row=ckjw_accounts()[$uid]??null;
    $query=$db->prepare('SELECT rw,rt FROM ckjw_assignments WHERE uid=?');
    $query->execute([$uid]);
    $place=$query->fetch();
    if (!$row || !$place) return null;
    $role=(int)$place['rt']===0?'jumantik_rw':'jumantik_rt';
    if ($row['role']!==$role || trim((string)($row['name']??''))==='') return null;
    return ['uid'=>$uid,'name'=>$row['name'],'role'=>$role,'rw'=>(int)$place['rw'],'rt'=>(int)$place['rt']];
}

function ckjw_account_area(string $role, string $rt, string $rw): ?array {
    if (!in_array($role, ['jumantik_rt', 'jumantik_rw'], true)) return null;
    if (!preg_match('/^0?[1-5]$/D', $rw)) throw new DomainException('Pilih RW 01–05.', 422);
    if ($role === 'jumantik_rt' && (!preg_match('/^[0-9]{1,3}$/D', $rt) || (int)$rt < 1 || (int)$rt > 99)) {
        throw new DomainException('Isi RT antara 01 dan 99.', 422);
    }
    return ['rw'=>(int)$rw, 'rt'=>$role === 'jumantik_rw' ? 0 : (int)$rt];
}

function ckjw_set_assignment(PDO $db, string $uid, ?array $area): void {
    $db->prepare('DELETE FROM ckjw_assignments WHERE uid=?')->execute([$uid]);
    if ($area !== null) {
        $db->prepare('INSERT INTO ckjw_assignments(uid,rw,rt) VALUES(?,?,?)
            ON DUPLICATE KEY UPDATE uid=VALUES(uid)')->execute([$uid, $area['rw'], $area['rt']]);
    }
}

function ckjw_coordinator(PDO $db, int $rw): ?array {
    $query = $db->prepare('SELECT uid FROM ckjw_assignments WHERE rw=? AND rt=0');
    $query->execute([$rw]);
    return ckjw_assignment($db, (string)$query->fetchColumn());
}

function ckjw_range(string $date): array {
    $zone=new DateTimeZone('Asia/Jakarta');
    $day=DateTimeImmutable::createFromFormat('!Y-m-d',$date,$zone);
    if (!$day || $day->format('Y-m-d')!==$date || $date<'2020-01-01' || $date>(new DateTimeImmutable('today',$zone))->format('Y-m-d')) {
        throw new DomainException('Tanggal periode tidak valid.');
    }
    $start=$day->modify('monday this week');
    return [$start->format('Y-m-d'),$start->modify('+6 days')->format('Y-m-d'),$start->modify('+3 days')];
}

function ckjw_integer(mixed $value, int $min, int $max): int {
    $n=filter_var($value,FILTER_VALIDATE_INT,['options'=>['min_range'=>$min,'max_range'=>$max]]);
    if ($n===false) throw new DomainException('Isi jumlah atau nomor wilayah dengan angka yang valid.');
    return $n;
}

function ckjw_counts(mixed $input): array {
    if (!is_array($input) || array_keys($input)!==range(0,6)) throw new DomainException('Isi ketujuh tatanan pemeriksaan.');
    $out=[];
    foreach ($input as $pair) {
        $checked=ckjw_integer($pair[0]??null,0,99999);
        $positive=ckjw_integer($pair[1]??null,0,$checked);
        $out[]=[$checked,$positive];
    }
    if (array_sum(array_column($out,0))<CKJW_MIN_BUILDINGS) {
        throw new DomainException('Minimal 50 bangunan diperiksa per RT dalam satu minggu.');
    }
    return $out;
}

function ckjw_image(array $file, int $maxBytes): string {
    if (($file['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_OK || ($file['size']??0)>$maxBytes ||
        !is_uploaded_file($file['tmp_name']??'')) throw new DomainException('Pilih gambar yang memenuhi batas ukuran.');
    $bytes=file_get_contents($file['tmp_name'],false,null,0,$maxBytes+1);
    $img=$bytes===false?false:@getimagesizefromstring($bytes);
    if (!$img || strlen($bytes)>$maxBytes || !in_array($img[2],[IMAGETYPE_JPEG,IMAGETYPE_PNG],true) ||
        $img[0]*$img[1]>12000000) throw new DomainException('Gunakan foto JPG atau PNG yang valid.');
    return $bytes;
}

function ckjw_lock(PDO $db, int $rw, string $monday): ?string {
    $db->prepare('INSERT INTO ckjw_periods(rw,monday) VALUES(?,?) ON DUPLICATE KEY UPDATE rw=rw')
        ->execute([$rw,$monday]);
    $q=$db->prepare('SELECT document FROM ckjw_periods WHERE rw=? AND monday=? FOR UPDATE');
    $q->execute([$rw,$monday]);
    $doc=$q->fetchColumn();
    return is_string($doc)?$doc:null;
}

function ckjw_rows(PDO $db, int $rw, string $monday): array {
    $q=$db->prepare('SELECT rt,officer,counts FROM ckjw_reports WHERE rw=? AND monday=? ORDER BY rt');
    $q->execute([$rw,$monday]);
    return array_map(static fn(array $r)=>[
        'rt'=>(int)$r['rt'],'officer'=>$r['officer'],'counts'=>json_decode($r['counts'],true,512,JSON_THROW_ON_ERROR),
    ],$q->fetchAll());
}

function ckjw_case_scope(bool $admin, ?array $actor): array {
    if ($admin) return ['1=1',[]];
    if (!$actor) throw new DomainException('Akun belum ditetapkan Admin Utama.');
    return $actor['role']==='jumantik_rw'
        ? ['rw=?',[$actor['rw']]]
        : ['uid=? AND rw=? AND rt=?',[$actor['uid'],$actor['rw'],$actor['rt']]];
}

function ckjw_kasipem(PDO $db, array $accounts): ?array {
    $uid=$db->query('SELECT uid FROM ckjw_kasipem WHERE slot=1')->fetchColumn();
    $account=$accounts[(string)$uid]??null;
    return ($account['role']??null)==='asn' ? $account : null;
}

function ckjw_review(PDO $db, int $rw, string $monday): array {
    $q=$db->prepare('SELECT * FROM ckjw_reviews WHERE rw=? AND monday=?');
    $q->execute([$rw,$monday]);
    return $q->fetch(PDO::FETCH_ASSOC)?:['status'=>'draft'];
}

function ckjw_inspections(PDO $db, int $rw, string $monday, int $rt): array {
    $q=$db->prepare('SELECT building,setting_id,inspected,positive,inspected_on FROM ckjw_inspections WHERE rw=? AND monday=? AND rt=? ORDER BY setting_id,building');
    $q->execute([$rw,$monday,$rt]);
    return $q->fetchAll(PDO::FETCH_ASSOC);
}

function ckjw_inspection_totals(array $inspections): array {
    $counts=array_fill(0,count(CKJW_SETTINGS),[0,0]);
    foreach ($inspections as $item) {
        if (!(int)$item['inspected']) continue;
        $i=(int)$item['setting_id'];
        $counts[$i][0]++;
        $counts[$i][1]+=(int)$item['positive'];
    }
    return $counts;
}
