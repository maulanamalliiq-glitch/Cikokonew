<?php
declare(strict_types=1);

function ckj_summary_period(string $month): array {
    $zone = new DateTimeZone('Asia/Jakarta');
    $today = new DateTimeImmutable('today', $zone);
    $start = DateTimeImmutable::createFromFormat('!Y-m', $month, $zone);
    if (!$start || $start->format('Y-m') !== $month || $month < '2020-01' || $month > $today->format('Y-m')) {
        throw new DomainException('Pilih bulan laporan yang valid.');
    }
    return [$start->format('Y-m-d'), $start->modify('first day of next month')->format('Y-m-d')];
}

function ckj_summary_db(): PDO {
    $file=dirname(__DIR__).'/ahli-waris/config.php';
    if (!is_readable($file)) throw new RuntimeException('Konfigurasi ringkasan belum tersedia.');
    $config=require $file;
    return new PDO('mysql:host='.$config['host'].';port='.($config['port']??3306).';dbname='.$config['database'].';charset=utf8mb4',
        $config['username'],$config['password'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
}

function ckj_public_summary(PDO $db, string $month): array {
    [$start, $end] = ckj_summary_period($month);
    $sources = [
        'ckjw_inspections' => ['inspected_on', 'COUNT(*), SUM(inspected), SUM(positive)'],
        'ckjw_dbd' => ['submitted_at', 'COUNT(*)'],
        'mobile_jumantik_reports' => ['created_at', 'COUNT(*)'],
        'mobile_jumantik_mandiri_2607' => ['created_at', 'COUNT(*)'],
        'mobile_civic_lpj' => ['created_at', 'COUNT(*)'],
        'mobile_reports' => ['created_at', "COUNT(*), SUM(kind='jumantik')"],
        'pppk_monthly_reports' => ['created_at', 'COUNT(*)'],
    ];
    $values = [];
    $catalog = $db->query('SELECT TABLE_NAME, COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE()')->fetchAll(PDO::FETCH_GROUP|PDO::FETCH_COLUMN);
    foreach ($sources as $table => [$dateColumn, $aggregate]) {
        if (!in_array($dateColumn, $catalog[$table] ?? [], true)) continue;
        $query = $db->prepare("SELECT $aggregate FROM $table WHERE $dateColumn>=? AND $dateColumn<?");
        $query->execute([$start, $end]);
        $values[$table] = array_map('intval', $query->fetch(PDO::FETCH_NUM) ?: []);
    }
    [$observations, $checked, $positive] = $values['ckjw_inspections'] ?? [0, 0, 0];
    [$general, $generalJumantik] = $values['mobile_reports'] ?? [0, 0];
    $jumantik = $observations + ($values['mobile_jumantik_reports'][0] ?? 0) + $generalJumantik + ($values['mobile_jumantik_mandiri_2607'][0] ?? 0);
    $dbd = $values['ckjw_dbd'][0] ?? 0;
    $other = $general - $generalJumantik + ($values['pppk_monthly_reports'][0] ?? 0) + ($values['mobile_civic_lpj'][0] ?? 0);
    return [
        'month'=>$month, 'total'=>$jumantik+$dbd+$other, 'jumantik'=>$jumantik, 'dbd'=>$dbd,
        'other'=>$other, 'checked'=>$checked, 'abj'=>$checked ? round(100*($checked-$positive)/$checked, 2) : null,
    ];
}
