<?php
declare(strict_types=1);
require_once __DIR__.'/../scripts/db_repair_2623.php';
// Synthetic disposable MariaDB only. Do not run against a production database.
if(getenv('CIKOKO_DB_TEST')!=='1')throw new RuntimeException('Test opt-in required.');
$db=new PDO((string)getenv('CIKOKO_DB_DSN'),(string)getenv('CIKOKO_DB_USER'),(string)getenv('CIKOKO_DB_PASSWORD'),[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
if(ck2623_scalar($db,'SELECT DATABASE()')!=='cikoko_2623_test')throw new RuntimeException('Dedicated test database required.');
function db_check(bool $condition,string $message):void {if(!$condition)throw new RuntimeException($message);}
$db->exec('CREATE TABLE mobile_tokens (
 id BIGINT(20) UNSIGNED NOT NULL, token_hash CHAR(64) NOT NULL,
 user_id VARCHAR(80) NOT NULL, username VARCHAR(100) NOT NULL,
 user_role VARCHAR(40) NOT NULL, expires_at DATETIME NOT NULL,
 created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci');
$insert=$db->prepare('INSERT INTO mobile_tokens(id,token_hash,user_id,username,user_role,expires_at) VALUES (0,?,?,?,?,?)');
for($i=1;$i<=99;$i++)$insert->execute([hash('sha256','synthetic-token-'.$i),'fixture-'.$i,'fixture-'.$i,'warga','2030-01-01 00:00:00']);
$before=ck2623_rows($db,'SELECT token_hash,user_id,username,user_role,expires_at,created_at FROM mobile_tokens ORDER BY token_hash');
$plan=ck2623_token_plan($db);
db_check($plan['state']==='repairable'&&$plan['rows']===99,'Legacy token preflight failed');
db_check(in_array('mobile_tokens',ck2623_inventory($db)['without_primary'],true),'Inventory failed to identify unindexed table');
$insert->execute([hash('sha256','synthetic-token-1'),'fixture-duplicate','fixture-duplicate','warga','2030-01-01 00:00:00']);
db_check(ck2623_token_plan($db)['state']==='blocked','Duplicate token must block repair');
try{ck2623_repair_tokens($db);throw new LogicException('Repair should have been blocked');}catch(RuntimeException $e){db_check($e->getMessage()==='Repair blocked by preflight.','Unexpected repair error');}
$db->exec("DELETE FROM mobile_tokens WHERE user_id='fixture-duplicate'");
$result=ck2623_repair_tokens($db);
db_check($result['state']==='healthy'&&$result['rows_after']===99,'Repair result invalid');
$after=ck2623_rows($db,'SELECT token_hash,user_id,username,user_role,expires_at,created_at FROM mobile_tokens ORDER BY token_hash');
db_check($after===$before,'Existing token contents changed');
db_check((int)ck2623_scalar($db,'SELECT COUNT(DISTINCT id) FROM mobile_tokens')===99,'IDs not unique');
db_check((int)ck2623_scalar($db,'SELECT COUNT(*) FROM mobile_tokens WHERE id=0 OR legacy_id<>0')===0,'Legacy IDs not preserved or generated ID zero');
$login=$db->prepare('INSERT INTO mobile_tokens(token_hash,user_id,username,user_role,expires_at) VALUES (?,?,?,?,?)');
$login->execute([hash('sha256','synthetic-new'),'fixture-new','fixture-new','warga','2030-01-01 00:00:00']);
db_check((int)$db->lastInsertId()>99,'New login did not get a generated ID');
try{$login->execute([hash('sha256','synthetic-new'),'fixture-new','fixture-new','warga','2030-01-01 00:00:00']);throw new LogicException('Duplicate hash was accepted');}
catch(PDOException $e){db_check($e->getCode()==='23000','Unexpected duplicate check error');}
db_check(ck2623_repair_tokens($db)['state']==='healthy','Second repair must be a no-op');
db_check((int)ck2623_scalar($db,'SELECT COUNT(*) FROM mobile_tokens')===100,'Unexpected row count');
echo "MariaDB token migration regression passed.\n";


$db->exec('CREATE TABLE mobile_fkdm_reports (id BIGINT(20) UNSIGNED NOT NULL,user_id VARCHAR(80) NOT NULL,full_name VARCHAR(180) NOT NULL,member_number VARCHAR(80) NOT NULL,location VARCHAR(300) NOT NULL,activity TEXT NOT NULL,photos_json LONGTEXT NOT NULL,deleted_at DATETIME NULL,created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB');
$db->exec('CREATE TABLE mobile_ppsu_reports (id BIGINT(20) UNSIGNED NOT NULL,user_id VARCHAR(80) NOT NULL,name VARCHAR(180) NOT NULL,team VARCHAR(30) NOT NULL,work_date DATE NOT NULL,activity TEXT NOT NULL,photos_json LONGTEXT NOT NULL,created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,deleted_at DATETIME NULL) ENGINE=InnoDB');
$db->exec('CREATE TABLE mobile_news_comments (id BIGINT(20) UNSIGNED NOT NULL,news_id VARCHAR(80) NOT NULL,user_id VARCHAR(80) NOT NULL,display_name VARCHAR(160) NOT NULL,parent_id BIGINT(20) UNSIGNED NULL,body TEXT NOT NULL,hidden TINYINT(1) NOT NULL DEFAULT 0,created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB');
$db->exec('CREATE TABLE mobile_rt_rw_officer_audit (id BIGINT(20) UNSIGNED NOT NULL,actor_id VARCHAR(80) NOT NULL,officer_id VARCHAR(80) NOT NULL,previous_area VARCHAR(20) NOT NULL,new_area VARCHAR(20) NOT NULL,created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB');
$db->exec("INSERT INTO mobile_news_comments(id,news_id,user_id,display_name,body) VALUES(0,'fixture','fixture','fixture','fixture')");
db_check(ck2623_secondary_plan($db,'mobile_news_comments')['state']==='blocked','Nonempty report must be blocked');
try{ck2623_repair_secondary($db,'mobile_news_comments');throw new LogicException('Nonempty repair allowed');}
catch(RuntimeException $e){db_check($e->getMessage()==='Secondary repair blocked by preflight.','Unexpected rejection');}
$db->exec('DELETE FROM mobile_news_comments'); // disposable fixture only
foreach(['mobile_fkdm_reports','mobile_ppsu_reports','mobile_news_comments'] as $table){
    db_check(ck2623_secondary_plan($db,$table)['state']==='repairable','Empty fixture should be repairable');
    db_check(ck2623_repair_secondary($db,$table)['rows_after']===0,'Empty repair changed rows');
    db_check(ck2623_repair_secondary($db,$table)['state']==='healthy','Repeat repair must be a no-op');
}
$db->exec("INSERT INTO mobile_news_comments(news_id,user_id,display_name,body) VALUES('fixture','fixture','fixture','fixture')");
db_check((int)$db->lastInsertId()>0,'New comment should get generated ID');
$insert=$db->prepare('INSERT INTO mobile_rt_rw_officer_audit(id,actor_id,officer_id,previous_area,new_area) VALUES(0,?,?,?,?)');
for($i=1;$i<=6;$i++)$insert->execute(['actor','officer-'.$i,'01','02']);
$before=ck2623_rows($db,'SELECT actor_id,officer_id,previous_area,new_area,created_at FROM mobile_rt_rw_officer_audit ORDER BY officer_id');
db_check(ck2623_repair_secondary($db,'mobile_rt_rw_officer_audit')['rows_after']===6,'Officer audit row count changed');
$after=ck2623_rows($db,'SELECT actor_id,officer_id,previous_area,new_area,created_at FROM mobile_rt_rw_officer_audit ORDER BY officer_id');
db_check($after===$before,'Officer audit values changed');
db_check((int)ck2623_scalar($db,'SELECT COUNT(DISTINCT id) FROM mobile_rt_rw_officer_audit')===6,'Audit IDs not unique');
db_check((int)ck2623_scalar($db,'SELECT COUNT(*) FROM mobile_rt_rw_officer_audit WHERE legacy_id=0 AND id>0')===6,'Legacy IDs not preserved');
$db->exec("INSERT INTO mobile_rt_rw_officer_audit(actor_id,officer_id,previous_area,new_area) VALUES('actor','new','01','02')");
db_check((int)$db->lastInsertId()>6,'New audit ID not generated');
db_check(ck2623_repair_secondary($db,'mobile_rt_rw_officer_audit')['state']==='healthy','Second audit migration must not change data');
echo "Secondary repair regression passed.\n";


$db->exec('CREATE TABLE mobile_rt_rw_letters (id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,applicant_id VARCHAR(80) NOT NULL,applicant_name VARCHAR(160) NOT NULL,applicant_address VARCHAR(600) NOT NULL,rt CHAR(3) NOT NULL,rw CHAR(3) NOT NULL,rt_officer_id VARCHAR(80) NOT NULL,rw_officer_id VARCHAR(80) NOT NULL,subject VARCHAR(180) NOT NULL,notes TEXT NOT NULL,form_json LONGTEXT NULL,status VARCHAR(25) NOT NULL DEFAULT "menunggu_rt",created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP) ENGINE=InnoDB');
$db->exec('CREATE TABLE mobile_rt_rw_signers (officer_id VARCHAR(80) NOT NULL,officer_role VARCHAR(20) NOT NULL,signature_file VARCHAR(90) NOT NULL,stamp_file VARCHAR(90) NOT NULL,updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB');
$db->exec('CREATE TABLE mobile_rt_rw_letter_history (id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,letter_id BIGINT UNSIGNED NOT NULL,decision VARCHAR(25) NOT NULL,seal_hmac CHAR(64) NULL) ENGINE=InnoDB');
$legacy=ck2623_rt_rw_contract($db);
db_check($legacy['state']==='blocked'&&$legacy['legacy_history_present'],'Legacy RT/RW schema must block deployment');
db_check(in_array('user_id',$legacy['tables']['mobile_rt_rw_letters']['missing_columns'],true),'Applicant column mismatch not detected');
db_check(in_array('signature_file',$legacy['tables']['mobile_rt_rw_signers']['legacy_columns'],true),'Legacy signature column mismatch not detected');
db_check(ck2623_inventory($db)['rt_rw_contract']===$legacy,'Inventory missing RT/RW release gate');
db_check((int)ck2623_scalar($db,'SELECT COUNT(*) FROM mobile_rt_rw_letters')===0,'Read-only audit modified rows');
// Replace synthetic fixtures only, to test the repository schema independently.
$db->exec('DROP TABLE mobile_rt_rw_letters,mobile_rt_rw_signers');
$db->exec('CREATE TABLE mobile_rt_rw_letters (id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,user_id VARCHAR(80) NOT NULL,applicant_name VARCHAR(180) NOT NULL,rt CHAR(2) NOT NULL,rw CHAR(2) NOT NULL,subject VARCHAR(240) NOT NULL,notes TEXT NOT NULL,form_json LONGTEXT NOT NULL,status VARCHAR(30) NOT NULL DEFAULT "menunggu_rt",rt_approved_by VARCHAR(80) NULL,rw_approved_by VARCHAR(80) NULL,rt_approved_at DATETIME NULL,rw_approved_at DATETIME NULL,rt_note TEXT NULL,rw_note TEXT NULL,rt_signature_name VARCHAR(90) NULL,rt_stamp_name VARCHAR(90) NULL,rw_signature_name VARCHAR(90) NULL,rw_stamp_name VARCHAR(90) NULL,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP) ENGINE=InnoDB');
$db->exec('CREATE TABLE mobile_rt_rw_signers (user_id VARCHAR(80) PRIMARY KEY,signature_name VARCHAR(90) NOT NULL,stamp_name VARCHAR(90) NOT NULL,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP) ENGINE=InnoDB');
db_check(ck2623_rt_rw_contract($db)['state']==='columns_ready','Repository layout should pass column/key checks');
echo "RT/RW compatibility gate regression passed.\n";
