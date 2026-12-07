<?php
require_once __DIR__ . '/../../lib/layout.php';
require_once __DIR__ . '/../../lib/payment.php';
require_once __DIR__ . '/../../lib/premium.php';

require_user();

$status = premium_status((int)current_user()['id']);

app_header('Paket Premium', 'dashboard', [
    'heading'  => 'Paket Premium',
    'subtitle' => 'Undangan dibuat otomatis oleh AI dan langsung online.',
    'actions'  => '<a class="btn" href="dashboard.php">&larr; Kembali</a>',
]);
?>
<section class="card mb">
    <h2 class="card-title">Status paket</h2>
    <?php if ($status['active']): ?>
        <dl class="kv">
            <div><dt>Status</dt><dd><span class="badge b-ok">Premium aktif</span></dd></div>
            <div><dt>Berlaku sampai</dt><dd><?= e(fmt_date($status['expires'], false)) ?></dd></div>
            <div><dt>Sisa kuota pembuatan AI</dt><dd><?= (int)$status['credits'] ?> kali</dd></div>
        </dl>
    <?php else: ?>
        <p class="muted">Kamu belum memiliki paket Premium aktif. Pilih paket di bawah untuk membuat undangan otomatis dan langsung mempublikasikannya.</p>
    <?php endif; ?>
</section>

<section class="card">
    <h2 class="card-title">Pilih paket</h2>
    <div class="table-wrap">
        <table class="tbl">
            <thead>
                <tr><th>Paket</th><th>Hosting aktif</th><th class="num">Kuota AI</th><th class="num">Harga</th><th>Aksi</th></tr>
            </thead>
            <tbody>
            <?php foreach (PREMIUM_PLANS as $key => $p): ?>
                <tr>
                    <td class="cell-title"><?= e($p['name']) ?></td>
                    <td><?= (int)$p['days'] ?> hari</td>
                    <td class="num"><?= (int)$p['credits'] ?> kali</td>
                    <td class="num">Rp<?= number_format($p['price'], 0, ',', '.') ?></td>
                    <td>
                        <form method="post" action="checkout_premium.php">
                            <?= csrf_field() ?>
                            <input type="hidden" name="plan" value="<?= e($key) ?>">
                            <button class="btn-primary btn-sm" type="submit">Beli</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <p class="small muted" style="margin-top:12px;">Sekali bayar, tanpa langganan otomatis. Premium sudah mencakup semua fitur Pro. Membeli lagi saat Premium masih aktif menambah masa aktif dan kuota. Jika Paket Pro kamu masih berjalan, masa aktifnya digantikan oleh Premium. Setelah masa aktif habis, halaman undangan online tidak lagi dapat dibuka.</p>
</section>
<?php app_footer();
