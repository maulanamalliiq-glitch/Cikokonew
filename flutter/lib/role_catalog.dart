// Cikoko v205: katalog tampilan role. Izin final selalu divalidasi oleh PHP API.
class RoleFeature {
  final String title, description, route;
  final String? capability;
  final bool connected;
  const RoleFeature(this.title, this.description, this.route, {this.capability, this.connected = true});
}
const roleNames = <String,String>{
  'admin': 'Admin Utama', 'admin_kelurahan': 'Admin Kelurahan',
  'lurah': 'Lurah', 'asn': 'ASN / PNS', 'pppk': 'PPPK', 'pjlp': 'PJLP',
  'ptsp': 'PTSP', 'sosial': 'Sosial / Kesejahteraan Rakyat', 'dukcapil': 'Dukcapil', 'rt': 'RT', 'rw': 'RW',
  'bendahara_rt': 'Bendahara RT', 'bendahara_rw': 'Bendahara RW',
  'fkdm': 'FKDM', 'lmk': 'LMK', 'jumantik_rt': 'Jumantik RT',
  'jumantik_rw': 'Kordinator JRW', 'dasawisma': 'Dasawisma', 'pkk': 'PKK',
  'posyandu': 'Posyandu', 'ppsu': 'PPSU', 'warga': 'Warga',
};
const roleFeatures = <String,RoleFeature>{
 'activity_public': RoleFeature('Publikasi Kegiatan','Ringkasan laporan yang disetujui','Publikasi Kegiatan'),
 'activity_admin': RoleFeature('Konfirmasi Publikasi Laporan','Periksa dan terbitkan ringkasan publik','Konfirmasi Publikasi Laporan'),
  'news': RoleFeature('Berita & Kegiatan','Informasi dan kegiatan kelurahan','Berita & Kegiatan'),
  'announcements': RoleFeature('Pengumuman','Informasi resmi pelayanan dan warga','Pengumuman'),
  'services': RoleFeature('Layanan Masyarakat','Pilih pelayanan yang dibutuhkan','Layanan Online'),
  'gallery': RoleFeature('Galeri','Dokumentasi kegiatan Cikoko','Galeri'),
  'waris': RoleFeature('Surat Ahli Waris','Ajukan surat secara daring','Surat Ahli Waris',capability:'waris:create'),
  'waris_requirements': RoleFeature('Persyaratan Ahli Waris','Daftar dokumen persyaratan pelayanan','Persyaratan Ahli Waris'),
  'surat_pengantar': RoleFeature('Surat Pengantar RT/RW','Pengajuan otomatis sesuai RT/RW profil','Surat Pengantar RT/RW'),
  'ttd_stempel': RoleFeature('TTD & Stempel','Unggah tanda tangan dan cap petugas yang berwenang','TTD & Stempel'),
  'boarding_houses': RoleFeature('Pendataan Rumah Kos','Catat rumah kos dan verifikasi data wilayah','Pendataan Rumah Kos'),
  'surat_wilayah': RoleFeature('Surat Wilayah','Verifikasi permohonan dari wilayah tugas','Surat Wilayah'),
  'wilayah_ketua': RoleFeature('Wilayah Ketua RT/RW','Tetapkan wilayah akun Ketua RT/RW resmi','Wilayah Ketua RT/RW',capability:'role:manage'),
  'history': RoleFeature('Riwayat Pengajuan','Status surat dan laporan Anda','Riwayat'),
  'jumantik': RoleFeature('Jumantik Mandiri','Pelaporan mandiri dengan format warga terpisah','Jumantik Mandiri'),
  'jumantik_rt_rw': RoleFeature('Laporan Jumantik RT/RW','Foto pemeriksaan dengan koordinator dan wilayah akun','Laporan Jumantik RT/RW'),
  'jumantik_news': RoleFeature('Berita Jumantik Cikoko','Hasil pemeriksaan lingkungan yang dipublikasikan','Berita Jumantik Cikoko'),
  'jumantik_mandiri_news': RoleFeature('Berita Jumantik Mandiri Warga','Hasil laporan mandiri yang telah diverifikasi','Berita Jumantik Mandiri Warga'),
  'jumantik_mandiri_review': RoleFeature('Verifikasi Jumantik Mandiri','Verifikasi dan publikasi laporan mandiri warga','Verifikasi Jumantik Mandiri',capability:'role:manage'),
  'jumantik_review': RoleFeature('Verifikasi Jumantik','Periksa foto, lokasi dan terbitkan laporan Jumantik','Verifikasi Jumantik',capability:'role:manage'),
  'kegiatan': RoleFeature('Laporan Kegiatan','Kirim laporan dan foto kegiatan','Laporan Kegiatan',capability:'report:kegiatan'),
  'lpj_recap': RoleFeature('Rekap Keuangan LPJ','Rekap bulanan seluruh wilayah','Rekap Keuangan LPJ'),
  'lpj_rt': RoleFeature('Laporan LPJ RT','Keuangan, persetujuan Ketua dan Bendahara RT','Laporan LPJ RT'),
  'lpj_rw': RoleFeature('Laporan LPJ RW','Keuangan, persetujuan Ketua dan Bendahara RW','Laporan LPJ RW'),
  'lpj_lmk': RoleFeature('Laporan LPJ LMK','Dua pilihan: LPJ LMK Modul A dan Modul B','Laporan LPJ LMK'),
  'fkdm': RoleFeature('Laporan FKDM','Kewaspadaan dini dan dokumentasi','Laporan FKDM',capability:'report:fkdm'),
  'lmk': RoleFeature('Laporan LMK','Musyawarah dan aspirasi warga','Laporan LMK',capability:'report:lmk'),
  'posyandu': RoleFeature('Laporan Posyandu','Dokumentasi kegiatan pelayanan','Laporan Posyandu',capability:'report:posyandu'),
  'dasawisma': RoleFeature('Laporan Dasawisma','Kegiatan dan pendataan keluarga','Laporan Dasawisma',capability:'report:pkk'),
  'pjlp_2557': RoleFeature('Absensi dan Kinerja PJLP','Absensi, pekerjaan dan rekap bulanan','Absensi dan Kinerja PJLP'),
  'attendance_staff': RoleFeature('Kehadiran','Absensi shift masuk dan pulang dengan lokasi serta foto','Absensi dan Kinerja PJLP'),
  'performance_pjlp': RoleFeature('Kinerja Bulanan','Laporan pekerjaan dan rekap PJLP','Absensi dan Kinerja PJLP'),
  'leave_pjlp': RoleFeature('Cuti Pegawai','Pengajuan cuti dan riwayat cuti PJLP','Cuti PPSU'),
  'leave_ppsu': RoleFeature('Cuti Saya','Pengajuan dan cetak surat cuti PPSU','Cuti PPSU'),
  'leave_admin': RoleFeature('Kelola Cuti PPSU','Pegawai, saldo, QR pimpinan dan verifikasi','Kelola Cuti PPSU'),
  'leave_approval': RoleFeature('Persetujuan Cuti PPSU','Keputusan cuti sesuai kewenangan pejabat','Persetujuan Cuti PPSU'),
  'ppsu': RoleFeature('Laporan PPSU','Foto kegiatan kebersihan dan pekerjaan','Laporan PPSU',capability:'report:ppsu'),
  'bakti': RoleFeature('Kerja Bakti','Dokumentasi kerja bakti wilayah','Laporan Kerja Bakti',capability:'report:kerja_bakti'),
  'verify': RoleFeature('Verifikasi Laporan','Tinjau dan ubah status permohonan','Verifikasi Laporan',capability:'reports:view'),
  'verify_waris': RoleFeature('Verifikasi Ahli Waris','Verifikasi khusus dokumen Surat Ahli Waris','Verifikasi Ahli Waris',capability:'reports:view'),
  'verify_kegiatan': RoleFeature('Laporan Kegiatan','Pantau dan verifikasi laporan kegiatan selain Ahli Waris','Laporan Kegiatan Admin',capability:'reports:view'),
  'chat_admin': RoleFeature('Pesan Masuk','Balas percakapan warga','Pesan Masuk',capability:'chat:reply'),
  'news_add': RoleFeature('Tambah Berita','Publikasikan berita dari aplikasi','Tambah Berita',capability:'content:create'),
  'announce_add': RoleFeature('Tambah Pengumuman','Publikasikan pengumuman baru','Tambah Pengumuman',capability:'content:create'),
  'archive_add': RoleFeature('Tambah Arsip Ahli Waris','Catat nomor dan tahun surat lama','Tambah Arsip Ahli Waris',capability:'archive:create'),
  'archive_list': RoleFeature('Arsip Ahli Waris','Cari arsip tahun sebelumnya','Arsip Ahli Waris',capability:'archive:view'),
  'role_manage': RoleFeature('Hak Akses Role','Izinkan atau batasi akses petugas','Hak Akses Role',capability:'role:manage'),
  'accounts_manage': RoleFeature('Kelola Akun Petugas','Tambah akun Ketua/Bendahara RT/RW dan petugas lainnya','Kelola Akun Petugas',capability:'role:manage'),
  'push_manage': RoleFeature('Push Notifikasi','Kirim notifikasi dan pantau antrean Firebase','Push Notifikasi',capability:'content:create'),
  'pages_manage': RoleFeature('Kelola Semua Halaman','Pusat CMS beranda, berita, profil, inovasi dan seluruh konten publik','Kelola Semua Halaman',capability:'content:create'),
  'reviews_manage': RoleFeature('Rekap Ulasan','Detail penilaian pengguna dan cetak PDF','Rekap Ulasan',capability:'content:create'),
  'services_manage': RoleFeature('Kelola Layanan Terpadu','Atur logo, judul, keterangan dan tautan layanan warga','Kelola Layanan Terpadu',capability:'role:manage'),
  'bendahara_manage': RoleFeature('Manajemen Bendahara RT/RW','Khusus Admin Utama: akun, wilayah, status Bendahara RT dan RW','Manajemen Bendahara RT/RW',capability:'role:manage'),
  'jumantik_detail_monitor': RoleFeature('Pemantauan Laporan Jumantik','Lihat laporan RT/RW dan Mandiri','Pemantauan Laporan Jumantik'),
  'jumantik_monitor': RoleFeature('Monitoring Wilayah','Rekap mingguan RT dan jumlah laporan DBD','Monitoring Wilayah'),
  'jumantik_dbd': RoleFeature('Laporan Kasus DBD','Kirim laporan dan foto surat rumah sakit','Laporan Kasus DBD'),
  'monitor': RoleFeature('Monitoring Wilayah','Ringkasan seluruh laporan wilayah','Monitoring Wilayah',connected:false),
  'approval': RoleFeature('Persetujuan Lurah','Persetujuan dokumen resmi','Persetujuan Lurah',connected:false),
  'attendance': RoleFeature('Kehadiran','Absensi pegawai dan jadwal','Kehadiran',connected:false),
  'roster': RoleFeature('Jadwal Piket & Dinas','Jadwal tugas harian pegawai','Jadwal Piket',connected:false),
  'bank_sampah': RoleFeature('Bank Sampah Cikoko','Hasil timbang, petugas PJLP, anggota dan rekap tahunan','Bank Sampah Cikoko'),
  'pppk_attendance': RoleFeature('Kehadiran','Shift dan bukti kegiatan PPPK sendiri','Kehadiran PPPK'),
  'pppk_leave': RoleFeature('Cuti Pegawai','Pengajuan dan riwayat cuti PPPK sendiri','Cuti PPPK'),
  'pppk_leave_admin': RoleFeature('Kelola Cuti PPPK','Jatah dan persetujuan cuti PPPK','Kelola Cuti PPPK'),
  'performance_pppk': RoleFeature('Kinerja Bulanan','Laporan kinerja PPPK bulanan','Kinerja PPPK'),
  'performance': RoleFeature('Kinerja Bulanan','Rekap kinerja PJLP / PPPK','Kinerja',connected:false),
  'leave': RoleFeature('Cuti Pegawai','Pengajuan dan rekap cuti','Cuti',connected:false),
  'protap': RoleFeature('PROTAP','Verifikasi pengaturan lampu piket','PROTAP',connected:false),
  'civil': RoleFeature('KTP & Kartu Keluarga','Layanan adminduk melalui petugas','Kependudukan',connected:false),
  'family': RoleFeature('Pendataan Keluarga','Pendataan Dasawisma wilayah','Pendataan Keluarga',connected:false),
  'staff_ptsp_guide': RoleFeature('Alur Pelayanan PTSP','Tugas verifikasi layanan dan batas kewenangan PTSP','Alur PTSP'),
  'staff_social_guide': RoleFeature('Alur Unit Sosial','Panduan kerja unit sosial dan pelaporan kegiatan','Alur Sosial'),
  'staff_asn_guide': RoleFeature('Alur ASN','Verifikasi laporan dan persetujuan atasan langsung','Alur Kerja ASN'),
  'profile': RoleFeature('Profil Akun','Identitas dan data akun','Profil'),
};
const roleMenus = <String,List<String>>{
 'admin':['jumantik_mandiri_review','jumantik_review','pppk_leave_admin','reviews_manage','pjlp_2557','performance_pppk','leave_admin','push_manage','pages_manage','bendahara_manage','accounts_manage','services_manage','lpj_rt','lpj_rw','wilayah_ketua','surat_wilayah','verify_waris','verify_kegiatan','chat_admin','news_add','announce_add','archive_add','archive_list','role_manage','news','announcements','gallery','services','bank_sampah'],
 'admin_kelurahan':['pppk_leave_admin','reviews_manage','performance_pppk','leave_admin','leave_approval','push_manage','pages_manage','lpj_rt','lpj_rw','surat_wilayah','verify','archive_add','archive_list','news_add','announce_add','chat_admin','news','announcements','services','bank_sampah'],
 'lurah':['lpj_recap','lpj_rt','lpj_rw','lpj_lmk','surat_wilayah','pppk_leave_admin','leave_approval','verify','archive_list','approval','monitor','protap','performance','news','announcements','bank_sampah'],
 'asn':['staff_asn_guide','lpj_rt','lpj_rw','surat_wilayah','pppk_leave_admin','pjlp_2557','leave_approval','verify','archive_list','monitor','kegiatan','news','announcements','bank_sampah'],
 'pppk':['pppk_attendance','performance_pppk','pppk_leave','kegiatan','history','news','bank_sampah'],
 'pjlp':['attendance_staff','performance_pjlp','leave_pjlp','kegiatan','protap','history','bank_sampah'],
 'ptsp':['staff_ptsp_guide','verify','archive_list','kegiatan','history','services','announcements'],
 'sosial':['staff_social_guide','kegiatan','history','services','news','announcements'],
 'dukcapil':['civil','kegiatan','history','services','announcements'],
 'rt':['boarding_houses','ttd_stempel','surat_wilayah','lpj_rt','bakti','jumantik','history','news','announcements'],
 'rw':['boarding_houses','ttd_stempel','surat_wilayah','lpj_rw','lpj_rt','bakti','monitor','history','news','announcements'],
 'bendahara_rt':['lpj_rt','history','news','announcements'],
 'bendahara_rw':['lpj_rw','lpj_rt','history','news','announcements'],
 'fkdm':['fkdm','kegiatan','history','news','announcements'],
 'lmk':['ttd_stempel','lpj_lmk','history','news','announcements'],
 'jumantik_rt':['jumantik','history','news','announcements'],
 'jumantik_rw':['jumantik','monitor','history','news','announcements'],
 'dasawisma':['dasawisma','family','history','announcements'],
 'pkk':['dasawisma','history','announcements'],
 'posyandu':['posyandu','kegiatan','history','news','announcements'],
 'ppsu':['leave_ppsu','ppsu','bakti','kegiatan','history','news','announcements'],
 'warga':['bank_sampah','surat_pengantar','services','waris','waris_requirements','jumantik','history','news','announcements','gallery'],
};
/// Permissions controlled by Super Admin unlock the matching mobile menu,
/// even if the original role menu did not contain that feature.
const capabilityMenuBindings = <String,List<String>>{
 'chat:reply':['chat_admin'],
 'reports:view':['verify'],
 'report:kegiatan':['kegiatan'],
 'report:jumantik':['jumantik_rt_rw'],
 'report:fkdm':['fkdm'],
 'report:lmk':['lmk'],
 'report:posyandu':['posyandu'],
 'report:pkk':['dasawisma'],
 'report:kerja_bakti':['bakti'],
 'report:ppsu':['ppsu'],
 'waris:create':['waris'],
 'waris:verify':['verify_waris'],
 'archive:create':['archive_add'],
 'archive:view':['archive_list'],
 'content:create':['news_add','announce_add'],
};
List<RoleFeature> modulesForRole(String role, Map<String,bool> caps) {
 final names=<String>{...(roleMenus[role]??roleMenus['warga']!)};
 if(!roleMenus.containsKey(role))names.remove('bank_sampah');
 if(role!='admin'&&role!='admin_kelurahan')names.add('jumantik');
 if(role=='jumantik_rt'||role=='jumantik_rw')names.addAll(['jumantik_rt_rw','jumantik_dbd']);
 if(const {'jumantik_rw','lurah','asn','pejabat','admin'}.contains(role)){
   names.remove('monitor');
   names.add('jumantik_monitor');
 }
 if(const {'admin','admin_kelurahan','asn','lurah','pejabat'}.contains(role))names.add('jumantik_detail_monitor');
 names.add('activity_public');
 if(role=='admin')names.add('activity_admin');
 names.add('jumantik_news');
 names.add('jumantik_mandiri_news');
 for(final entry in capabilityMenuBindings.entries) {
  if(caps[entry.key]==true)names.addAll(entry.value);
 }
 return names.map((key)=>roleFeatures[key]!)
  .where((feature)=>(feature.capability==null || caps[feature.capability]==true) &&
    (feature.route!='Laporan Jumantik RT/RW' || role=='jumantik_rt'||role=='jumantik_rw') &&
    (feature.route!='Jumantik Mandiri' || (role!='admin'&&role!='admin_kelurahan')))
  .toList();
}

