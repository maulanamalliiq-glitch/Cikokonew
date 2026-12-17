<?php
declare(strict_types=1);

function cikoko_asn_profiles(): array {
    return [
        'lurah'=>'Lurah','sekkel'=>'Sekkel','kasiekbang'=>'Kasiekbang','kasipem'=>'Kasipem',
        'kasikesra'=>'Kasikesra','staf_ekbang'=>'Staf ASN Ekbang',
        'staf_pem'=>'Staf ASN Pemerintahan','staf_kesra'=>'Staf ASN Kesra',
    ];
}

function cikoko_asn_schema(PDO $db): void {
    static $created=false;
    if ($created) return;
    $db->exec("CREATE TABLE IF NOT EXISTS mobile_asn_assignments (
      uid VARCHAR(80) PRIMARY KEY, profile VARCHAR(24) NOT NULL,
      position_slot VARCHAR(24) UNIQUE, assigned_at DATETIME NOT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $created=true;
}

function cikoko_asn_accounts(): array {
    $accounts=[];
    foreach (db_read('portal_users') as $row) {
        if (!is_array($row)||empty($row['active'])||!in_array($row['role']??null,['asn','lurah'],true)) continue;
        $uid=(string)($row['id']??'');
        if ($uid!=='') $accounts[$uid]=$row;
    }
    return $accounts;
}

function cikoko_asn_assignment(PDO $db,string $uid): ?string {
    cikoko_asn_schema($db);
    $q=$db->prepare('SELECT profile FROM mobile_asn_assignments WHERE uid=?');
    $q->execute([$uid]);
    $profile=$q->fetchColumn();
    return is_string($profile)&&isset(cikoko_asn_profiles()[$profile])?$profile:null;
}

function cikoko_asn_assign(PDO $db,string $uid,string $profile): void {
    $account=cikoko_asn_accounts()[$uid]??null;
    if (!$account) throw new DomainException('Pilih akun ASN atau Lurah yang aktif.');
    if ($profile!=='' && !isset(cikoko_asn_profiles()[$profile])) throw new DomainException('Penugasan ASN tidak valid.');
    if ($profile!=='' && $account['role']==='lurah' && $profile!=='lurah') throw new DomainException('Akun Lurah menggunakan penugasan Lurah.');
    cikoko_asn_schema($db);
    if ($profile==='') {
        $db->prepare('DELETE FROM mobile_asn_assignments WHERE uid=?')->execute([$uid]);
        return;
    }
    $slot=str_starts_with($profile,'staf_')?null:$profile;
    $db->beginTransaction();
    try {
        $q=$db->prepare('SELECT uid FROM mobile_asn_assignments WHERE position_slot=? FOR UPDATE');
        if ($slot!==null) {
            $q->execute([$slot]);
            $current=$q->fetchColumn();
            if ($current!==false && (string)$current!==$uid) throw new DomainException('Jabatan masih ditempati. Lepas penetapan lama terlebih dahulu.');
        }
        $db->prepare('DELETE FROM mobile_asn_assignments WHERE uid=?')->execute([$uid]);
        $db->prepare('INSERT INTO mobile_asn_assignments(uid,profile,position_slot,assigned_at) VALUES(?,?,?,UTC_TIMESTAMP())')
            ->execute([$uid,$profile,$slot]);
        $db->commit();
    } catch(Throwable $e) {
        if ($db->inTransaction()) $db->rollBack();
        if ($e instanceof PDOException && $e->getCode()==='23000') throw new DomainException('Jabatan baru saja ditetapkan untuk akun lain.');
        throw $e;
    }
}

function cikoko_asn_holder(PDO $db,string $profile,bool $lock=false): ?array {
    $q=$db->prepare('SELECT uid FROM mobile_asn_assignments WHERE position_slot=?'.($lock?' FOR UPDATE':''));
    $q->execute([$profile]);
    $uid=(string)$q->fetchColumn();
    return cikoko_asn_accounts()[$uid]??null;
}

function cikoko_asn_team(string $profile): string {
    return ['staf_ekbang'=>'kasiekbang','staf_pem'=>'kasipem','staf_kesra'=>'kasikesra'][$profile]??$profile;
}

function cikoko_asn_report_kinds(string $profile): array {
    $all=['kegiatan','kerja_bakti','fkdm','lmk','jumantik','posyandu','pkk','ppsu'];
    return match(cikoko_asn_team($profile)) {
        'lurah','sekkel','kasiekbang'=>$all,
        'kasipem'=>['kegiatan','kerja_bakti','fkdm','lmk'],
        'kasikesra'=>['kegiatan','jumantik','fkdm','lmk','posyandu','pkk','ppsu'],
        default=>[],
    };
}

function cikoko_asn_capability(string $profile,string $capability): bool {
    $team=cikoko_asn_team($profile);
    return match ($capability) {
        'reports:view','monitoring:view'=>true,
        'waris:view','archive:view'=>in_array($team,['lurah','sekkel','kasipem'],true),
        'waris:verify','reports:verify'=>$team==='kasipem',
        default=>false,
    };
}
