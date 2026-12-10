<?php
require_once __DIR__ . '/../../lib/layout.php';
require_once __DIR__ . '/../../lib/payment.php';
require_once __DIR__ . '/../../lib/premium.php';

require_user();

$orderId = $_GET['order_id'] ?? '';
$payment = null;

if (is_string($orderId) && $orderId !== '') {
    $stmt = getDB()->prepare(
        "SELECT amount, status, plan, created_at
        FROM payments
        WHERE midtrans_order_id=? AND user_id=?
        LIMIT 1"
    );
    $stmt->execute([$orderId, current_user()['id']]);
    $payment = $stmt->fetch();
}

$planInfo = $payment ? premium_plan_info((string)$payment['plan']) : null;
$planLabel = $planInfo ? 'Premium' : 'Pro';

app_header('Status Pembayaran');

if (!$payment): ?>
    <section class="card">
        <h2 class="card-title">Pembayaran tidak ditemukan</h2>
        <a class="btn-primary" href="dashboard.php">Kembali ke Dashboard</a>
    </section>
<?php elseif (in_array($payment['status'], ['settlement', 'capture'], true)): ?>
    <section class="card pay-ok" data-confetti="pay-<?= e((string)($payment['order_id'] ?? $payment['id'] ?? '')) ?>">
        <div class="pay-hero">
            <span class="pay-check"><?= icon('check') ?></span>
            <h2>Pembayaran berhasil</h2>
            <span class="badge b-ok pay-badge">Lunas</span>
        </div>
        <?php if ($planInfo): ?>
            <?php $ps = premium_status((int)current_user()['id']); ?>
            <p class="pay-lead">Paket Premium kamu sudah aktif. Undanganmu bisa dibuat otomatis oleh AI dan langsung online selama masa aktif paket.</p>
            <div class="pay-amount"><small>Total dibayar</small><strong>Rp<?= number_format((int)$payment['amount'], 0, ',', '.') ?></strong></div>
            <dl class="pay-grid">
                <div><dt>Paket</dt><dd><?= e($planInfo['name']) ?></dd></div>
                <div><dt>Berlaku sampai</dt><dd><?= $ps['expires'] ? e(fmt_date($ps['expires'], false)) : '-' ?></dd></div>
                <div><dt>Sisa kuota pembuatan AI</dt><dd><?= (int)$ps['credits'] ?> kali</dd></div>
                <div class="pay-wide"><dt>No. pesanan</dt>
                    <dd class="pay-order"><code><?= e($orderId) ?></code><button type="button" class="btn-outline btn-sm" data-copy="<?= e($orderId) ?>" data-label="Salin">Salin</button></dd>
                </div>
            </dl>
        <?php else: ?>
            <p class="pay-lead">Paket Pro kamu aktif selama 30 hari.</p>
        <?php endif; ?>
        <div class="form-actions pay-actions">
            <?php if ($planInfo && has_page('premium.php')): ?>
                <a class="btn-primary" href="premium.php">Buat undangan Premium</a>
                <a class="btn-outline" href="dashboard.php">Ke Dashboard</a>
            <?php else: ?>
                <a class="btn-primary" href="dashboard.php">Ke Dashboard</a>
            <?php endif; ?>
            <?php if ($planInfo && has_page('undangan.php')): ?><a class="btn-outline" href="undangan.php">Undangan Saya</a><?php endif; ?>
        </div>
    </section>
<?php else: ?>
    <section class="card">
        <h2 class="card-title">Pembayaran sedang diproses</h2>
        <p class="muted">
            Status: <?= e($payment['status']) ?>.
            Paket <?= $planLabel ?> aktif setelah Midtrans mengonfirmasi pembayaran.
        </p>
        <a class="btn-primary" href="dashboard.php">Ke Dashboard</a>
    </section>
<?php endif;

app_footer();