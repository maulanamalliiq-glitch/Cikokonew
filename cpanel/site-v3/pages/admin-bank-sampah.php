<?php
declare(strict_types=1);
// The dashboard reads the shared database. Membership writes use the authenticated portal gateway.
if (!function_exists('is_admin') || !is_admin()) { http_response_code(403); exit('Akses ditolak'); }
$bsError='';$bsSessions=[];$bsArchive=[];$bsTotals=['sessions'=>0,'kg'=>0,'rp'=>0];
try {
    $bsDb=ck_role_db();
    $bsRows=$bsDb->query('SELECT s.id,s.session_date,s.status,s.note,COUNT(e.id) AS entries,COALESCE(SUM(e.weight_kg),0) AS kg,COALESCE(SUM(e.amount_rp),0) AS rp FROM mobile_bank_sampah_sessions_2610 s LEFT JOIN mobile_bank_sampah_entries_2610 e ON e.session_id=s.id AND e.voided_at IS NULL GROUP BY s.id,s.session_date,s.status,s.note ORDER BY s.session_date DESC LIMIT 150');
    $bsSessions=$bsRows->fetchAll(PDO::FETCH_ASSOC);
    foreach ($bsSessions as $row) {$bsTotals['sessions']++;$bsTotals['kg']+=(float)$row['kg'];$bsTotals['rp']+=(int)$row['rp'];}
    try {$bsArchive=$bsDb->query('SELECT session_date,source_sheet,reported_weight_kg,reported_amount_rp FROM mobile_bank_sampah_archive_sessions_2026 ORDER BY session_date DESC LIMIT 100')->fetchAll(PDO::FETCH_ASSOC);}catch(Throwable $e){error_log('[Bank Sampah archive] '.$e->getMessage());}
} catch(Throwable $e) {error_log('[Bank Sampah admin web] '.$e->getMessage());$bsError='Data Bank Sampah belum dapat dibaca. Pastikan database dan tabel Bank Sampah tersedia.';}
?>
<section class="workspace-card"><div class="card-heading"><div><p class="eyebrow">BANK SAMPAH · DATA TERPADU</p><h2>Bank Sampah Kelurahan Cikoko</h2><p>Lihat rekap timbang, daftarkan anggota, dan tautkan arsip ke akun warga.</p></div></div>
<?php if($bsError):?><p class="admin-info-note" role="alert"><?=v3_h($bsError)?></p><?php else:?>
<div class="ck-bank-summary" style="display:flex;flex-wrap:wrap;gap:12px;margin:16px 0"><div class="workspace-card" style="padding:14px;flex:1;min-width:140px"><b><?=number_format($bsTotals['sessions'],0,',','.')?></b><p>Sesi terbaru (maks. 150)</p></div><div class="workspace-card" style="padding:14px;flex:1;min-width:140px"><b><?=number_format($bsTotals['kg'],3,',','.')?> kg</b><p>Total berat pada sesi ditampilkan</p></div><div class="workspace-card" style="padding:14px;flex:1;min-width:140px"><b>Rp <?=number_format($bsTotals['rp'],0,',','.')?></b><p>Total nominal pada sesi ditampilkan</p></div></div>
<div class="ck-bank-manage" data-bank-admin data-api="<?=v3_h(v3_path('kantor-api'))?>" data-csrf="<?=v3_h(csrf())?>">
  <div class="card-heading"><div><h3>Kelola anggota dan arsip</h3><p>Pilih akun Cikoko Smart yang aktif. Warga dapat melihat hasil timbangnya setelah terdaftar.</p></div></div>
  <noscript><p>Aktifkan JavaScript untuk menggunakan formulir Bank Sampah.</p></noscript>
  <div class="ck-bank-tools">
    <form data-bank-register class="ck-bank-form">
      <h4>Daftarkan akun warga</h4>
      <label>Cari warga<input type="search" data-bank-resident-search placeholder="Nama atau username"></label>
      <label>Akun warga<select data-bank-resident required disabled><option value="">Pilih akun warga</option></select></label>
      <button type="submit" class="button button-primary" disabled>Daftarkan anggota</button>
      <p data-bank-register-status role="status"></p>
    </form>
    <form data-bank-link class="ck-bank-form">
      <h4>Tautkan arsip penimbangan</h4>
      <label>Tahun arsip<select data-bank-year><option>2026</option><option>2025</option><option>2024</option></select></label>
      <label>Cari nama arsip<input type="search" data-bank-source-search placeholder="Nama pada arsip"></label>
      <label>Nama pada arsip<select data-bank-source required disabled><option value="">Pilih arsip</option></select></label>
      <label>Cari pemilik akun<input type="search" data-bank-owner-search placeholder="Nama atau username"></label>
      <label>Akun tujuan<select data-bank-owner required disabled><option value="">Pilih akun tujuan</option></select></label>
      <label class="ck-bank-confirm"><input type="checkbox" data-bank-confirm required> Saya sudah mencocokkan pemilik arsip dengan akun tujuan.</label>
      <button type="submit" class="button button-primary" disabled>Tautkan arsip</button>
      <p data-bank-link-status role="status"></p>
    </form>
  </div>
  <p data-bank-load-status role="status">Memuat anggota dan arsip…</p>
</div>
<script src="<?=v3_h(v3_path('assets/js/cikoko-bank-admin-2633.js'))?>" defer></script>
<link rel="stylesheet" href="<?=v3_h(v3_path('assets/cikoko-bank-admin-2633.css'))?>">
<h3>Transaksi per sesi</h3><div class="table-scroll"><table class="data-table"><thead><tr><th>Tanggal</th><th>Status</th><th>Entri</th><th>Berat</th><th>Nominal</th><th>Catatan</th></tr></thead><tbody>
<?php foreach($bsSessions as $s):?><tr><td><?=v3_h($s['session_date'])?></td><td><?=v3_h($s['status'])?></td><td><?=number_format((int)$s['entries'],0,',','.')?></td><td><?=number_format((float)$s['kg'],3,',','.')?> kg</td><td>Rp <?=number_format((int)$s['rp'],0,',','.')?></td><td><?=v3_h($s['note'])?></td></tr><?php endforeach;?>
<?php if(!$bsSessions):?><tr><td colspan="6">Belum ada sesi pada tabel transaksi aktif.</td></tr><?php endif;?></tbody></table></div>
<h3 style="margin-top:22px">Arsip Bank Sampah 2026</h3><div class="table-scroll"><table class="data-table"><thead><tr><th>Tanggal</th><th>Sumber arsip</th><th>Berat</th><th>Nominal</th></tr></thead><tbody><?php foreach($bsArchive as $a):?><tr><td><?=v3_h($a['session_date'])?></td><td><?=v3_h($a['source_sheet'])?></td><td><?=number_format((float)$a['reported_weight_kg'],3,',','.')?> kg</td><td>Rp <?=number_format((int)$a['reported_amount_rp'],0,',','.')?></td></tr><?php endforeach;?><?php if(!$bsArchive):?><tr><td colspan="4">Tidak ada arsip 2026 yang dapat ditampilkan.</td></tr><?php endif;?></tbody></table></div>
<?php endif;?></section>
