<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

if (!is_admin() && !(portal_role() === 'admin_kelurahan' && !empty($_SESSION['portal_uid']))) {
    mobile_error('Hanya Admin Kelurahan.', 403);
}
session_write_close();
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    header('Allow: GET');
    mobile_error('Metode tidak diizinkan.', 405);
}

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!$id) {
    mobile_error('Foto tidak tersedia.', 404);
}

try {
    $query = mobile_db()->prepare(
        'SELECT p.stored_name, p.mime
         FROM mobile_chat_photos p
         JOIN mobile_chat m ON m.id = p.message_id AND m.user_id = p.owner_id
         WHERE p.message_id = ?'
    );
    $query->execute([$id]);
    $photo = $query->fetch();
} catch (PDOException $error) {
    error_log('Cikoko admin chat photo: ' . $error->getMessage());
    mobile_error('Foto belum dapat dimuat.', 503);
}

$extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
$mime = $photo['mime'] ?? '';
$extension = $extensions[$mime] ?? '';
$name = $photo['stored_name'] ?? '';
if ($extension === '' || !preg_match('/^[a-f0-9]{40}\.' . $extension . '$/D', $name)) {
    mobile_error('Foto tidak ditemukan.', 404);
}

$path = __DIR__ . '/private/' . $name;
if (!is_file($path) || !is_readable($path)) {
    mobile_error('Foto tidak ditemukan.', 404);
}

$disposition = ($_GET['download'] ?? '') === '1' ? 'attachment' : 'inline';
header('Content-Type: ' . $mime);
header('Content-Disposition: ' . $disposition . '; filename="Foto-chat-' . $id . '.' . $extension . '"');
header('Cache-Control: private, no-store, max-age=0');
header('Content-Length: ' . filesize($path));
readfile($path);
