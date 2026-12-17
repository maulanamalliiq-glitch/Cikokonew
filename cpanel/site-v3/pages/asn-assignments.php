<?php
declare(strict_types=1);
v3_require_account();
if (!is_admin()) {http_response_code(403);exit('Khusus Admin Utama.');}
require_once dirname(__DIR__,2).'/mobile-api/bootstrap.php';
require_once dirname(__DIR__,2).'/mobile-api/asn-assignment-core.php';
$db=mobile_db();
cikoko_asn_schema($db);
$error='';
if (($_SERVER['REQUEST_METHOD']??'GET')==='POST') {
    try {
        if (!v3_csrf_valid()) throw new DomainException('Sesi berakhir. Muat ulang halaman.');
        if (!is_string($_POST['uid']??null)||!is_string($_POST['profile']??null)) throw new DomainException('Penetapan tidak lengkap.');
        cikoko_asn_assign($db,$_POST['uid'],$_POST['profile']);
        v3_flash('success','Penugasan ASN tersimpan.');
        header('Location: '.v3_path('penugasan-asn'),true,303);exit;
    } catch (DomainException $e) {$error=$e->getMessage();}
    catch (Throwable $e) {error_log('[web ASN assignment] '.get_class($e));$error='Penugasan ASN belum tersimpan.';}
}
$assigned=$db->query('SELECT uid,profile FROM mobile_asn_assignments')->fetchAll(PDO::FETCH_KEY_PAIR);
v3_page_start('Penugasan ASN');
?>
<main id="main" class="civic-directory">
<h1>Penugasan ASN</h1>
<?php v3_flash_html(); if ($error!==''):?><p role="alert"><?=v3_h($error)?></p><?php endif;?>
<p>Pilih jabatan atau bidang bagi setiap akun aktif.</p>
<div class="civic-table-scroll"><table>
 <thead><tr><th scope="col">Akun</th><th scope="col">Penugasan</th></tr></thead><tbody>
 <?php foreach(cikoko_asn_accounts() as $id=>$account):?>
 <tr><th scope="row"><?=v3_h($account['name']??$id)?></th><td>
  <form method="post">
   <input type="hidden" name="csrf" value="<?=v3_h(csrf())?>">
   <input type="hidden" name="uid" value="<?=v3_h((string)$id)?>">
   <select name="profile" aria-label="Penugasan <?=v3_h($account['name']??$id)?>">
    <option value="">Belum ditetapkan</option>
    <?php foreach(cikoko_asn_profiles() as $key=>$label):
      if ($account['role']==='lurah'&&$key!=='lurah') continue;?>
    <option value="<?=v3_h($key)?>" <?=($assigned[$id]??null)===$key?'selected':''?>><?=v3_h($label)?></option>
    <?php endforeach;?>
   </select>
   <button class="button button-primary">Simpan</button>
  </form>
 </td></tr><?php endforeach;?>
 </tbody></table></div>
<a href="<?=v3_h(v3_path('admin?section=akun'))?>">Kembali ke akun petugas</a>
</main>
<?php v3_page_end();
