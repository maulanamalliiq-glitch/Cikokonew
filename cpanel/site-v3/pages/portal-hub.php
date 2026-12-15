<?php
declare(strict_types=1);
require_once __DIR__.'/../modules/portal-gateway.php';
require_once __DIR__.'/../../includes/cikoko-design.php';
require_once __DIR__.'/../modules/jumantik-core.php';
$actor=ck_portal_actor();
if(!$actor){header('Location: '.v3_path('login'),true,303);exit;}
$role=(string)$actor['user_role'];
$isSuper=$role==='admin';
$catalog=[
 ['id'=>'overview','title'=>'Ringkasan dashboard','desc'=>'Akses cepat ke semua laporan dan layanan yang diizinkan','action'=>'','roles'=>'*','group'=>'Ringkasan'],
 ['id'=>'activity-history','title'=>'Status laporan kegiatan','desc'=>'Lihat status konfirmasi laporan dari website dan Android','action'=>'activity_mine','roles'=>'*','group'=>'Laporan'],
 ['id'=>'history','title'=>'Riwayat laporan saya','desc'=>'Riwayat permohonan dan laporan yang dikirim dari website/Android','action'=>'history','roles'=>'*','group'=>'Laporan'],
 ['id'=>'send-report','title'=>'Buat laporan kegiatan','desc'=>'Kirim laporan dengan foto bukti melalui layanan API yang sama','action'=>'','roles'=>'*','group'=>'Laporan'],
 ['id'=>'jumantik-recap','title'=>'Rekap & Verifikasi Jumantik RT/RW','desc'=>'Laporan masuk, foto, filter wilayah, dan persetujuan publikasi khusus Super Admin','action'=>'','roles'=>['admin'],'group'=>'Laporan'],
 ['id'=>'report-jumantik','title'=>'Laporan Jumantik RT/RW','desc'=>'Form khusus petugas Jumantik RT/RW dengan foto pemeriksaan','action'=>'','roles'=>['jumantik_rt','jumantik_rw'],'group'=>'Form Laporan'],
 ['id'=>'report-kegiatan','title'=>'Laporan Kegiatan','desc'=>'Kegiatan petugas dan wilayah dengan dokumentasi','action'=>'','permission'=>'report:kegiatan','roles'=>'*','group'=>'Form Laporan'],
 ['id'=>'report-fkdm','title'=>'Laporan FKDM','desc'=>'Kewaspadaan dini dan dokumentasi kegiatan','action'=>'','permission'=>'report:fkdm','roles'=>'*','group'=>'Form Laporan'],
 ['id'=>'report-lmk','title'=>'Laporan LMK','desc'=>'Dokumentasi kegiatan LMK','action'=>'','permission'=>'report:lmk','roles'=>'*','group'=>'Form Laporan'],
 ['id'=>'report-posyandu','title'=>'Laporan Posyandu','desc'=>'Kegiatan pelayanan Posyandu','action'=>'','permission'=>'report:posyandu','roles'=>'*','group'=>'Form Laporan'],
 ['id'=>'report-pkk','title'=>'Laporan Dasawisma / PKK','desc'=>'Kegiatan Dasawisma dan PKK','action'=>'','permission'=>'report:pkk','roles'=>'*','group'=>'Form Laporan'],
 ['id'=>'report-kerja_bakti','title'=>'Laporan Kerja Bakti','desc'=>'Kegiatan lingkungan dan kerja bakti','action'=>'','permission'=>'report:kerja_bakti','roles'=>'*','group'=>'Form Laporan'],
 ['id'=>'report-ppsu','title'=>'Laporan Kegiatan PPSU','desc'=>'Isi tim, tanggal, uraian dan tiga foto persis seperti modul PPSU Android','action'=>'v211_ppsu_list','permission'=>'report:ppsu','roles'=>['ppsu'],'group'=>'Form Laporan'],
 ['id'=>'report-monitor','title'=>'Monitoring laporan masuk','desc'=>'Pantau laporan lintas akun sesuai izin','action'=>'admin_reports','permission'=>'reports:view','roles'=>'*','group'=>'Laporan'],
 ['id'=>'officer-reports','title'=>'Verifikasi laporan petugas','desc'=>'Daftar laporan yang dapat diperiksa sesuai unit dan kewenangan','action'=>'officer_reports','permission'=>'reports:verify','roles'=>'*','group'=>'Laporan'],
 ['id'=>'territory','title'=>'Monitoring wilayah','desc'=>'Pemantauan laporan berdasarkan penugasan wilayah','action'=>'territory_monitoring','permission'=>'monitoring:view','roles'=>'*','group'=>'Laporan'],
 ['id'=>'pjlp-attendance','title'=>'Absensi & laporan harian PJLP','desc'=>'Rekap kehadiran, foto kemajuan 0/50/100%, shift dan dinas luar','action'=>'pjlp_self_dashboard','roles'=>['pjlp'],'group'=>'Pegawai'],
 ['id'=>'pjlp-monitor','title'=>'Rekap seluruh PJLP','desc'=>'Pemantauan bulanan PJLP sesuai lingkup supervisor/Admin','action'=>'pjlp_monitor_dashboard','roles'=>['admin','admin_kelurahan','asn'],'group'=>'Pegawai'],
 ['id'=>'pjlp-leave','title'=>'Cuti PJLP saya','desc'=>'Pengajuan, saldo, dan status cuti PJLP','action'=>'pjlp_me','roles'=>['pjlp'],'group'=>'Pegawai'],
 ['id'=>'pjlp-sick-admin','title'=>'Verifikasi Surat Sakit PJLP','desc'=>'Periksa foto surat dokter dan potong saldo cuti setelah disetujui','action'=>'pjlp_sick_list','roles'=>['admin','admin_kelurahan'],'group'=>'Pegawai'],
 ['id'=>'pjlp-leave-admin','title'=>'Pengajuan cuti PJLP','desc'=>'Monitoring, persetujuan Ekbang/Lurah dan pembatalan oleh Admin','action'=>'pjlp_list','roles'=>['admin','admin_kelurahan','asn','lurah'],'group'=>'Pegawai'],
 ['id'=>'pppk-attendance','title'=>'Absensi PPPK','desc'=>'Pencatatan kehadiran PPPK yang terpisah dari PJLP','action'=>'pppk_staff_attendance_me','roles'=>['pppk'],'group'=>'Pegawai'],
 ['id'=>'pppk-daily','title'=>'Laporan harian PPPK','desc'=>'Kegiatan dan laporan harian PPPK','action'=>'pppk_staff_attendance_me','roles'=>['pppk'],'group'=>'Pegawai'],
 ['id'=>'pppk-leave','title'=>'Cuti PPPK saya','desc'=>'Pengajuan dan status persetujuan bertahap','action'=>'pppk_staff_leave_me','roles'=>['pppk'],'group'=>'Pegawai'],
 ['id'=>'pppk-leave-admin','title'=>'Verifikasi cuti PPPK','desc'=>'Daftar pengajuan sesuai tahap Admin, Atasan, Lurah','action'=>'pppk_staff_leave_admin','roles'=>['admin','admin_kelurahan','asn','lurah'],'group'=>'Pegawai'],
 ['id'=>'pppk-performance','title'=>'Kinerja bulanan PPPK','desc'=>'Laporan bulanan dan proses persetujuan PDF','action'=>'pppk_list','roles'=>['pppk','admin','admin_kelurahan'],'group'=>'Pegawai'],
 ['id'=>'rt-rw','title'=>'Layanan surat RT/RW','desc'=>'Status surat dan riwayat persetujuan','action'=>'rt_rw_list','roles'=>['warga','rt','rw','admin','admin_kelurahan','asn','lurah'],'group'=>'Wilayah & Surat'],
 ['id'=>'lpj-recap','title'=>'Rekap keuangan LPJ','desc'=>'Rekap bulanan per jenis LPJ dan RW, khusus Lurah','action'=>'civic_recap','roles'=>['lurah'],'group'=>'Wilayah & Surat'],
 ['id'=>'lpj','title'=>'LPJ RT, RW dan LMK','desc'=>'Laporan pertanggungjawaban bendahara dan pejabat wilayah','action'=>'civic_list','roles'=>['admin','admin_kelurahan','asn','lurah','rt','rw','lmk','bendahara_rt','bendahara_rw'],'group'=>'Wilayah & Surat'],
 ['id'=>'waris','title'=>'Verifikasi ahli waris','desc'=>'Permohonan ahli waris sesuai otorisasi petugas','action'=>'officer_waris','permission'=>'waris:view','roles'=>'*','group'=>'Wilayah & Surat'],
 ['id'=>'archives','title'=>'Arsip digital','desc'=>'Daftar arsip pelayanan yang diizinkan','action'=>'archives','permission'=>'archive:view','roles'=>'*','group'=>'Wilayah & Surat'],
 ['id'=>'boarding','title'=>'Pendataan rumah kos','desc'=>'Kelola dan periksa rumah kos sesuai kewenangan','action'=>'boarding_list','roles'=>['rt','rw','admin','admin_kelurahan'],'group'=>'Layanan'],
 ['id'=>'chat-staff','title'=>'Inbox chat warga','desc'=>'Petugas yang ditunjuk Super Admin dapat membalas chat','action'=>'chat_threads','permission'=>'chat:reply','roles'=>'*','group'=>'Komunikasi'],
 ['id'=>'chat-user','title'=>'Chat dengan petugas','desc'=>'Kirim pesan dan lihat riwayat balasan','action'=>'chat','roles'=>'*','group'=>'Komunikasi','hideOnChatPermission'=>true],
 ['id'=>'events','title'=>'Notifikasi saya','desc'=>'Notifikasi pribadi, progres pengajuan, dan keputusan','action'=>'events','roles'=>'*','group'=>'Komunikasi'],
 ['id'=>'account-admin','title'=>'Semua akun & penambahan akun','desc'=>'Tambah akun untuk setiap role, aktif/nonaktif, email, reset password','action'=>'accounts_list','roles'=>['admin'],'group'=>'Super Admin'],
 ['id'=>'foundation','title'=>'Pemeriksaan fondasi 2629','desc'=>'Periksa struktur tabel dan kebutuhan migrasi; bukan uji tulis produksi','action'=>'foundation_status','roles'=>['admin'],'group'=>'Super Admin'],
 ['id'=>'role-access','title'=>'Hak akses seluruh role','desc'=>'Izin modul dan penunjukan petugas chat','action'=>'role_permissions','roles'=>['admin'],'group'=>'Super Admin'],
];
$groupOrder=['Ringkasan','Laporan','Form Laporan','Pegawai','Wilayah & Surat','Layanan','Komunikasi','Super Admin'];
$roleLabels=portal_roles();$roleLabels['admin']='Super Admin';
$ckPortalEmbedded=!empty($GLOBALS['ck_portal_embedded']);
if(!$ckPortalEmbedded)v3_page_start('Dashboard Terpadu');
?>
<?php if($ckPortalEmbedded):?>
<style id="ckp-admin-embedded-style">
/* Compact Super Admin: one navigation in the blue sidebar; module selection here. */
.admin-workspace .ckp-embedded{min-height:0;padding:0;background:transparent;max-width:100%}
.admin-workspace .ckp-embedded .ckp-hero{display:none}
.admin-workspace .ckp-embedded .ckp-layout{display:block;min-width:0}
/* Keep the original module buttons in the DOM for API permissions and actions. */
.admin-workspace .ckp-embedded .ckp-side{display:none!important}
.admin-workspace .ckp-embedded .ckp-content{min-width:0}
.admin-workspace .ckp-embedded .ckp-topstats{display:flex;align-items:center;justify-content:flex-end;gap:16px;margin:0 0 10px;padding:0 4px;background:none;border:0;box-shadow:none;min-height:0}
.admin-workspace .ckp-embedded .ckp-topstats>div{display:flex;gap:7px;align-items:center;flex:none;min-width:0;padding:0;background:transparent;border:0;box-shadow:none}
.admin-workspace .ckp-embedded .ckp-topstats>div:first-child{display:none}
.admin-workspace .ckp-embedded .ckp-topstats small{font-size:12px;color:#526a88}
.admin-workspace .ckp-embedded .ckp-topstats strong{font-size:12px;color:#155294;font-weight:750}
.admin-workspace .ckp-quickbar{display:grid;grid-template-columns:minmax(175px,1fr) minmax(245px,1.45fr) auto;align-items:end;gap:12px;margin-bottom:12px;padding:13px 15px;border:1px solid #dbe6f4;border-radius:14px;background:#fff;box-shadow:0 4px 18px rgba(15,51,97,.035)}
.admin-workspace .ckp-quickbar label{display:block;margin:0 0 6px;font-size:12px;font-weight:750;color:#254d79}
.admin-workspace .ckp-quickbar input,.admin-workspace .ckp-quickbar select{box-sizing:border-box;display:block;min-width:0;width:100%;height:42px;max-height:none;margin:0;padding:0 12px;border:1px solid #d9e5f4;border-radius:10px;background:#f8fbff;color:#163f68;font:inherit;font-size:13px;box-shadow:none}
.admin-workspace .ckp-quickbar input:focus-visible,.admin-workspace .ckp-quickbar select:focus-visible,.admin-workspace .ckp-quick-help summary:focus-visible{outline:2px solid #0864dc;outline-offset:2px}
.admin-workspace .ckp-quick-help{position:relative;align-self:center;margin-top:17px}
.admin-workspace .ckp-quick-help summary{list-style:none;cursor:pointer;white-space:nowrap;border:1px solid #d9e5f4;border-radius:10px;padding:11px 12px;color:#0c56a2;font-size:12px;font-weight:750;background:#f8fbff}
.admin-workspace .ckp-quick-help summary::-webkit-details-marker{display:none}
.admin-workspace .ckp-quick-help summary::before{content:'? ';font-weight:900}
.admin-workspace .ckp-quick-help ol{position:absolute;z-index:30;right:0;top:100%;width:min(360px,75vw);box-sizing:border-box;margin:8px 0 0;padding:14px 17px 14px 36px;line-height:1.75;font-size:13px;color:#244563;border:1px solid #d9e5f4;border-radius:12px;background:#fff;box-shadow:0 12px 28px rgba(15,51,97,.13)}
.admin-workspace .ckp-quickbar .ckp-quick-help small{display:block;margin-top:8px;font-size:11px;color:#6b7894}
.admin-workspace .ckp-embedded .ckp-content{padding:17px 20px}
.admin-workspace .ckp-embedded .ckp-view-head{margin-bottom:12px;padding-bottom:12px}
.admin-workspace .ckp-embedded .ckp-view-head h2{font-size:clamp(19px,2vw,23px);margin:2px 0 3px}
.admin-workspace .ckp-embedded .ckp-view-head p{font-size:13px;line-height:1.4;margin:0}
.admin-workspace .ckp-embedded .ckp-footnote{font-size:11px;margin:10px 4px}
@media(max-width:880px){.admin-workspace .ckp-quickbar{grid-template-columns:minmax(0,1fr) minmax(0,1fr)}.admin-workspace .ckp-quick-help{grid-column:1/-1;margin-top:0;justify-self:start}}
@media(max-width:570px){.admin-workspace .ckp-quickbar{grid-template-columns:1fr;padding:12px}.admin-workspace .ckp-quick-help{grid-column:auto}.admin-workspace .ckp-embedded .ckp-topstats{justify-content:flex-start;flex-wrap:wrap}.admin-workspace .ckp-embedded .ckp-content{padding:14px 12px}}
</style>
<link rel="stylesheet" href="<?=htmlspecialchars(v3_path('assets/cikoko-design-tokens.css'), ENT_QUOTES, 'UTF-8')?>">
<link rel="stylesheet" href="<?=htmlspecialchars(v3_path('assets/cikoko-design.css'), ENT_QUOTES, 'UTF-8')?>">
<?php endif;?>
<<?=$ckPortalEmbedded?'section':'main'?> id="<?=$ckPortalEmbedded?'ckp-admin-portal':'main'?>" data-ck-role="<?=htmlspecialchars(cikoko_design_role($role), ENT_QUOTES, 'UTF-8')?>" class="ckp-shell <?=$ckPortalEmbedded?'ckp-embedded':''?>" data-portal-api="<?=v3_h(v3_path('kantor-api'))?>"
  data-csrf="<?=v3_h(csrf())?>" data-user-name="<?=v3_h(v3_display_name())?>" data-role="<?=v3_h($role)?>"
  data-admin-url="<?=v3_h(v3_path('admin'))?>">
 <?php if(!$ckPortalEmbedded && !$isSuper):?>
<div style="margin:16px auto;max-width:1140px;padding:12px;border:1px solid #c8daed;background:#f5faff;border-radius:13px;display:flex;gap:10px;flex-wrap:wrap;align-items:center">
<?php if(ckj_is_staff($role)):?><a href="<?=v3_h(v3_path('jumantik-rt-rw'))?>" class="button button-primary">Laporan Jumantik RT/RW</a><?php endif;?>
<a href="<?=v3_h(v3_path('jumantik-mandiri'))?>" class="button button-outline">Jumantik Mandiri</a>
<a href="<?=v3_h(v3_path('berita-jumantik'))?>" class="button button-outline">Berita Jumantik Cikoko</a>
</div>
<?php endif;?>
<?php if(!$ckPortalEmbedded):?><section class="ckp-hero">
  <div><span class="ckp-kicker">PORTAL TERPADU · WEBSITE + APLIKASI</span>
   <h1>Halo, <?=v3_h(v3_display_name())?></h1>
   <p>Akun <?=v3_h($roleLabels[$role]??strtoupper($role))?> · Semua data diambil dari layanan yang juga digunakan aplikasi Cikoko Smart.</p>
  </div>
  <div class="ckp-shortcuts"><a href="<?=v3_h(v3_path())?>" class="ckp-ghost">Beranda publik</a>
    <?php if(!$isSuper):?><a href="<?=v3_h(v3_path('akun?tab=profile'))?>" class="ckp-ghost">Profil akun</a><a href="<?=v3_h(v3_path('akun?tab=history'))?>" class="ckp-ghost">Riwayat pengajuan lama</a><?php endif;?>
    <?php if($isSuper):?><a href="<?=v3_h(v3_path('admin'))?>" class="ckp-primary">Super Admin</a><?php endif;?></div>
 </section><?php endif;?>
 <div class="ckp-topstats" aria-label="Informasi portal">
    <div><small>Izin akun</small><strong id="ckp-permissions-count">Memuat…</strong></div>
    <div><small>Fitur tersedia</small><strong id="ckp-modules-count">Memuat…</strong></div>
    <div><small>Koneksi</small><strong id="ckp-api-status">Memeriksa…</strong></div>
 </div>
 <?php if($ckPortalEmbedded):?>
 <div class="ckp-quickbar" aria-label="Pilih pekerjaan">
   <div>
     <label for="ckp-quick-search">1. Cari menu</label>
     <input id="ckp-quick-search" type="search" placeholder="Contoh: cuti, laporan, akun" autocomplete="off">
   </div>
   <div>
     <label for="ckp-quick-module">2. Pilih pekerjaan</label>
     <select id="ckp-quick-module" aria-describedby="ckp-quick-hint"
       onchange="if(this.value==='jumantik-recap')window.location.assign(<?=v3_h(json_encode(v3_path('admin?section=laporan&module=jumantik-recap'),JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT))?>)">
       <option value="">Memuat menu sesuai izin akun…</option>
       <?php if($isSuper):?><option value="jumantik-recap">Rekap &amp; Verifikasi Jumantik RT/RW</option><?php endif; ?>
     </select>
   </div>
   <details class="ckp-quick-help">
     <summary>Cara menggunakan</summary>
     <ol>
       <li>Cari nama pekerjaan atau langsung pilih dari daftar.</li>
       <li>Formulir atau data akan muncul di bawah pilihan.</li>
       <li>Isi, periksa, lalu simpan sesuai tombol yang tersedia.</li>
       <li>Jika menu tidak ada, periksa hak akses akun di menu kiri.</li>
     </ol>
   </details>
 </div>
 <?php if($isSuper):?><p style="margin:0 0 12px;text-align:right;font-size:12px"><a href="<?=v3_h(v3_path('admin?section=laporan&module=jumantik-recap'))?>" class="button button-outline" onclick="window.location.assign(this.href);return false">Rekap &amp; Verifikasi Jumantik RT/RW →</a></p><?php endif;?>
 <?php endif;?>
 <div class="ckp-layout">
 <aside class="ckp-side" aria-label="Menu dashboard">
  <label class="ckp-search-label" for="ckp-search">Cari fitur</label>
  <input type="search" id="ckp-search" placeholder="Cuti, absensi, surat, akun…" autocomplete="off">
  <nav class="ckp-nav" aria-label="Modul portal">
  <?php foreach($groupOrder as $group):?>
    <details class="ckp-nav-group" data-group="<?=v3_h($group)?>" <?=$group==='Ringkasan'?'open':''?>><summary><?=v3_h($group)?></summary>
      <?php foreach($catalog as $module):if($module['group']!==$group)continue;
        if($isSuper && $module['id']==='history')continue;
        $roles=$module['roles'];if($roles!=='*'&&!in_array($role,$roles,true))continue;?>
        <button type="button" class="ckp-nav-item" data-module="<?=v3_h($module['id'])?>"
          data-action="<?=v3_h($module['action'])?>"
          data-permission="<?=v3_h($module['permission']??'')?>"
          data-hide-chat="<?=!empty($module['hideOnChatPermission'])?'1':'0'?>"
          data-description="<?=v3_h($module['desc'])?>" hidden><?=v3_h($module['title'])?></button>
      <?php endforeach;?></details>
  <?php endforeach;?></nav>
 </aside>
 <section class="ckp-content" aria-live="polite">
   <div class="ckp-view-head"><div><small id="ckp-breadcrumb">Portal Cikoko Smart</small><h2 id="ckp-title">Pilih layanan</h2><p id="ckp-description">Menu sesuai role dan izin akun Anda akan ditampilkan.</p></div>
   <div class="ckp-head-actions"><button type="button" id="ckp-refresh">Perbarui</button><button type="button" id="ckp-export" hidden>Ekspor CSV</button></div></div>
   <div id="ckp-alert" role="status" class="ckp-alert" hidden></div>
   <div id="ckp-workspace" class="ckp-workspace"><div class="ckp-loading">Memeriksa hak akses akun…</div></div>
 </section></div>
 <p class="ckp-footnote">Data tidak disalin ke database baru. Perubahan akun, laporan, chat, dan keputusan diteruskan ke API Cikoko dengan pemeriksaan hak akses server. Dokumen tertentu tetap mengikuti alur persetujuan pejabat.</p>
</<?=$ckPortalEmbedded?'section':'main'?>>
<?php if($isSuper): ?>
<script>
/* Route the single Super Admin Jumantik selector to its authenticated PHP view.
 * Capture first so older ckp scripts do not mistake it for a generic report form. */
(()=>{
  const dest=<?=json_encode(v3_path('admin?section=laporan&module=jumantik-recap'), JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT)?>;
  document.addEventListener('change',event=>{
    if(event.target?.id!=='ckp-quick-module' || event.target.value!=='jumantik-recap')return;
    event.stopImmediatePropagation();
    window.location.assign(dest);
  },true);
  document.addEventListener('click',event=>{
    const target=event.target?.closest?.('[data-module="jumantik-recap"]');
    if(!target)return;
    event.preventDefault();event.stopImmediatePropagation();
    window.location.assign(dest);
  },true);
})();
</script>
<?php endif; ?>
<?php
// Embed the actual asset URL explicitly: some deployed admin wrappers
// suppress v3_local_script in embedded/fragment rendering. Content hash also
// invalidates any old browser/CDN copy. No user data in the script.
$ckPortalJs=dirname(__DIR__,2).'/assets/js/cikoko-portal.js';
$ckPortalHash=is_file($ckPortalJs)?hash_file('sha256',$ckPortalJs):false;
$ckPortalSrc=v3_path('assets/js/cikoko-portal.js?v=2629-hotfix-'.substr((string)$ckPortalHash,0,16));
?>
<?php if(!$ckPortalHash):?>
<div role="alert" class="notice notice-error">File JavaScript portal tidak ditemukan di assets/js/cikoko-portal.js. Hubungi Admin.</div>
<?php else:?>
<script>
(()=>{
 const roots=document.querySelectorAll('.ckp-shell'),root=roots[roots.length-1];
 if(!root)return;
 const src=<?=json_encode($ckPortalSrc,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT)?>;
 function failed(){
  if(!root.isConnected||root.dataset.ckpState)return;
  const status=root.querySelector('#ckp-api-status'),count=root.querySelector('#ckp-modules-count'),workspace=root.querySelector('#ckp-workspace');
  if(status)status.textContent='Skrip belum berjalan';
  if(count)count.textContent='—';
  if(workspace){
   workspace.replaceChildren();
   const p=document.createElement('p');p.textContent='Skrip portal belum berhasil dimuat. Data tidak diubah.';
   const a=document.createElement('a');a.href=window.location.href;a.textContent='Muat ulang halaman penuh';a.className='button button-outline';
   workspace.append(p,a);
  }
 }
 // This also works when an older wrapper already loaded the portal.
 if(typeof window.__ckPortalBoot2629==='function')window.__ckPortalBoot2629();
 else {
   const script=document.createElement('script');script.src=src;
   script.addEventListener('load',()=>{if(typeof window.__ckPortalBoot2629==='function')window.__ckPortalBoot2629();else failed();});
   script.addEventListener('error',failed);
   document.head.append(script);
 }
 setTimeout(failed,12000);
})();
</script>
<!-- Explicit external fallback for full-page render, even if a wrapper does
     not execute the inline initialization script. The loader is idempotent. -->
<script src="<?=v3_h($ckPortalSrc)?>" defer></script>
<?php endif;?>
<noscript><p role="alert">Aktifkan JavaScript untuk memuat menu dan hak akses akun.</p></noscript>
<?php if(!$ckPortalEmbedded)v3_page_end();?>

