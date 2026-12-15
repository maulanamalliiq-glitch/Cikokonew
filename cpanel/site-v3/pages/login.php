<?php
if(v3_logged_in()){header('Location: '.v3_path(is_admin()?'admin':'akun'),true,303);exit;}
$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 if(!v3_csrf_valid()){$error='Sesi formulir berakhir. Muat ulang halaman.';}
 else{
  $username=trim((string)($_POST['username']??''));$password=(string)($_POST['password']??'');$admin=db_read('admin');
  if($username!==''&&hash_equals((string)($admin['username']??''),$username)&&password_verify($password,(string)($admin['password_hash']??''))){session_regenerate_id(true);unset($_SESSION['portal_uid'],$_SESSION['portal_role'],$_SESSION['portal_name'],$_SESSION['portal_department']);$_SESSION['admin']=true;$_SESSION['admin_credential_tag']=hash('sha256',(string)$admin['password_hash']);header('Location: '.v3_path('admin'),true,303);exit;}
  foreach(db_read('portal_users') as $u){if(($u['active']??false)&&hash_equals((string)($u['username']??''),$username)&&password_verify($password,(string)($u['password_hash']??''))){session_regenerate_id(true);unset($_SESSION['admin']);$_SESSION['portal_uid']=$u['id'];$_SESSION['portal_role']=$u['role'];$_SESSION['portal_name']=$u['name'];$_SESSION['portal_department']=$u['department']??'';header('Location: '.v3_path(($u['role']??'')==='admin_kelurahan'?'akun':'akun'),true,303);exit;}}
  $error='Username atau password tidak sesuai, atau akun belum aktif.';
 }
}
v3_page_start('Masuk ke akun');
?><main id="main" class="auth-page civic-auth"><aside class="auth-story"><a class="brand auth-brand" href="<?=v3_h(v3_path())?>"><img src="<?=v3_h(v3_path('assets/images/logo-cikoko-keren.jpg'))?>" alt=""><span><b>Kelurahan Cikoko</b><small>Kecamatan Pancoran · Jakarta Selatan</small></span></a><div><p class="eyebrow">RUANG LAYANAN DIGITAL</p><h1>Semua urusan warga, satu pintu.</h1><p>Gunakan akun Kelurahan Cikoko untuk melanjutkan pengajuan dan melihat informasi layanan.</p></div><a class="auth-back" href="<?=v3_h(v3_path())?>">← Kembali ke website</a></aside><section class="auth-form"><div class="auth-heading"><p class="eyebrow">AKUN CIKOKO</p><h2>Masuk</h2><p>Masuk menggunakan username dan password akun Anda.</p></div><?php if($error):?><div class="notice notice-error" role="alert"><?=v3_h($error)?></div><?php endif;?><form method="post" class="form-stack"><input type="hidden" name="csrf" value="<?=v3_h(csrf())?>"><label>Username<input name="username" autocomplete="username" required autofocus></label><label>Password<input type="password" name="password" autocomplete="current-password" required></label><button class="button button-primary button-wide" type="submit">Masuk ke akun <span>→</span></button></form><p class="auth-switch">Belum punya akun warga? <a href="<?=v3_h(v3_path('daftar'))?>">Daftar di sini</a></p></section></main><?php v3_page_end();
