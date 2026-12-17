<?php
declare(strict_types=1);
need_admin();
require_once __DIR__ . '/../modules/admin-permissions.php';
require_once __DIR__ . '/../modules/admin-leave.php';
require_once __DIR__ . '/../modules/admin-monitoring.php';
// Only the Layanan section loads the isolated subservice manager.
if ((string)($_GET['section'] ?? '') === 'layanan') require_once __DIR__.'/../modules/admin-service-requirements.php';
if ((string)($_GET['section'] ?? '') === 'inovasi') require_once __DIR__.'/../modules/admin-innovation.php';
// The same Jumantik data/actions are available from the integrated report menu.
if ((string)($_GET['section'] ?? '') === 'jumantik' ||
    ((string)($_GET['section'] ?? '') === 'laporan' && (string)($_GET['module'] ?? '') === 'jumantik-recap')) {
    require_once __DIR__.'/../modules/jumantik-core.php';
}

$section = (string)($_GET['section'] ?? 'ringkasan');
$types = [
    'berita' => 'Berita',
    'pengumuman' => 'Pengumuman',
    'layanan' => 'Layanan',
    'galeri' => 'Galeri kegiatan',
];
if (!isset($types[$section]) && !in_array($section, ['ringkasan', 'akun', 'akses', 'cuti', 'chat', 'ulasan', 'integrasi', 'monitoring', 'laporan', 'inovasi', 'jumantik', 'bank-sampah', 'kinerja-pppk'], true)) {
    $section = 'ringkasan';
}
$error = '';

// Chat actions stay inside the authenticated admin workspace. API responses
// never expose private messages without an active Super Admin session.
if (($section === 'jumantik' || ($section === 'laporan' && (string)($_GET['module'] ?? '') === 'jumantik-recap')) && isset($_GET['jumantik_photo'])) {ckj_admin_photo((string)$_GET['jumantik_photo']);}
if (isset($_GET['cuti_api'])) {
    ck_admin_leave_api((string)$_GET['cuti_api']);
}

if (isset($_GET['monitor_photo'])) {
    ck_monitor_photo((string)$_GET['monitor_photo']);
}

