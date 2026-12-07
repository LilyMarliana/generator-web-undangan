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
    <section class="card">
        <h2 class="card-title">Pembayaran berhasil <span class="badge b-ok">Lunas</span></h2>
        <?php if ($planInfo): ?>
            <?php $ps = premium_status((int)current_user()['id']); ?>
            <p>Paket Premium kamu sudah aktif. Undanganmu bisa dibuat otomatis oleh AI dan langsung online selama masa aktif paket.</p>
            <dl class="kv">
                <div><dt>Paket</dt><dd><?= e($planInfo['name']) ?></dd></div>
                <div><dt>Dibayar</dt><dd>Rp<?= number_format((int)$payment['amount'], 0, ',', '.') ?></dd></div>
                <div><dt>Berlaku sampai</dt><dd><?= $ps['expires'] ? e(fmt_date($ps['expires'], false)) : '-' ?></dd></div>
                <div><dt>Sisa kuota pembuatan AI</dt><dd><?= (int)$ps['credits'] ?> kali</dd></div>
                <div><dt>No. pesanan</dt><dd class="mono"><?= e($orderId) ?></dd></div>
            </dl>
        <?php else: ?>
            <p>Paket Pro kamu aktif selama 30 hari.</p>
        <?php endif; ?>
        <div class="form-actions">
            <a class="btn-primary" href="dashboard.php">Ke Dashboard</a>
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