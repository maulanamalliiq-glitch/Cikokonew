<?php
declare(strict_types=1);

/** Publication is separate from internal report review. Only curated text is public. */
function ck_activity_categories(): array {
    return [
        'jumantik' => 'Pemantauan Jumantik',
        'kerja_bakti' => 'Kerja Bakti',
        'kegiatan' => 'Kegiatan Wilayah',
        'fkdm' => 'FKDM',
        'lmk' => 'LMK',
        'posyandu' => 'Posyandu',
        'pkk' => 'PKK dan Dasawisma',
        'ppsu' => 'PPSU',
    ];
}

function ck_activity_schema(PDO $db): void {
    if($db->getAttribute(PDO::ATTR_DRIVER_NAME)==='sqlite'){
        $db->exec('CREATE TABLE IF NOT EXISTS mobile_activity_publications (
            source TEXT NOT NULL, report_id INTEGER NOT NULL, category TEXT NOT NULL,
            title TEXT NOT NULL, summary TEXT NOT NULL, review_id INTEGER NOT NULL,
            published_at TEXT NOT NULL, PRIMARY KEY(source,report_id)
        )');
        return;
    }
    $db->exec('CREATE TABLE IF NOT EXISTS mobile_activity_publications (
        source VARCHAR(16) NOT NULL,
        report_id BIGINT UNSIGNED NOT NULL,
        category VARCHAR(30) NOT NULL,
        title VARCHAR(140) NOT NULL,
        summary VARCHAR(1500) NOT NULL,
        review_id BIGINT UNSIGNED NOT NULL,
        published_at DATETIME NOT NULL,
        PRIMARY KEY (source,report_id),
        INDEX activity_public_category(category,published_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
}

function ck_activity_category(string $category): string {
    if ($category !== '' && !isset(ck_activity_categories()[$category])) {
        throw new InvalidArgumentException('Pilih jenis laporan yang tersedia.');
    }
    return $category;
}

function ck_activity_offset(mixed $value): int {
    $offset=filter_var($value,FILTER_VALIDATE_INT,['options'=>['min_range'=>0,'max_range'=>100000]]);
    if($offset===false) throw new InvalidArgumentException('Posisi daftar tidak valid.');
    return $offset;
}

function ck_activity_public(PDO $db, string $category, int $offset=0): array {
    ck_activity_schema($db);
    cikoko_gov_schema($db);
    // A later review supersedes publication. A general report returned to
    // processing through the legacy status API also leaves the public feed.
    $query=$db->prepare('SELECT p.category,p.title,p.summary,p.published_at
        FROM mobile_activity_publications p
        JOIN mobile_officer_reviews v ON v.id=p.review_id
          AND v.source=p.source AND v.report_id=p.report_id AND v.status="selesai"
        LEFT JOIN mobile_reports r ON p.source="report" AND r.id=p.report_id
        WHERE (? = "" OR p.category=?)
          AND (p.source<>"report" OR r.status="selesai")
          AND NOT EXISTS(SELECT 1 FROM mobile_officer_reviews n
            WHERE n.source=p.source AND n.report_id=p.report_id AND n.id>v.id)
        ORDER BY p.published_at DESC,p.source,p.report_id DESC LIMIT 51 OFFSET '.(int)$offset);
    // This also supports a fresh install before a report has been reviewed.
    $query->execute([$category,$category]);
    return $query->fetchAll(PDO::FETCH_ASSOC);
}

function ck_activity_list(PDO $db, string $category, ?string $owner, int $offset=0): array {
    ck_activity_schema($db);
    cikoko_gov_schema($db);
    $tables=['report'=>'mobile_reports','ppsu'=>'mobile_ppsu_reports','fkdm'=>'mobile_fkdm_reports'];
    $out=[];
    foreach($tables as $source=>$table) {
        if ($source!=='report' && $category!=='' && $source!==$category) continue;
        $columns=cikoko_gov_columns($db,$table);
        if (!in_array('user_id',$columns,true)) continue;
        $kind=$source==='report'?'r.kind':"'".$source."'";
        $status=$source==='report'?'r.status':'COALESCE(v.status,"masuk")';
        $args=[$source,$source];
        $where=['1=1'];
        if ($source==='report') {
            $kinds=array_keys(ck_activity_categories());
            $where[]='r.kind IN ('.implode(',',array_fill(0,count($kinds),'?')).')';
            array_push($args,...$kinds);
            if ($category!=='') {$where[]='r.kind=?';$args[]=$category;}
        }
        if ($owner!==null) {$where[]='r.user_id=?';$args[]=$owner;}
        if (in_array('deleted_at',$columns,true)) $where[]='r.deleted_at IS NULL';
        $privateText='NULL';
        // Owners receive status only. Admin can see the report text for review.
        if ($owner===null) {
            foreach (['notes','activity','description','keterangan'] as $field) {
                if (in_array($field,$columns,true)) {$privateText='r.'.$field;break;}
            }
        }
        $statement=$db->prepare("SELECT r.id,r.created_at,$kind AS category,$status AS status,
            $privateText AS report_text,p.title,p.summary,
            CASE WHEN p.review_id=v.id AND $status='selesai' THEN p.published_at END AS published_at
            FROM $table r
            LEFT JOIN mobile_officer_reviews v ON v.id=(
              SELECT MAX(m.id) FROM mobile_officer_reviews m WHERE m.source=? AND m.report_id=r.id)
            LEFT JOIN mobile_activity_publications p ON p.source=? AND p.report_id=r.id
            WHERE ".implode(' AND ',$where)." ORDER BY r.created_at DESC,r.id DESC LIMIT ".($offset+51));
        $statement->execute($args);
        foreach ($statement->fetchAll(PDO::FETCH_ASSOC) as $row) {
            if ($owner!==null) unset($row['report_text']);
            $out[]=$row+['source'=>$source];
        }
    }
    usort($out,static fn($a,$b)=>strcmp($b['created_at'],$a['created_at']) ?: $b['id']<=>$a['id']);
    return array_slice($out,$offset,51);
}

function ck_activity_decide(PDO $db, array $actor, array $body): array {
    if (($actor['user_role']??'')!=='admin') mobile_error('Hanya Admin Utama dapat menerbitkan laporan.',403);
    $source=$body['source']??null;
    $id=filter_var($body['id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
    $decision=$body['decision']??null;
    if (!in_array($source,['report','ppsu','fkdm'],true)||!$id
        ||!in_array($decision,['publish','reject','withdraw'],true)) {
        throw new InvalidArgumentException('Laporan atau tindakan tidak valid.');
    }
    $text=static fn($value,int $limit):string=>is_string($value)?mobile_text(strip_tags($value),$limit):'';
    $title=$text($body['title']??null,140);
    $summary=$text($body['summary']??null,1500);
    $reason=$text($body['reason']??null,800);
    if ($decision==='publish'&&($title===''||$summary==='')) {
        throw new InvalidArgumentException('Isi judul dan ringkasan yang disiapkan untuk publik.');
    }
    if ($decision==='reject'&&$reason==='') throw new InvalidArgumentException('Isi alasan penolakan.');

    ck_activity_schema($db);
    cikoko_gov_schema($db);
    $db->beginTransaction();
    try {
        $row=cikoko_gov_load($db,$source,$id);
        $category=$source==='report'?(string)($row['kind']??''):$source;
        if (!isset(ck_activity_categories()[$category])) {
            throw new InvalidArgumentException('Jenis laporan ini tidak tersedia untuk publikasi.');
        }
        $status=match($decision){'publish'=>'selesai','reject'=>'ditolak',default=>'proses'};
        if ($source==='report') {
            $db->prepare('UPDATE mobile_reports SET status=? WHERE id=?')->execute([$status,$id]);
        }
        $db->prepare('INSERT INTO mobile_officer_reviews
          (source,report_id,status,notes,actor_id,revision) VALUES (?,?,?,?,?,0)')
            ->execute([$source,$id,$status,$decision==='reject'?$reason:
                ($decision==='publish'?'Dikonfirmasi dan diterbitkan':'Publikasi ditarik'),$actor['user_id']]);
        $reviewId=$db->lastInsertId();
        if ($decision==='publish') {
            $db->prepare('DELETE FROM mobile_activity_publications WHERE source=? AND report_id=?')
                ->execute([$source,$id]);
            $db->prepare('INSERT INTO mobile_activity_publications
                (source,report_id,category,title,summary,review_id,published_at)
                VALUES (?,?,?,?,?,?,CURRENT_TIMESTAMP)')
                ->execute([$source,$id,$category,$title,$summary,$reviewId]);
        } else {
            $db->prepare('DELETE FROM mobile_activity_publications WHERE source=? AND report_id=?')
                ->execute([$source,$id]);
        }
        $db->commit();
    } catch(Throwable $error) {
        if ($db->inTransaction()) $db->rollBack();
        throw $error;
    }
    $message=match($decision){
        'publish'=>'Laporan disetujui. Ringkasan tersedia untuk publik.',
        'reject'=>'Laporan ditolak. Catatan: '.$reason,
        default=>'Publikasi ditarik untuk diperiksa kembali.',
    };
    if (!empty($row['user_id'])) {
        mobile_emit('progres_laporan','Pembaruan laporan kegiatan',$message,'personal',(string)$row['user_id']);
    }
    return ['ok'=>true,'message'=>$message];
}
