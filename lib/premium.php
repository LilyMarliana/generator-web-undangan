<?php
/**
 * Aturan paket Premium INVITIA: undangan otomatis + hosting.
 */
require_once '/etc/invitia/config.php';

const PREMIUM_MONTHLY_LIMIT = 10;

function has_active_premium(): bool {
    $user = current_user();
    $expiresAt = $user['subscription_expires_at'] ?? null;
    return ($user['plan'] ?? 'free') === 'premium'
        && is_string($expiresAt)
        && strtotime($expiresAt) > time();
}

function premium_used_this_month(int $userId): int {
    $st = getDB()->prepare(
        "SELECT COUNT(*) FROM hosted_invitations
         WHERE user_id = ? AND status IN ('queued','running','done')
           AND created_at >= DATE_FORMAT(NOW(), '%Y-%m-01')"
    );
    $st->execute([$userId]);
    return (int)$st->fetchColumn();
}

function premium_has_running(int $userId): bool {
    $st = getDB()->prepare(
        "SELECT COUNT(*) FROM hosted_invitations
         WHERE user_id = ? AND status IN ('queued','running')
           AND created_at > (NOW() - INTERVAL 10 MINUTE)"
    );
    $st->execute([$userId]);
    return (int)$st->fetchColumn() > 0;
}

function premium_new_slug(): string {
    return 'inv-' . bin2hex(random_bytes(8));
}

function premium_s3_key(string $slug): string {
    return 'hosted/' . $slug . '.html';
}

function premium_status(int $userId): array {
    $st = getDB()->prepare("SELECT plan, subscription_expires_at, premium_credits FROM users WHERE id = ?");
    $st->execute([$userId]);
    $u = $st->fetch(PDO::FETCH_ASSOC) ?: [];
    $exp = $u['subscription_expires_at'] ?? null;
    return [
        'active'  => ($u['plan'] ?? '') === 'premium' && is_string($exp) && strtotime($exp) > time(),
        'expires' => is_string($exp) ? $exp : null,
        'credits' => (int)($u['premium_credits'] ?? 0),
    ];
}

/** Tandai pekerjaan macet (>15 menit) sebagai gagal dan kembalikan kuotanya. */
function premium_expire_stale(int $userId): void {
    $db = getDB();
    $st = $db->prepare(
        "UPDATE hosted_invitations SET status = 'failed', error = 'Waktu pembuatan habis'
         WHERE user_id = ? AND status IN ('queued','running')
           AND updated_at < (NOW() - INTERVAL 15 MINUTE)"
    );
    $st->execute([$userId]);
    $n = $st->rowCount();
    if ($n > 0) {
        $db->prepare("UPDATE users SET premium_credits = premium_credits + ? WHERE id = ?")->execute([$n, $userId]);
    }
}
