<?php
declare(strict_types=1);
require __DIR__.'/../cpanel/mobile-api/officer-identity.php';
function portal_roles(): array {return ['warga'=>1,'asn'=>1,'lurah'=>1,'admin_kelurahan'=>1,'rt'=>1,'jumantik_rt'=>1];}
function check(bool $value): void {if(!$value)throw new RuntimeException('Pemeriksaan verifikasi gagal.');}
$db=new PDO('mysql:host=127.0.0.1;port=3306;dbname=cikoko_test','root','local-test-only',
    [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$db->exec(file_get_contents(__DIR__.'/../cpanel/sql/migrate_officer_identity.sql'));
check(ck_identity_required('rt') && ck_identity_required('jumantik_rt'));
check(!ck_identity_required('asn') && !ck_identity_required('warga') && !ck_identity_required('admin_kelurahan'));
check(ck_identity_status($db,'synthetic-rt')['status']==='incomplete');
$db->exec("INSERT INTO cikoko_officer_identity (user_id,ktp,ktp_mime,selfie,selfie_mime)
    VALUES ('synthetic-rt','sample-ktp','image/png','sample-selfie','image/png')");
check(ck_identity_status($db,'synthetic-rt')['status']==='pending');
check(ck_identity_review($db,'synthetic-rt',1,'admin','approved',''));
check(!ck_identity_review($db,'synthetic-rt',1,'admin-second','rejected','Terlambat'));
check(ck_identity_status($db,'synthetic-rt')['has_profile']===true);
$db->exec("UPDATE cikoko_officer_identity SET revision=2,status='pending',selfie='new-selfie' WHERE user_id='synthetic-rt'");
check(!ck_identity_review($db,'synthetic-rt',1,'admin','approved',''));
check(ck_identity_review($db,'synthetic-rt',2,'admin-second','rejected','Foto tidak jelas'));
check(ck_identity_status($db,'synthetic-rt')['status']==='rejected');
check($db->query("SELECT profile_photo FROM cikoko_officer_identity WHERE user_id='synthetic-rt'")->fetchColumn()==='sample-selfie');
echo "Penyetujuan tunggal, revisi dan foto profil lama lulus.\n";
