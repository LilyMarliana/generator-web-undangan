<?php
require_once __DIR__ . '/../../lib/layout.php';
require_once __DIR__ . '/../../lib/premium.php';

require_user();

function premium_go(string $url): void { redirect($url); exit; }

$id = (int)($_POST['id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_check($_POST['csrf'] ?? '')) {
    msg_add('error', 'Permintaan tidak valid.');
    premium_go(url_user('undangan.php'));
}

$p = owned_prompt($id);
if (!$p) {
    msg_add('error', 'Undangan tidak ditemukan atau bukan milikmu.');
    premium_go(url_user('undangan.php'));
}

$back   = url_user('detail.php') . '?id=' . $id;
$userId = (int)current_user()['id'];

premium_expire_stale($userId);
$ps = premium_status($userId);

if (!$ps['active']) {
    msg_add('error', 'Fitur ini khusus pengguna Premium yang masih aktif.');
    premium_go($back);
}
if (premium_has_running($userId)) {
    msg_add('info', 'Masih ada undangan yang sedang dibuat. Tunggu sampai selesai.');
    premium_go($back);
}

$db = getDB();
try {
    $db->beginTransaction();
    $st = $db->prepare("UPDATE users SET premium_credits = premium_credits - 1 WHERE id = ? AND premium_credits > 0");
    $st->execute([$userId]);
    if ($st->rowCount() !== 1) {
        $db->rollBack();
        msg_add('error', 'Kuota pembuatan AI habis. Beli paket lagi untuk menambah kuota.');
        premium_go($back);
    }
    $db->prepare("INSERT INTO hosted_invitations (user_id, prompt_id, slug) VALUES (?, ?, ?)")
       ->execute([$userId, $id, premium_new_slug()]);
    $jobId = (int)$db->lastInsertId();
    $db->commit();
} catch (Throwable $e) {
    if ($db->inTransaction()) { $db->rollBack(); }
    error_log('premium_create: ' . $e->getMessage());
    msg_add('error', 'Undangan belum dapat dibuat. Silakan coba lagi.');
    premium_go($back);
}

// Jalankan pekerja di latar belakang; permintaan ini tidak menunggu hasilnya.
exec('nohup /usr/bin/php /opt/invitia/generate_invitation.php ' . $jobId . ' > /dev/null 2>&1 &');

msg_add('success', 'Undangan sedang dibuat. Prosesnya biasanya 1 sampai 5 menit.');
premium_go($back);
