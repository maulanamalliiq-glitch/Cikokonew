<?php
declare(strict_types=1);
require_once __DIR__.'/jumantik-weekly-core.php';
/** Existing identity only. Keep all unrelated fields and historical foreign keys. */
function ck2630_role_change(array $users,array $body,array $catalog,string $actor):array {
 $id=trim((string)($body['id']??''));$role=trim((string)($body['role']??''));$expected=(string)($body['expected_role']??'');
 if($actor!=='admin'||$id==='admin')throw new DomainException('Khusus Admin Utama; akun Admin Utama dilindungi.',403);
 if($id===''||strlen($id)>80||$role==='admin'||!isset($catalog[$role])||$expected==='')throw new DomainException('Akun atau role tidak valid.',422);
 $matches=[];foreach($users as $i=>$row)if(is_array($row)&&(string)($row['id']??'')===$id)$matches[]=$i;
 if(count($matches)!==1)throw new DomainException('Akun tidak ditemukan atau ID tidak unik.',409);
 $i=$matches[0];$row=$users[$i];$old=(string)($row['role']??'');
 if($old==='admin')throw new DomainException('Akun Admin Utama dilindungi.',403);
 if($old!==$expected)throw new DomainException('Role sudah berubah. Muat ulang daftar akun.',409);
 if($old===$role)throw new DomainException('Pilih role yang berbeda.',422);
 $rt=trim((string)($body['rt']??$row['rt']??''));$rw=trim((string)($body['rw']??$row['rw']??''));
 $needsRt=in_array($role,['rt','bendahara_rt','jumantik_rt'],true);
 $needsRw=$needsRt||in_array($role,['rw','bendahara_rw','lmk','jumantik_rw'],true);
 if($role==='jumantik_rw')$rt='';
 foreach(['RT'=>$rt,'RW'=>$rw] as $label=>$value){
  if($value!==''&&(!preg_match('/^[0-9]{1,3}$/D',$value)||(int)$value<1))throw new DomainException($label.' harus 1–3 angka positif.',422);
 }
 if(($needsRt&&$rt==='')||($needsRw&&$rw===''))throw new DomainException('Lengkapi wilayah RT/RW untuk jabatan ini.',422);
 if(in_array($role,['rt','rw','bendahara_rt','bendahara_rw'],true)&&!empty($row['active'])){
  foreach($users as $other){
   if((string)($other['id']??'')===$id||empty($other['active'])||($other['role']??'')!==$role)continue;
   if((int)($other['rw']??0)===(int)$rw&&(!$needsRt||(int)($other['rt']??0)===(int)$rt))throw new DomainException('Sudah ada petugas aktif dengan jabatan ini di wilayah tersebut.',409);
  }
 }
 $area=ckjw_account_area($role,$rt,$rw);
 if($role==='ppsu'&&!filter_var($row['email']??'',FILTER_VALIDATE_EMAIL))throw new DomainException('Akun PPSU perlu email aktif untuk OTP. Lengkapi profil email dahulu.',422);
 // Preserve resident profile and credentials. Only overwrite area if explicitly
 // provided, and keep historical roles in an append-only record on the account.
 $row['role']=$role;$row['department']=(string)$catalog[$role];
 if(array_key_exists('rt',$body)||$needsRt)$row['rt']=$rt;
 if(array_key_exists('rw',$body)||$needsRw)$row['rw']=$rw;
 if($area!==null)unset($row['jumantik_coordinator']);
 $history=$row['role_history']??[];if(!is_array($history))throw new DomainException('Riwayat role tidak valid; perlu pemeriksaan.',409);
 $history[]=['from'=>$old,'to'=>$role,'by'=>$actor,'at'=>date('c')];
 $row['role_history']=$history;$row['role_changed_at']=date('c');$users[$i]=$row;
 return ['users'=>$users,'id'=>$id,'old_role'=>$old,'role'=>$role,'area'=>$area];
}
function ck2630_role_dispatch(PDO $db,array $body,array $actor):void{
 if(($actor['user_role']??'')!=='admin'||($actor['user_id']??'')!=='admin')mobile_error('Khusus Admin Utama.',403);
 $fp=@fopen(data_path('portal_users'),'r+');
 if(!$fp||!flock($fp,LOCK_EX)){if($fp)fclose($fp);mobile_error('Data akun sedang digunakan.',503);}
 $original='';$changed=false;$error=null;$result=null;
 try{
  $original=stream_get_contents($fp);
  $users=json_decode($original,true,512,JSON_THROW_ON_ERROR);
  if(!is_array($users))throw new RuntimeException('Invalid account store');
  $result=ck2630_role_change($users,$body,portal_roles(),(string)$actor['user_id']);
  $json=json_encode($result['users'],JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR);
  $id=$result['id'];
  // Revoke before changing role. Old tokens cannot acquire the new role.
  $sync=$result['area']!==null||in_array($result['old_role'],['jumantik_rt','jumantik_rw'],true);
  if($sync)ckjw_schema($db);
  $db->beginTransaction();
  if($sync){
   $assigned=null;
   foreach($result['users'] as $entry)if((string)($entry['id']??'')===$id&&!empty($entry['active']))$assigned=$result['area'];
   ckjw_set_assignment($db,$id,$assigned);
  }
  foreach(['mobile_tokens','mobile_devices','mobile_password_otps'] as $table)$db->prepare('DELETE FROM '.$table.' WHERE user_id=?')->execute([$id]);
  $changed=true;rewind($fp);
  if(!ftruncate($fp,0)||fwrite($fp,$json)!==strlen($json)||!fflush($fp))throw new RuntimeException('Account write failed');
  $db->commit();
 }catch(Throwable $e){
  if($db->inTransaction())$db->rollBack();
  if($changed&&$original!==''){rewind($fp);ftruncate($fp,0);fwrite($fp,$original);fflush($fp);}
  $error=$e;
 }finally{flock($fp,LOCK_UN);fclose($fp);}
 if($error instanceof DomainException)mobile_error($error->getMessage(),$error->getCode());
 if($error){error_log('[Cikoko role update] '.$error->getMessage());mobile_error('Role belum dapat disimpan.',503);}
 mobile_json(['ok'=>true,'id'=>$result['id'],'old_role'=>$result['old_role'],'role'=>$result['role'],'login_required'=>true,'message'=>'Role diubah. Login ulang untuk memuat menu baru.']);
}
