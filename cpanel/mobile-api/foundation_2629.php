<?php
declare(strict_types=1);
/** Metadata-only readiness. No row data, no repair or automatic migration. */
function cikoko_foundation_contracts():array {
 return [
  'akun_sesi'=>['mobile_tokens'=>['id','token_hash','user_id','username','user_role','expires_at'],'mobile_auth_limits'=>['bucket','attempts','reset_at']],
  'notifikasi'=>['mobile_events'=>['id','category','audience','recipient','dispatched_at'],'mobile_devices'=>['id','user_id','fcm_token'],'mobile_event_reads'=>['user_id','event_id'],'mobile_event_deletes'=>['user_id','event_id']],
  'chat'=>['mobile_chat'=>['id','user_id','sender','message'],'mobile_chat_receipts'=>['user_id','admin_delivered_id','admin_read_id'],'mobile_chat_photos'=>['message_id','owner_id','stored_name']],
  'laporan'=>['mobile_reports'=>['id','user_id','kind','status'],'mobile_submission_areas'=>['source','report_id','rt','rw']],
  'cuti_pjlp'=>['pjlp_employees'=>['id','user_id'],'pjlp_leave_balances'=>['employee_id','leave_year','allowance_days','adjustment_days'],'pjlp_leave_requests'=>['id','employee_id','status','requested_days','official_number','pdf_sha256'],'pjlp_leave_approvals'=>['id','request_id','stage','decision'],'pjlp_leave_audit'=>['id','request_id','event_name'],'pjlp_officials'=>['id','user_id','title','qr_file']],
  'surat_sakit'=>['pjlp_sick_letters_2624'=>['id','user_id','status','photo'],'pjlp_sick_deductions_2625'=>['sick_id','employee_id']],
  'absensi_pjlp'=>['pj57_attendance'=>[],'pj57_schedules'=>[],'pj58_reports'=>[],'pj58_shifts'=>[]],
  'pppk'=>['pppk_monthly_reports'=>['id'],'pppk_monthly_photos'=>[],'pppk_staff_attendance'=>[],'pppk_staff_daily'=>[],'pppk_staff_leave_requests'=>['id'],'pppk_staff_leave_approvals'=>[]],
  'lpj'=>['mobile_civic_lpj'=>['id','user_id','kind','period','rt','rw','payload_json','status'],'mobile_civic_approvals'=>['id','lpj_id','action'],'mobile_civic_pins'=>['user_id','pin_hash'],'mobile_civic_revisions_2628'=>['id','lpj_id','old_payload']],
  'surat_rt_rw'=>['mobile_rt_rw_letters'=>['id','user_id','rt','rw','status','form_json','rt_approved_by','rw_approved_by']],
  'ahli_waris'=>['aw_applications'=>['id','account_id','status'],'aw_attachments'=>['id'],'aw_history'=>['id']],
  'jumantik'=>['mobile_jumantik_reports'=>['id'],'mobile_jumantik_mandiri_2607'=>['id']],
  'bank_sampah'=>['mobile_bank_sampah_members_2610'=>[],'mobile_bank_sampah_sessions_2610'=>[],'mobile_bank_sampah_entries_2610'=>[]],
  'rumah_kos'=>['mobile_boarding_houses'=>['id']],
  'ulasan'=>['mobile_app_reviews'=>['id']],
 ];
}
function cikoko_foundation_inventory(PDO $db):array {
 $q=$db->query("SELECT TABLE_NAME,COLUMN_NAME,COLUMN_KEY,EXTRA FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE()");
 $cols=[];
 foreach($q->fetchAll(PDO::FETCH_ASSOC) as $r)$cols[$r['TABLE_NAME']][$r['COLUMN_NAME']]=$r;
 $index=$db->query("SELECT TABLE_NAME,INDEX_NAME,NON_UNIQUE,GROUP_CONCAT(COLUMN_NAME ORDER BY SEQ_IN_INDEX) AS column_list FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() GROUP BY TABLE_NAME,INDEX_NAME,NON_UNIQUE");
 $unique=[];foreach($index->fetchAll(PDO::FETCH_ASSOC) as $i)if((int)$i['NON_UNIQUE']===0)$unique[$i['TABLE_NAME']][$i['column_list']]=true;
 $keys=['mobile_tokens'=>'token_hash','mobile_devices'=>'fcm_token','mobile_civic_pins'=>'user_id','pjlp_leave_balances'=>'employee_id,leave_year','pjlp_sick_deductions_2625'=>'sick_id'];
 $groups=[];$attention=0;
 foreach(cikoko_foundation_contracts() as $module=>$tables){
  $issues=[];
  foreach($tables as $table=>$required){
   if(!isset($cols[$table])){$issues[]=['table'=>$table,'state'=>'not_initialized'];continue;}
   $missing=array_values(array_diff($required,array_keys($cols[$table])));
   if($missing)$issues[]=['table'=>$table,'state'=>'missing_columns','columns'=>$missing];
   if(isset($keys[$table])&&!isset($unique[$table][$keys[$table]]))$issues[]=['table'=>$table,'state'=>'check_unique_key','columns'=>explode(',',$keys[$table])];
   if(in_array('id',$required,true)&&isset($cols[$table]['id'])){
    $id=$cols[$table]['id'];
    if($id['COLUMN_KEY']!=='PRI'||!str_contains(strtolower((string)$id['EXTRA']),'auto_increment'))
      $issues[]=['table'=>$table,'state'=>'check_primary_auto_increment'];
   }
  }
  if($module==='surat_rt_rw'){
   $signer=isset($cols['mobile_rt_rw_signers']['officer_id'])?'mobile_rt_rw_signers_2628':'mobile_rt_rw_signers';
   if(!isset($cols[$signer]['user_id'],$cols[$signer]['signature_name'],$cols[$signer]['stamp_name']))$issues[]=['table'=>$signer,'state'=>'not_initialized_or_legacy'];
  }
  if($issues)$attention++;
  $groups[]=['module'=>$module,'state'=>$issues?'needs_attention':'columns_checked','issues'=>$issues];
 }
 return ['ok'=>true,'foundation_release'=>'2629','database_connected'=>true,'modules_checked'=>count($groups),'modules_needing_attention'=>$attention,'items'=>$groups,'scope'=>'Metadata schema only; not proof of live writes or external services.'];
}
