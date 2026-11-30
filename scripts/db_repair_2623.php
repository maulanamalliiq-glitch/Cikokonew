<?php
declare(strict_types=1);
/**
 * 2623: read-only inventory and guarded mobile_tokens repair for MariaDB.
 * CLI only; never deploy under public_html or call from an HTTP route.
 * No production records are exported, printed, or written into this repository.
 */

function ck2623_scalar(PDO $db,string $sql,array $args=[]): mixed {
    $q=$db->prepare($sql);$q->execute($args);return $q->fetchColumn();
}
function ck2623_rows(PDO $db,string $sql,array $args=[]): array {
    $q=$db->prepare($sql);$q->execute($args);return $q->fetchAll(PDO::FETCH_ASSOC);
}
function ck2623_columns(PDO $db,string $table): array {
    $rows=ck2623_rows($db,'SELECT COLUMN_NAME, COLUMN_TYPE, IS_NULLABLE, EXTRA
        FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=?',[$table]);
    $out=[];foreach($rows as $row)$out[$row['COLUMN_NAME']]=$row;return $out;
}
function ck2623_indexes(PDO $db,string $table): array {
    return ck2623_rows($db,'SELECT INDEX_NAME, NON_UNIQUE, SEQ_IN_INDEX, COLUMN_NAME
        FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=?
        ORDER BY INDEX_NAME,SEQ_IN_INDEX',[$table]);
}
function ck2623_unique_column(array $indexes,string $column,bool $primary=false): bool {
    $groups=[];foreach($indexes as $i)$groups[$i['INDEX_NAME']][]=$i;
    foreach($groups as $name=>$group){
        if($primary&&$name!=='PRIMARY')continue;
        if(count($group)===1&&(int)$group[0]['NON_UNIQUE']===0&&$group[0]['COLUMN_NAME']===$column)return true;
    }
    return false;
}
function ck2623_token_plan(PDO $db): array {
    $cols=ck2623_columns($db,'mobile_tokens');
    if(!$cols)return ['state'=>'missing','reason'=>'Table not found; use reviewed installation schema.'];
    $indexes=ck2623_indexes($db,'mobile_tokens');
    $id=$cols['id']??[];
    $healthy=ck2623_unique_column($indexes,'id',true)&&
        str_contains(strtolower((string)($id['EXTRA']??'')),'auto_increment')&&
        ck2623_unique_column($indexes,'token_hash');
    if($healthy)return ['state'=>'healthy','reason'=>'Required primary key, auto increment and unique token hash present.'];
    $expected=['id','token_hash','user_id','username','user_role','expires_at','created_at'];
    $actual=array_keys($cols);sort($expected);sort($actual);
    if($expected!==$actual||$indexes||($id['COLUMN_TYPE']??'')!=='bigint(20) unsigned'||
        ($id['IS_NULLABLE']??'')!=='NO'||
        strtolower((string)($cols['token_hash']['COLUMN_TYPE']??''))!=='char(64)'||
        ($cols['token_hash']['IS_NULLABLE']??'')!=='NO'){
        return ['state'=>'blocked','reason'=>'Schema differs from the audited unindexed MariaDB layout; manual review required.'];
    }
    $engine=ck2623_scalar($db,"SELECT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='mobile_tokens'");
    if(strcasecmp((string)$engine,'InnoDB')!==0)return ['state'=>'blocked','reason'=>'Unexpected storage engine.'];
    $refs=(int)ck2623_scalar($db,"SELECT COUNT(*) FROM information_schema.KEY_COLUMN_USAGE
        WHERE (REFERENCED_TABLE_SCHEMA=DATABASE() AND REFERENCED_TABLE_NAME='mobile_tokens')
           OR (TABLE_SCHEMA=DATABASE() AND TABLE_NAME='mobile_tokens' AND REFERENCED_TABLE_NAME IS NOT NULL)");
    $triggers=(int)ck2623_scalar($db,"SELECT COUNT(*) FROM information_schema.TRIGGERS
        WHERE EVENT_OBJECT_SCHEMA=DATABASE() AND EVENT_OBJECT_TABLE='mobile_tokens'");
    $count=(int)ck2623_scalar($db,'SELECT COUNT(*) FROM mobile_tokens');
    $nonzero=(int)ck2623_scalar($db,'SELECT COUNT(*) FROM mobile_tokens WHERE id<>0');
    $duplicate=(int)ck2623_scalar($db,'SELECT COUNT(*) FROM (SELECT token_hash FROM mobile_tokens GROUP BY token_hash HAVING COUNT(*)>1) AS duplicates');
    $malformed=(int)ck2623_scalar($db,"SELECT COUNT(*) FROM mobile_tokens WHERE token_hash NOT REGEXP '^[0-9A-Fa-f]{64}$'");
    $summary=['rows'=>$count,'nonzero_ids'=>$nonzero,'duplicate_hash_groups'=>$duplicate,'invalid_hashes'=>$malformed,'foreign_keys'=>$refs,'triggers'=>$triggers];
    if($refs||$triggers||$nonzero||$duplicate||$malformed)return ['state'=>'blocked','reason'=>'Unexpected dependencies or values; no changes permitted.']+$summary;
    return ['state'=>'repairable','reason'=>'Zero-only legacy IDs and distinct valid token hashes.']+$summary;
}
function ck2623_inventory(PDO $db): array {
    $rows=ck2623_rows($db,"SELECT t.TABLE_NAME,
      EXISTS(SELECT 1 FROM information_schema.STATISTICS s WHERE s.TABLE_SCHEMA=t.TABLE_SCHEMA AND s.TABLE_NAME=t.TABLE_NAME AND s.INDEX_NAME='PRIMARY') AS has_primary,
      EXISTS(SELECT 1 FROM information_schema.STATISTICS s WHERE s.TABLE_SCHEMA=t.TABLE_SCHEMA AND s.TABLE_NAME=t.TABLE_NAME) AS has_index,
      EXISTS(SELECT 1 FROM information_schema.COLUMNS c WHERE c.TABLE_SCHEMA=t.TABLE_SCHEMA AND c.TABLE_NAME=t.TABLE_NAME AND c.COLUMN_NAME='id') AS has_id,
      EXISTS(SELECT 1 FROM information_schema.COLUMNS c WHERE c.TABLE_SCHEMA=t.TABLE_SCHEMA AND c.TABLE_NAME=t.TABLE_NAME AND c.COLUMN_NAME='id' AND c.EXTRA LIKE '%auto_increment%') AS id_auto
      FROM information_schema.TABLES t WHERE t.TABLE_SCHEMA=DATABASE() AND t.TABLE_TYPE='BASE TABLE' ORDER BY t.TABLE_NAME");
    $signer=ck2623_columns($db,'mobile_rt_rw_signers');
    $missing=array_values(array_diff(['user_id','signature_name','stamp_name','created_at'],array_keys($signer)));
    return ['table_count'=>count($rows),
        'without_primary'=>array_values(array_column(array_filter($rows,fn($r)=>!(int)$r['has_primary']),'TABLE_NAME')),
        'without_indexes'=>array_values(array_column(array_filter($rows,fn($r)=>!(int)$r['has_index']),'TABLE_NAME')),
        'id_without_auto_increment'=>array_values(array_column(array_filter($rows,fn($r)=>(int)$r['has_id']&&!(int)$r['id_auto']),'TABLE_NAME')),
        'signer_columns_missing_for_github_route'=>$missing,
        'mobile_tokens'=>ck2623_token_plan($db)];
}
function ck2623_repair_tokens(PDO $db): array {
    $plan=ck2623_token_plan($db);
    if($plan['state']==='healthy')return $plan;
    if($plan['state']!=='repairable')throw new RuntimeException('Repair blocked by preflight.');
    // Requires external maintenance mode: all other writers must be stopped.
    // One InnoDB ALTER preserves every old row and legacy ID; no DROP/DELETE.
    // Retain legacy_id with default 0 so existing named-column inserts still work.
    $db->exec('ALTER TABLE mobile_tokens
      CHANGE COLUMN id legacy_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
      ADD COLUMN id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY FIRST,
      ADD UNIQUE KEY uq_mobile_token_hash (token_hash),
      ADD KEY idx_user (user_id),
      ADD KEY idx_token_expiry (expires_at)');
    $after=ck2623_token_plan($db);
    $remaining=(int)ck2623_scalar($db,'SELECT COUNT(*) FROM mobile_tokens');
    if($after['state']!=='healthy'||$remaining!==$plan['rows'])throw new RuntimeException('Post-check failed; keep maintenance mode and inspect backup.');
    return $after+['rows_before'=>$plan['rows'],'rows_after'=>$remaining];
}
function ck2623_main(array $args): int {
    if(PHP_SAPI!=='cli')return 1;
    $apply=in_array('--apply-tokens',$args,true);
    foreach(array_slice($args,1) as $arg)if(!in_array($arg,['--apply-tokens','--maintenance-confirmed'],true)){fwrite(STDERR,"Unknown argument.\n");return 2;}
    if($apply&&!in_array('--maintenance-confirmed',$args,true)){fwrite(STDERR,"Stop writers, verify a restore-tested backup, then explicitly confirm maintenance.\n");return 2;}
    $dsn=getenv('CIKOKO_DB_DSN');
    if(!$dsn||!str_starts_with($dsn,'mysql:')){fwrite(STDERR,"Set CIKOKO_DB_DSN, CIKOKO_DB_USER and CIKOKO_DB_PASSWORD locally.\n");return 2;}
    try{
        $db=new PDO($dsn,(string)getenv('CIKOKO_DB_USER'),(string)getenv('CIKOKO_DB_PASSWORD'),[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_EMULATE_PREPARES=>false]);
        $report=$apply?ck2623_repair_tokens($db):ck2623_inventory($db);
        echo json_encode($report,JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR)."\n";
        return 0;
    }catch(Throwable $e){
        // SQL exceptions may contain actual data; do not print them into CI logs.
        fwrite(STDERR,"Database check or repair failed; review privately. No automatic rollback of DDL.\n");return 1;
    }
}
if(PHP_SAPI==='cli'&&realpath((string)($_SERVER['SCRIPT_FILENAME']??''))===__FILE__)exit(ck2623_main($argv));