const _asnReportDashboard = RoleFeature('Laporan Bidang','Ringkasan laporan sesuai bidang','Laporan Bidang ASN');
const _asnProfileModules = <String,List<String>>{
 'lurah':['lpj_recap','lpj_rt','lpj_rw','lpj_lmk','jumantik_monitor','news','announcements'],
 'sekkel':['lpj_recap','lpj_rt','lpj_rw','lpj_lmk','jumantik_monitor','news','announcements'],
 'kasiekbang':['pjlp_2557','performance_pppk','news','announcements'],
 'kasipem':['lpj_recap','lpj_rt','lpj_rw','lpj_lmk','surat_wilayah','verify_waris','archive_list','news','announcements'],
 'kasikesra':['jumantik_monitor','jumantik_mandiri_news','jumantik_news','news','announcements'],
};
List<RoleFeature> asnModules(String profile,Map<String,bool> caps) {
 final team=const {'staf_ekbang':'kasiekbang','staf_pem':'kasipem','staf_kesra':'kasikesra'}[profile]??profile;
 return [_asnReportDashboard,roleFeatures['jumantik_detail_monitor']!,
  for(final key in _asnProfileModules[team]??const <String>[])
   if(roleFeatures[key] case final RoleFeature item)
    if(item.capability==null||caps[item.capability]==true)item,
 ];
}
