<?php
/** Include inside admin.php, or open standalone with existing PHP admin session */
require_once __DIR__.'/bootstrap.php';
$allowed=is_admin() || (($_SESSION['portal_role']??'')==='admin_kelurahan' && !empty($_SESSION['portal_uid']));
if(!$allowed){http_response_code(403);exit('Hanya Admin Kelurahan.');}
$db=mobile_db();$error='';$notice='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 csrf_check();$id=mobile_text($_POST['user_id']??'',80);$reply=mobile_text($_POST['message']??'',2000);
 if($id===''||$reply==='')$error='Penerima dan balasan wajib diisi.';
 else {$chk=$db->prepare('SELECT name FROM mobile_chat WHERE user_id=? LIMIT 1');$chk->execute([$id]);$name=$chk->fetchColumn();if(!$name)$error='Percakapan tidak ditemukan';else{$s=$db->prepare('INSERT INTO mobile_chat(user_id,name,sender,message) VALUES(?,"Admin Kelurahan","admin",?)');$s->execute([$id,$reply]);mobile_emit('chat','Pesan dari Admin','Buka Hubungi Kami untuk membaca balasan','personal',$id);$notice='Balasan berhasil dikirim.';}}
}
$threads=$db->query('SELECT m.user_id,m.name,m.message,m.created_at FROM mobile_chat m INNER JOIN (SELECT user_id,MAX(id) last_id FROM mobile_chat GROUP BY user_id) t ON m.id=t.last_id ORDER BY m.id DESC LIMIT 100')->fetchAll();
$selected = mobile_text($_GET['foto_percakapan'] ?? '', 80);
$photos = [];
$photoError = '';
if ($selected !== '') {
    try {
        $query = $db->prepare(
            'SELECT m.id, m.created_at FROM mobile_chat m
             JOIN mobile_chat_photos p ON p.message_id=m.id AND p.owner_id=m.user_id
             WHERE m.user_id=? ORDER BY m.id DESC LIMIT 50'
        );
        $query->execute([$selected]);
        $photos = $query->fetchAll();
    } catch (PDOException $exception) {
        error_log('Cikoko admin chat photos: ' . $exception->getMessage());
        $photoError = 'Foto percakapan belum tersedia.';
    }
}
$photoEndpoint = 'mobile-api/admin-chat-photo.php';
$photoScript = 'assets/admin-chat-photo.js';
if (basename($_SERVER['SCRIPT_NAME'] ?? '') === 'admin-panel.php') {
    $photoEndpoint = 'admin-chat-photo.php';
    $photoScript = '../assets/admin-chat-photo.js';
}
?>
<div class="cikoko-chat-admin" style="font:inherit;color:#17385d">
  <h2>Hubungi Kami · Pesan Warga</h2>
  <p>Pesan di luar jam kerja tetap tersimpan. Jadwal Senin–Kamis 07.30–16.00, Jumat 07.30–16.30 WIB.</p>
  <?php if ($error): ?><p role="alert"><?=esc($error)?></p><?php endif; ?>
  <?php if ($notice): ?><p role="status"><?=esc($notice)?></p><?php endif; ?>
  <div style="display:grid;gap:12px">
    <?php foreach ($threads as $thread): ?>
      <article style="background:white;border:1px solid #dbe5ef;border-radius:12px;padding:14px;overflow-wrap:anywhere">
        <strong><?=esc($thread['name'])?></strong>
        <small style="display:block"><?=esc($thread['created_at'])?></small>
        <p><?=esc($thread['message'])?></p>
        <a href="?<?=esc(http_build_query(['type' => 'mobile_chat', 'foto_percakapan' => $thread['user_id']]))?>#foto-percakapan">Lihat foto percakapan</a>
        <?php if ($selected === (string)$thread['user_id']): ?>
          <section id="foto-percakapan" aria-label="Foto percakapan">
            <?php if ($photoError): ?><p role="alert"><?=esc($photoError)?></p>
            <?php elseif (!$photos): ?><p>Belum ada foto dalam percakapan ini.</p>
            <?php else: ?>
              <div style="display:flex;flex-wrap:wrap;gap:10px;margin:10px 0">
                <?php foreach ($photos as $photo):
                    $source = $photoEndpoint . '?' . http_build_query(['id' => (int)$photo['id']]);
                ?>
                  <a href="<?=esc($source)?>" data-chat-image data-image-name="Foto-chat-<?=(int)$photo['id']?>" aria-label="Lihat foto chat, <?=esc($photo['created_at'])?>">
                    <img src="<?=esc($source)?>" alt="Foto chat" width="120" height="90" loading="lazy" style="border-radius:9px;object-fit:cover;max-width:100%">
                  </a>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>
          </section>
        <?php endif; ?>
        <form method="post" style="display:flex;flex-wrap:wrap;gap:8px;margin-top:12px">
          <input type="hidden" name="csrf" value="<?=esc(csrf())?>">
          <input type="hidden" name="user_id" value="<?=esc($thread['user_id'])?>">
          <input name="message" aria-label="Balasan petugas" required maxlength="2000" placeholder="Tulis balasan petugas..." style="flex:1 1 200px;min-width:0;padding:9px;border:1px solid #cad8eb;border-radius:8px">
          <button style="background:#195bc3;color:white;border:0;border-radius:8px;padding:9px 16px">Balas</button>
        </form>
      </article>
    <?php endforeach; ?>
    <?php if (!$threads): ?><p>Belum ada pesan warga.</p><?php endif; ?>
  </div>
  <dialog id="cikoko-chat-image-dialog" aria-labelledby="cikoko-chat-image-title"
      style="width:min(92vw,640px);max-height:92vh;box-sizing:border-box;border:1px solid #dbe5ef;border-radius:16px;padding:16px;color:#17385d">
    <h2 id="cikoko-chat-image-title">Foto Chat</h2>
    <img data-chat-preview alt="Foto chat" style="display:block;width:100%;max-height:60vh;object-fit:contain;background:#eff5ff;border-radius:10px">
    <div style="display:flex;align-items:center;flex-wrap:wrap;gap:10px;margin-top:12px">
      <button type="button" data-chat-share disabled>Bagikan ke WhatsApp</button>
      <a data-chat-download>Simpan Gambar</a>
      <form method="dialog"><button type="submit">Tutup</button></form>
    </div>
    <p data-chat-image-status role="status"></p>
  </dialog>
  <script defer src="<?=esc($photoScript)?>"></script>
</div>
