# Cikoko Smart 2.6.29 (2629) — fondasi stabilisasi

**Rilis kandidat, bukan jaminan produksi.** Ketiga platform menggunakan API/database yang sama. Paket cPanel hanya overlay file yang relevan, bukan pengganti seluruh public_html. Tidak memuat dump database, konfigurasi produksi, keystore, folder private, akun atau unggahan.

## Sebelum pemasangan
- Backup file yang akan ditimpa, database SQL, data JSON akun/konfigurasi dan lampiran privat. Simpan di luar public_html; pastikan backup dapat dibuka dan uji pemulihan di salinan staging.
- Basis aplikasi 2628, termasuk patch saldo cuti dan iPhone 2627. Bandingkan semua file overlay dengan produksi, terutama index.php/bootstrap.php/portal-gateway.php. Jangan menimpa penyesuaian produksi yang tidak ada di GitHub.
- PHP 8.4, MariaDB 10.11, PDO MySQL, GD, cURL, fileinfo, mbstring, SSL HTTPS. Pertahankan .htaccess privat, data/ dan konfigurasi Firebase, SMTP/OTP, Web Push serta cron sebelumnya.
- Jangan gunakan impor ulang schema.sql atau dump lama. API sebelumnya dapat menginisialisasi tabel lazily. Migrasi 2628 menambah kolom surat lama dan tabel signer/revisi; lakukan pada staging terlebih dahulu. Jika database memiliki primary key rusak, jangan jalankan perbaikan massal. scripts/db_repair_2623.php di repositori memiliki mode audit dan perbaikan terjaga; gunakan hanya setelah backup dan verifikasi skema.
- Format PDF cuti PJLP yang sudah dipasang dipertahankan (pjlp_leave_pdf.php tidak ditimpa). Pastikan generator server adalah versi yang mendukung dua persetujuan nyata.

## Urutan
1. Uji paket cPanel dan PWA dalam staging yang mereplikasi konfigurasi produksi tanpa data warga asli; ekstrak isi overlay ke public_html. Jangan hapus folder lain.
2. Pada Admin Utama, buka Pemeriksaan fondasi 2629. Metadata tabel/kolom dan beberapa kunci unik diperiksa; status membutuhkan perhatian bukan bukti data hilang. Tabel lazy yang belum dipakai bisa belum terinisialisasi. Jangan menambah/hapus tabel secara sembarang.
3. Instal APK 2629 pada perangkat uji. Buka PWA di Safari/iPhone fisik, tutup dan buka kembali jika cache lama. Periksa ikon, unggah foto, PDF, push. Jangan anggap uji WebKit setara dengan iPhone fisik.
4. Jalankan daftar uji operasional di bawah dengan akun uji berbeda wilayah/role. Setelah cocok, lakukan deployment terkoordinasi backend dan app. Jangan aktifkan update wajib sampai AAB tersedia bagi seluruh pengguna Play Store.
5. Bila terjadi kegagalan, hentikan perubahan. Kembalikan file sesuai backup. Jangan menimpa database produksi dengan snapshot lama setelah pengguna membuat transaksi baru; pulihkan hanya dengan rencana rekonsiliasi data.

## Checklist UAT operasional (belum dilakukan di produksi)
| Modul | Skenario minimum |
|---|---|
| Login/akun | Login/logout, pindah akun, akun nonaktif, reset, OTP, akun Google Android; tidak membaca sesi akun lain |
| Role | Admin, Admin Kelurahan, ASN, Lurah, PJLP, PPPK, warga, RT, RW, Bendahara dan unit lain; cek akses sesuai role dan wilayah |
| LPJ | Input, edit, perhitungan saldo, duplikat periode, Ketua/Bendahara/kelurahan, PDF, histori |
| Surat RT/RW | Warga kirim, RT dan RW sahkan, PDF, riwayat, TTD/stempel resmi; surat lama tetap tercatat |
| Cuti PJLP | Ekbang → Lurah, PDF/QR, saldo, pembatalan Admin tepat sekali, notifikasi |
| Surat sakit | Unggah privat, verifikasi, potong saldo tepat sekali |
| Absensi PJLP | Shift, absensi masuk/pulang, foto 0/50/100, dinas luar, rekap |
| PPPK | Absensi, laporan harian, cuti, kinerja bulanan, QR/PDF |
| Ahli Waris | Ajukan, dokumen privat, verifikasi, revisi, arsip |
| Laporan | Pengiriman kegiatan, foto, verifikasi, filter wilayah, riwayat |
| Chat | Dua akun terpisah, kirim/balas, foto, status baca dan push |
| Notifikasi | FCM Android, Web Push iPhone, tap tujuan, logout akun lama |
| Jumantik | Input dan foto, review, publikasi, data wilayah |
| Bank Sampah | Anggota, transaksi, rekap, arsip, otorisasi |
| Pendataan kos | Input/edit/review berdasarkan wilayah |
| Konten | Beranda, berita, pengumuman, layanan, inovasi, galeri, ulasan |
| Web/PWA | Responsif, cache, tampilan, PDF dan upload, koneksi gagal, percobaan ulang |

## Batas pengujian otomatis
PHP lint dan regresi, Flutter analyze/test, synthetic MariaDB, browser Chromium/WebKit serta signing Android. Integrasi layanan pihak ketiga, seluruh kombinasi role/data asli, kualitas backup/pemulihan dan kinerja cPanel perlu UAT produksi/staging. Tidak ada klaim seluruh modul telah diuji secara end-to-end dengan perangkat asli. Gunakan paket final hanya ketika semua workflow rilis telah lulus.