if (isset($_GET['chat_api'])) {
    require_once __DIR__ . '/../modules/admin-chat.php';
    ck_admin_chat_api((string)$_GET['chat_api']);
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!v3_csrf_valid()) {
        $error = 'Sesi formulir berakhir. Muat ulang halaman.';
    } else {
        $action = (string)($_POST['action'] ?? '');

        if (($section === 'jumantik' || ($section === 'laporan' && (string)($_GET['module'] ?? '') === 'jumantik-recap')) && in_array($action,['jumantik_coordinator','jumantik_publish'],true)) {
            try{ckj_admin_handle($action);}catch(InvalidArgumentException $e){$error=$e->getMessage();}
            catch(Throwable $e){error_log('[Jumantik 2605 admin] '.$e->getMessage());$error='Perubahan Jumantik belum tersimpan.';}
        } elseif ($section === 'inovasi' && in_array($action,['cki_save','cki_delete'],true)) {
            try { cki_admin_submit($action); }
            catch (InvalidArgumentException $e) { $error=$e->getMessage(); }
            catch (Throwable $e) { error_log('[Cikoko inovasi admin] '.$e->getMessage());$error='Perubahan inovasi belum tersimpan. Periksa izin folder data dan gambar.'; }
        } elseif ($section === 'layanan' && in_array($action,['cksr_save','cksr_delete'],true)) {
            try { cksr_handle_admin_post($action); }
            catch (InvalidArgumentException $e) { $error=$e->getMessage(); }
            catch (Throwable $e) {
                error_log('[Cikoko layanan persyaratan] '.$e->getMessage());
                $error='Persyaratan belum tersimpan. Periksa izin tulis folder data dan coba kembali.';
            }
        } elseif ($action === 'role_permission') {
            $targetRole=(string)($_POST['role']??'');
            $capability=(string)($_POST['capability']??'');
            $allowed=(string)($_POST['allowed']??'');
            try {
                ck_role_set_permission(ck_role_db(),$targetRole,$capability,$allowed);
                v3_flash('success','Hak akses '.($allowed==='1'?'diaktifkan':'dinonaktifkan').' untuk '.
                    (ck_role_editable_roles()[$targetRole]??'petugas').'.');
                header('Location: '.v3_path('admin?section=akses&role='.rawurlencode($targetRole)),true,303);
                exit;
            } catch (Throwable $e) {
                error_log('[Cikoko Super Admin permission save] '.$e->getMessage());
                $error='Hak akses belum tersimpan. Periksa koneksi layanan dan coba kembali.';
            }
        } elseif (in_array($action, ['account_status', 'account_password'], true)) {
            $userId = (string)($_POST['user_id'] ?? '');
            $users = db_read('portal_users');
            $userIndex = null;
            foreach ($users as $index => $user) {
                if ((string)($user['id'] ?? '') === $userId) {
                    $userIndex = $index;
                    break;
                }
            }

            $newPassword = (string)($_POST['new_password'] ?? '');
            if ($userIndex === null) {
                $error = 'Akun tidak ditemukan.';
            } elseif (in_array((string)($users[$userIndex]['role'] ?? ''), ['admin', 'warga'], true)) {
                $error = 'Akun ini tidak dapat diubah dari menu petugas.';
            } elseif ($action === 'account_password' && (strlen($newPassword) < 5 || strlen($newPassword) > 128)) {
                $error = 'Password baru harus 5–128 karakter.';
            } else {
                require_once dirname(__DIR__, 2) . '/mobile-api/bootstrap.php';
                $db = mobile_db();

                if ($action === 'account_status') {
                    $users[$userIndex]['active'] = (($_POST['active'] ?? '') === '1');
                    $users[$userIndex]['status_updated_at'] = date('c');
                } else {
                    $users[$userIndex]['password_hash'] = password_hash($newPassword, PASSWORD_DEFAULT);
                    $users[$userIndex]['password_change_required'] = true;
                    $users[$userIndex]['password_reset_at'] = date('c');
                }

                if (db_write('portal_users', $users)) {
                    $shouldRevoke = $action === 'account_password' || empty($users[$userIndex]['active']);
                    if ($shouldRevoke) {
                        $db->prepare('DELETE FROM mobile_tokens WHERE user_id=?')->execute([$userId]);
                        $db->prepare('DELETE FROM mobile_devices WHERE user_id=?')->execute([$userId]);
                        $db->prepare('DELETE FROM mobile_password_otps WHERE user_id=?')->execute([$userId]);
                    }
                    $notice = $action === 'account_status'
                        ? (!empty($users[$userIndex]['active']) ? 'Akun diaktifkan.' : 'Akun dinonaktifkan dan sesi perangkat dicabut.')
                        : 'Password diatur ulang dan sesi perangkat dicabut.';
                    v3_flash('success', $notice);
                    header('Location: ' . v3_path('admin?section=akun'), true, 303);
                    exit;
                }
                $error = 'Data akun gagal disimpan.';
            }
        } elseif ($action === 'save_content') {
            $kind = (string)($_POST['type'] ?? '');
            $id = (string)($_POST['id'] ?? '');
            $title = trim((string)($_POST['title'] ?? ''));
            $body = trim((string)($_POST['body'] ?? ''));
            $link = trim((string)($_POST['link'] ?? ''));
            $image = (string)($_POST['old_image'] ?? '');
            $rows = db_read('content');

            if (!isset($types[$kind]) || $title === '' || strlen($title) > 200) {
                $error = 'Judul harus diisi, maksimal 200 karakter, dan jenis konten harus valid.';
            } elseif ($link !== '' && (!filter_var($link, FILTER_VALIDATE_URL) || !in_array(parse_url($link, PHP_URL_SCHEME), ['http', 'https'], true))) {
                $error = 'Tautan harus memakai http atau https.';
            } else {
                if (isset($_FILES['image']) && ($_FILES['image']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                    $file = $_FILES['image'];
                    $mime = ($file['error'] ?? 1) === UPLOAD_ERR_OK ? (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']) : '';
                    $extension = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$mime] ?? '';
                    if ($extension === '' || ($file['size'] ?? 0) > 4 * 1024 * 1024) {
                        $error = 'Foto harus JPG, PNG, atau WebP dengan ukuran maksimal 4 MB.';
                    } else {
                        $image = 'assets/images/site-' . bin2hex(random_bytes(12)) . '.' . $extension;
                        if (!move_uploaded_file($file['tmp_name'], dirname(__DIR__, 2) . '/' . $image)) {
                            $error = 'Foto tidak dapat disimpan.';
                        }
                    }
                }

                if ($error === '') {
                    $id = $id !== '' ? $id : bin2hex(random_bytes(12));
                    $entry = [
                        'id' => $id,
                        'type' => $kind,
                        'title' => $title,
                        'body' => $body,
                        'image' => $image,
                        'link' => $link,
                        'created_at' => date('Y-m-d H:i:s'),
                    ];
                    $found = false;
                    foreach ($rows as &$row) {
                        if (($row['id'] ?? '') === $id) {
                            $entry['created_at'] = $row['created_at'] ?? $entry['created_at'];
                            $row = $entry;
                            $found = true;
                            break;
                        }
                    }
                    unset($row);
                    if (!$found) {
                        $rows[] = $entry;
                    }
                    if (db_write('content', $rows)) {
                        v3_flash('success', 'Konten berhasil disimpan.');
                        header('Location: ' . v3_path('admin?section=' . $kind), true, 303);
                        exit;
                    }
                    $error = 'Konten tidak dapat disimpan.';
                }
            }
        } elseif ($action === 'delete_content') {
            $id = (string)($_POST['id'] ?? '');
            $rows = array_values(array_filter(db_read('content'), static fn($row) => ($row['id'] ?? '') !== $id));
            if (db_write('content', $rows)) {
                v3_flash('success', 'Konten berhasil dihapus.');
                header('Location: ' . v3_path('admin?section=' . rawurlencode($section)), true, 303);
                exit;
            }
            $error = 'Konten tidak dapat dihapus.';
        }
    }
}

$allContent = v3_content();
$counts = [];
foreach ($types as $key => $label) {
    $counts[$key] = count(array_filter($allContent, static fn($row) => ($row['type'] ?? '') === $key));
}
$edit = null;
if (isset($_GET['edit'])) {
    foreach ($allContent as $row) {
        if (($row['id'] ?? '') === (string)$_GET['edit']) {
            $edit = $row;
            break;
        }
    }
}

$pageTitle = match($section) {
    'akun' => 'Akun petugas',
    'chat' => 'Chat warga',
    'akses' => 'Hak Akses Petugas',
    'cuti' => 'Verifikasi Cuti Pegawai',
    'ulasan' => 'Ulasan pengguna',
    'integrasi' => 'Status layanan',
    'laporan' => 'Seluruh Laporan & Form Pegawai',
    'monitoring' => 'Monitoring Absensi Pegawai',
    'inovasi' => 'Kelola Inovasi',
    'jumantik' => 'Koordinator & Berita Jumantik',
    'bank-sampah' => 'Bank Sampah',
    'kinerja-pppk' => 'Kinerja PPPK',
    default => $types[$section] ?? 'Ringkasan',
};
v3_page_start('Super Admin');
$GLOBALS['v3_admin_workspace'] = true;
?>
<style id="cikoko-admin-sidebar-scroll-fix-2622">
/* Keep the admin navigation within the viewport and away from the footer. */
@media (min-width: 741px) {
  .ck-sync .admin-workspace .workspace-sidebar,
  .admin-workspace .workspace-sidebar {
    position: sticky !important;
    top: 78px !important;
    height: calc(100dvh - 78px) !important;
    max-height: calc(100dvh - 78px) !important;
    min-height: 0 !important;
    align-self: start !important;
    display: flex !important;
    flex-direction: column !important;
    overflow: hidden !important;
    box-sizing: border-box;
  }
  .admin-workspace .workspace-sidebar .workspace-brand { flex: 0 0 auto; }
  .ck-sync .admin-workspace .workspace-sidebar nav,
  .admin-workspace .workspace-sidebar nav {
    display: flex !important;
    flex-direction: column !important;
    flex: 1 1 auto !important;
    min-height: 0 !important;
    overflow-y: auto !important;
    overflow-x: hidden !important;
    scrollbar-width: thin;
    overscroll-behavior: contain;
    padding-bottom: 12px;
  }
  .admin-workspace .workspace-sidebar nav a { flex: 0 0 auto; }
  .admin-workspace .workspace-sidebar .sidebar-shortcuts {
    flex: 0 0 auto;
    margin-top: 0 !important;
    padding-top: 10px;
    border-top: 1px solid rgba(255,255,255,.18);
  }
}
@media (max-width: 740px) {
  .ck-sync .admin-workspace .workspace-sidebar,
  .admin-workspace .workspace-sidebar {
    position: relative !important;
    top: auto !important;
    height: auto !important;
    max-height: none !important;
    min-height: 0 !important;
    overflow: visible !important;
  }
  .ck-sync .admin-workspace .workspace-sidebar nav,
  .admin-workspace .workspace-sidebar nav {
    display: flex !important;
    flex-direction: row !important;
    overflow-x: auto !important;
    overflow-y: hidden !important;
  }
  .admin-workspace .workspace-sidebar nav a { white-space: nowrap; flex: 0 0 auto; }
}
</style>
<main id="main" class="workspace admin-workspace civic-admin">
    <aside class="workspace-sidebar">
        <a class="workspace-brand" href="<?=v3_h(v3_path('admin'))?>">
            <img src="<?=v3_h(v3_path('assets/images/logo-cikoko-keren.jpg'))?>" alt="">
            <span><b>Super Admin</b><small>Kelurahan Cikoko</small></span>
        </a>
        <nav aria-label="Menu administrasi Cikoko">
            <div class="nav-caption">PEKERJAAN HARIAN</div>
            <a class="<?=$section === 'ringkasan' ? 'selected' : ''?>" href="<?=v3_h(v3_path('admin'))?>">Ringkasan</a>
            <a class="<?=$section === 'laporan' ? 'selected' : ''?>" href="<?=v3_h(v3_path('admin?section=laporan'))?>">▦ Seluruh Laporan & Form</a>
            <a class="<?=$section === 'akun' ? 'selected' : ''?>" href="<?=v3_h(v3_path('admin?section=akun'))?>">Akun petugas</a>
            <a href="<?=v3_h(v3_path('penugasan-asn'))?>">Penugasan ASN</a>
            <a class="<?=$section === 'akses' ? 'selected' : ''?>" href="<?=v3_h(v3_path('admin?section=akses'))?>">⚙ Hak Akses Petugas</a>
            <a class="<?=$section === 'cuti' ? 'selected' : ''?>" href="<?=v3_h(v3_path('admin?section=cuti'))?>">✓ Verifikasi Cuti</a>
            <a class="<?=$section === 'chat' ? 'selected' : ''?>" href="<?=v3_h(v3_path('admin?section=chat'))?>" data-chat-nav>✉ Chat warga <span class="ck-admin-badge" id="ck-admin-chat-badge" hidden></span></a>
            <div class="nav-caption">KELOLA WEBSITE</div>            <a class="<?=$section === 'inovasi' ? 'selected' : ''?>" href="<?=v3_h(v3_path('admin?section=inovasi'))?>">✧ Inovasi</a>

            <?php foreach ($types as $key => $label): ?>
                <a class="<?=$section === $key ? 'selected' : ''?>" href="<?=v3_h(v3_path('admin?section=' . $key))?>"><?=v3_h($label)?></a>
            <?php endforeach; ?>
            <a href="<?=v3_h(v3_path('editor-aplikasi.php'))?>">✥ Editor Desain Aplikasi 2620</a>
            <div class="nav-caption">PEMANTAUAN LAYANAN</div>
            <a href="<?=v3_h(v3_path('publikasi-kegiatan?kelola=1'))?>">✓ Konfirmasi Publikasi Laporan</a>
            <a class="<?=$section === 'bank-sampah' ? 'selected' : ''?>" href="<?=v3_h(v3_path('admin?section=bank-sampah'))?>">♻ Bank Sampah</a>
            <a class="<?=$section === 'kinerja-pppk' ? 'selected' : ''?>" href="<?=v3_h(v3_path('admin?section=kinerja-pppk'))?>">▤ Kinerja PPPK</a>
            <a class="<?=$section === 'monitoring' ? 'selected' : ''?>" href="<?=v3_h(v3_path('admin?section=monitoring'))?>">▣ Monitoring Absensi PPPK / PJLP</a>
            <a class="<?=$section === 'jumantik' ? 'selected' : ''?>" href="<?=v3_h(v3_path('admin?section=jumantik'))?>">✧ Koordinator & Berita Jumantik</a>
            <a class="<?=$section === 'ulasan' ? 'selected' : ''?>" href="<?=v3_h(v3_path('admin?section=ulasan'))?>">☆ Ulasan pengguna</a>
            <a class="<?=$section === 'integrasi' ? 'selected' : ''?>" href="<?=v3_h(v3_path('admin?section=integrasi'))?>">◉ Status layanan digital</a>
        </nav>
        <div class="sidebar-shortcuts">
            <a href="<?=v3_h(v3_path())?>">Lihat website ↗</a>
            <form method="post" action="<?=v3_h(v3_path('keluar'))?>">
                <input type="hidden" name="csrf" value="<?=v3_h(csrf())?>">
                <button class="sidebar-logout">Keluar</button>
            </form>
        </div>
    </aside>

    <section class="workspace-main">
        <header class="workspace-head">
            <div><p class="eyebrow">PANEL SUPER ADMIN</p><h1><?=v3_h($pageTitle)?></h1></div>
            <span class="admin-identity"><span class="user-avatar">A</span><span><b>Administrator Utama</b><small>Kelurahan Cikoko</small></span></span>
        </header>
        <nav class="civic-admin-quick" aria-label="Akses cepat admin">
            <a href="<?=v3_h(v3_path('admin?section=laporan'))?>">Laporan &amp; formulir</a>
            <a href="<?=v3_h(v3_path('publikasi-kegiatan?kelola=1'))?>">Konfirmasi publikasi</a>
            <a href="<?=v3_h(v3_path('admin?section=chat'))?>">Chat warga</a>
        </nav>
        <?php v3_flash_html(); ?>
        <?php if ($error !== ''): ?><div class="notice notice-error" role="alert"><?=v3_h($error)?></div><?php endif; ?>

        <?php if ($section === 'ringkasan'): ?>
            <section class="welcome-panel"><div><span class="eyebrow">PUSAT KENDALI TERPADU</span><h2>Selamat bekerja.</h2><p>Akun, laporan, cuti, dan chat berada dalam satu sistem yang terhubung dengan aplikasi.</p></div><div class="ck-welcome-actions"><a class="button button-primary" href="<?=v3_h(v3_path('admin?section=laporan'))?>">▦ Semua Laporan</a><a class="button button-outline" href="<?=v3_h(v3_path('admin?section=akun'))?>">♙ Kelola Akun</a><a class="button button-outline" href="<?=v3_h(v3_path('admin?section=cuti'))?>">✓ Verifikasi Cuti</a><a class="button button-outline" href="<?=v3_h(v3_path('admin?section=chat'))?>">✉ Chat Warga</a></div></section>
            <div class="metric-grid">
                <?php foreach ($types as $key => $label): ?><a href="<?=v3_h(v3_path('admin?section=' . $key))?>"><small><?=v3_h($label)?></small><b><?=$counts[$key]?></b><span>Kelola konten →</span></a><?php endforeach; ?>
            </div>
            <section class="workspace-card"><div class="card-heading"><div><p class="eyebrow">PUBLIKASI TERBARU</p><h2>Konten terbaru</h2></div></div><div class="recent-list">
                <?php foreach (array_slice($allContent, 0, 6) as $item): ?><a href="<?=v3_h(v3_path('admin?section=' . rawurlencode((string)($item['type'] ?? 'berita')) . '&edit=' . rawurlencode((string)($item['id'] ?? ''))))?>"><span class="recent-icon">↗</span><span><b><?=v3_h($item['title'] ?? 'Konten')?></b><small><?=v3_h($types[$item['type'] ?? ''] ?? 'Konten')?> · <?=v3_h(date('d M Y', strtotime($item['created_at'] ?? 'now')))?></small></span></a><?php endforeach; ?>
                <?php if (!$allContent): ?><p>Belum ada konten. Pilih kategori untuk mulai menerbitkan.</p><?php endif; ?>
            </div></section>

        <?php elseif ($section === 'akun'): ?>
            <?php $accounts = array_values(array_filter(db_read('portal_users'), static fn($user) => !in_array((string)($user['role'] ?? ''), ['admin', 'warga'], true))); $roles = portal_roles(); $activeCount = count(array_filter($accounts, static fn($user) => !empty($user['active']))); ?>
            <section class="welcome-panel"><div><span class="eyebrow">AKSES DAN KEAMANAN</span><h2>Kelola akun petugas</h2><p>Kelola akun website dan aplikasi. Tambah akun tersedia di Portal Terpadu; status dan reset password di halaman ini tetap aktif.</p></div></section>
            <?php require __DIR__.'/admin-account-create.php'; ?>
            <div class="metric-grid"><article><small>Total akun petugas</small><b><?=count($accounts)?></b></article><article><small>Akun aktif</small><b><?=$activeCount?></b></article><article><small>Akun nonaktif</small><b><?=count($accounts) - $activeCount?></b></article></div>
            <section class="workspace-card"><div class="card-heading"><div><p class="eyebrow">DATA AKUN</p><h2>Petugas & pegawai</h2></div></div><div class="table-scroll"><table class="data-table"><thead><tr><th>Nama akun</th><th>Peran / wilayah</th><th>Status</th><th>Pengaturan</th></tr></thead><tbody>
                <?php foreach ($accounts as $account): ?>
                    <tr>
                        <td><b><?=v3_h($account['name'] ?? '')?></b><small>@<?=v3_h($account['username'] ?? '')?></small></td>
                        <td><?=v3_h($roles[$account['role'] ?? ''] ?? ($account['role'] ?? ''))?><small><?php if (!empty($account['rt'])): ?>RT <?=v3_h($account['rt'])?> · <?php endif; ?><?php if (!empty($account['rw'])): ?>RW <?=v3_h($account['rw'])?><?php endif; ?></small></td>
                        <td><span class="status-tag <?=!empty($account['active']) ? 'is-active' : 'is-inactive'?>"><?=!empty($account['active']) ? 'Aktif' : 'Nonaktif'?></span></td>
                        <td><div class="account-admin-controls">
                            <form method="post"><input type="hidden" name="csrf" value="<?=v3_h(csrf())?>"><input type="hidden" name="action" value="account_status"><input type="hidden" name="user_id" value="<?=v3_h($account['id'] ?? '')?>"><input type="hidden" name="active" value="<?=empty($account['active']) ? '1' : '0'?>"><button class="button button-small button-outline"><?=empty($account['active']) ? 'Aktifkan' : 'Nonaktifkan'?></button></form>
                            <form method="post"><input type="hidden" name="csrf" value="<?=v3_h(csrf())?>"><input type="hidden" name="action" value="account_password"><input type="hidden" name="user_id" value="<?=v3_h($account['id'] ?? '')?>"><input name="new_password" type="password" minlength="5" maxlength="128" required placeholder="Password baru"><button class="button button-small button-primary">Reset</button></form>
                        </div></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$accounts): ?><tr><td colspan="4">Belum ada akun petugas.</td></tr><?php endif; ?>
            </tbody></table></div></section>

        <?php elseif ($section === 'inovasi'): ?>
            <?php cki_render_admin(); ?>
        <?php elseif ($section === 'jumantik'): ?>
            <?php require __DIR__.'/admin-jumantik.php'; ?>
        <?php elseif ($section === 'bank-sampah'): ?>
            <?php require __DIR__.'/admin-bank-sampah.php'; ?>
        <?php elseif ($section === 'kinerja-pppk'): ?>
            <?php require __DIR__.'/admin-kinerja-pppk.php'; ?>
        <?php elseif ($section === 'monitoring'): ?>
            <?php require __DIR__ . '/admin-monitoring.php'; ?>
        <?php elseif ($section === 'akses'): ?>
            <?php require __DIR__.'/admin-permissions.php'; ?>
        <?php elseif ($section === 'cuti'): ?>
            <?php require __DIR__ . '/admin-leave.php'; ?>
        <?php elseif ($section === 'chat'): ?>
            <?php require __DIR__ . '/admin-chat.php'; ?>
        <?php elseif ($section === 'ulasan'): ?>
            <section class="workspace-card" data-admin-view="ulasan">
                <div class="admin-inline-heading"><div><p class="eyebrow">PENILAIAN PELAYANAN</p><h2>Ulasan pengguna aplikasi</h2><p>Ringkasan penilaian yang telah dipublikasikan melalui layanan resmi.</p></div>
                  <a class="button button-outline" href="<?=v3_h(v3_path('ulasan'))?>" target="_blank" rel="noopener noreferrer">Lihat halaman publik ↗</a>
                </div>
                <div class="ck-review-layout ck-review-full">
                  <div class="ck-review-total" id="ck-review-summary"><span class="ck-api-message">Memuat ringkasan penilaian…</span></div>
                  <div class="ck-review-list" data-reviews-list data-limit="30"></div>
                </div>
                <p class="admin-info-note">Ulasan ditampilkan dari layanan publik aplikasi; perubahan penilaian tetap dilakukan oleh pemilik akun melalui aplikasi.</p>
            </section>
        <?php elseif ($section === 'laporan'): ?>
            <?php if ((string)($_GET['module'] ?? '') === 'jumantik-recap'): ?>
                <section class="workspace-card" style="margin-bottom:15px">
                    <div class="card-heading"><div>
                        <p class="eyebrow">LAPORAN TERPADU · SUPER ADMIN</p>
                        <h2>Rekap &amp; Verifikasi Jumantik RT/RW</h2>
                        <p>Laporan Jumantik dari penyimpanan website 2605, menggunakan verifikasi dan data yang sama dengan Koordinator &amp; Berita Jumantik.</p>
                    </div>
                    <a class="button button-outline" href="<?=v3_h(v3_path('admin?section=laporan'))?>">← Semua pekerjaan</a>
                    </div>
                </section>
                <?php require __DIR__.'/admin-jumantik.php'; ?>
            <?php else: ?>
                <?php
                // Keep the existing shared portal for all other modules.
                $GLOBALS['ck_portal_embedded']=true;
                require __DIR__.'/portal-hub.php';
                unset($GLOBALS['ck_portal_embedded']);
                ?>
            <?php endif; ?>
        <?php elseif ($section === 'integrasi'): ?>
            <section class="workspace-card" data-admin-view="integrasi">
                <div class="admin-inline-heading"><div><p class="eyebrow">PEMANTAUAN LAYANAN</p><h2>Status layanan digital</h2><p>Ringkasan konektivitas website dan aplikasi Kelurahan Cikoko.</p></div>
                   <button type="button" class="button button-primary" data-check-integration>Periksa ulang ↻</button>
                </div>
                <div class="ck-integrity-grid" data-integration-status><p>Memeriksa ketersediaan layanan…</p></div>
                <p class="admin-info-note">Hasil pemeriksaan digunakan sebagai indikator umum kondisi layanan dan tidak ditampilkan kepada masyarakat.</p>
            </section>
        <?php else: ?>
            <?php if ($section === 'layanan') cksr_render_admin(); ?>
            <div class="admin-toolbar"><div><p>Kelola konten <?=v3_h(strtolower($types[$section]))?> di website.</p></div><a class="button button-primary" href="<?=v3_h(v3_path('admin?section=' . $section . '&new=1'))?>">+ Tambah konten</a></div>
            <section class="workspace-card"><div class="table-scroll"><table class="data-table"><thead><tr><th>Konten</th><th>Diperbarui</th><th>Aksi</th></tr></thead><tbody>
                <?php foreach (v3_content($section) as $item): ?><tr><td><b><?=v3_h($item['title'] ?? '')?></b><small><?=v3_h(excerpt((string)($item['body'] ?? ''), 90))?></small></td><td><?=v3_h(date('d M Y', strtotime($item['created_at'] ?? 'now')))?></td><td class="table-actions"><a href="<?=v3_h(v3_path('admin?section=' . $section . '&edit=' . rawurlencode((string)($item['id'] ?? ''))))?>">Edit</a><form method="post" onsubmit="return confirm('Hapus konten ini?')"><input type="hidden" name="csrf" value="<?=v3_h(csrf())?>"><input type="hidden" name="action" value="delete_content"><input type="hidden" name="id" value="<?=v3_h($item['id'] ?? '')?>"><button class="text-danger">Hapus</button></form></td></tr><?php endforeach; ?>
                <?php if (!$counts[$section]): ?><tr><td colspan="3">Belum ada konten pada bagian ini.</td></tr><?php endif; ?>
            </tbody></table></div></section>
            <?php if ($edit || isset($_GET['new'])): ?><section class="workspace-card form-card" id="editor"><div class="card-heading"><div><p class="eyebrow">EDITOR KONTEN</p><h2><?=$edit ? 'Ubah konten' : 'Konten baru'?></h2></div></div><form method="post" enctype="multipart/form-data" class="form-stack"><input type="hidden" name="csrf" value="<?=v3_h(csrf())?>"><input type="hidden" name="action" value="save_content"><input type="hidden" name="type" value="<?=v3_h($section)?>"><input type="hidden" name="id" value="<?=v3_h($edit['id'] ?? '')?>"><input type="hidden" name="old_image" value="<?=v3_h($edit['image'] ?? '')?>"><label>Judul<input name="title" maxlength="200" required value="<?=v3_h($edit['title'] ?? '')?>"></label><label>Isi / deskripsi<textarea name="body" rows="6" required><?=v3_h($edit['body'] ?? '')?></textarea></label><div class="form-row"><label>Foto<input type="file" name="image" accept="image/jpeg,image/png,image/webp"></label><label>Tautan (opsional)<input name="link" type="url" placeholder="https://..." value="<?=v3_h($edit['link'] ?? '')?>"></label></div><?php if (!empty($edit['image'])): ?><img class="edit-image" src="<?=v3_h(v3_path($edit['image']))?>" alt="Foto saat ini"><?php endif; ?><div class="form-actions"><button class="button button-primary">Simpan</button><a class="button button-outline" href="<?=v3_h(v3_path('admin?section=' . $section))?>">Batal</a></div></form></section><?php endif; ?>
        <?php endif; ?>
    </section>
</main>
<?php
// The portal's JavaScript is not emitted when embedded in Super Admin.
// Without this loader, the job list stays on "Memuat...".
if ($section === 'laporan' && (string)($_GET['module'] ?? '') !== 'jumantik-recap') {
    v3_local_script('assets/js/cikoko-portal.js');
}
v3_page_end();
?>
