<?php
require_once __DIR__ . '/../../lib/layout.php';
require_user();

$db  = getDB();
$uid = (int)$_SESSION['user']['id'];

/* Pesan flash gaya lama (dipakai edit.php/delete.php versi lama) dipindah ke sistem pesan baru */
foreach (['save_success' => 'success', 'delete_success' => 'success', 'error' => 'error'] as $k => $type) {
    if ($m = flash($k)) {
        msg_add($type, $m);
        unset($_SESSION['flash'][$k]);
    }
}

/* Tanggal "hari ini" menurut database, supaya grafik 7 hari selaras dengan created_at */
$today = $db->query("SELECT CURDATE()")->fetchColumn();

/* Statistik utama */
$st = $db->prepare("SELECT COUNT(*) FROM prompts WHERE user_id=?");
$st->execute([$uid]);
$totalUndangan = (int)$st->fetchColumn();

$st = $db->prepare(
    "SELECT COUNT(*) AS total,
            COALESCE(SUM(r.attending='hadir'),0)       AS hadir,
            COALESCE(SUM(r.attending='tidak_hadir'),0) AS tidak,
            COALESCE(SUM(r.attending='belum_pasti'),0) AS belum,
            COALESCE(SUM(CASE WHEN r.attending='hadir' THEN r.guests ELSE 0 END),0) AS tamu_hadir
     FROM rsvps r JOIN prompts p ON p.id=r.prompt_id WHERE p.user_id=?"
);
$st->execute([$uid]);
$rs = $st->fetch();

$st = $db->prepare("SELECT COUNT(*) FROM wishes w JOIN prompts p ON p.id=w.prompt_id WHERE p.user_id=?");
$st->execute([$uid]);
$totalWishes = (int)$st->fetchColumn();

/* Kuota harian */
$quota = daily_quota();

if ($quota === null) {
    $used = 0;
    $remaining = null;
} else {
    $st = $db->prepare("SELECT count FROM quota_logs WHERE user_id=? AND date=?");
    $st->execute([$uid, date('Y-m-d')]);
    $used = (int)($st->fetchColumn() ?: 0);
    $remaining = max(0, $quota - $used);
}

/* RSVP 7 hari terakhir */
$st = $db->prepare(
    "SELECT DATE(r.created_at) d, COUNT(*) c
     FROM rsvps r JOIN prompts p ON p.id=r.prompt_id
     WHERE p.user_id=? AND r.created_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
     GROUP BY DATE(r.created_at)"
);
$st->execute([$uid]);
$perDay = array_column($st->fetchAll(), 'c', 'd');
$days = [];
for ($i = 6; $i >= 0; $i--) {
    $d = date('Y-m-d', strtotime($today . " -$i day"));
    $days[] = ['label' => date('d/m', strtotime($d)), 'count' => (int)($perDay[$d] ?? 0)];
}
$maxDay = max(1, max(array_column($days, 'count')));

/* Undangan & RSVP terbaru */
$st = $db->prepare(
    "SELECT p.id, p.title, p.created_at,
            (SELECT COUNT(*) FROM rsvps WHERE prompt_id=p.id) AS rsvp_count
     FROM prompts p WHERE p.user_id=? ORDER BY p.id DESC LIMIT 5"
);
$st->execute([$uid]);
$recent = $st->fetchAll();

$st = $db->prepare(
    "SELECT r.name, r.attending, r.guests, r.created_at, p.title
     FROM rsvps r JOIN prompts p ON p.id=r.prompt_id WHERE p.user_id=? ORDER BY r.id DESC LIMIT 5"
);
$st->execute([$uid]);
$recentRsvp = $st->fetchAll();

$respTotal = max(1, (int)$rs['total']);
$firstName = explode(' ', trim($_SESSION['user']['name']))[0];

$nowWita = new DateTime('now', new DateTimeZone('Asia/Makassar'));
$jam    = (int)$nowWita->format('G');
$sapa   = $jam >= 4 && $jam < 11 ? 'Selamat pagi' : ($jam < 15 ? 'Selamat siang' : ($jam < 18 ? 'Selamat sore' : 'Selamat malam'));
$hariId = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
$blnId  = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
$tglId  = $hariId[(int)$nowWita->format('w')] . ', ' . $nowWita->format('j') . ' ' . $blnId[(int)$nowWita->format('n')] . ' ' . $nowWita->format('Y');
app_header('Ringkasan', 'dashboard', [
    'heading'  => $sapa . ', ' . $firstName,
    'subtitle' => $tglId . ' · Ringkasan undangan, RSVP, dan ucapan dari tamu kamu.',
    'actions'  => '<a class="btn-primary" href="generator.php">' . icon('plus') . ' Buat Undangan</a>',
]);
?>
<section class="stats">
    <div class="stat"><span class="stat-ico"><?= icon('list') ?></span><div><div class="stat-val"><?= $totalUndangan ?></div><div class="stat-label">Undangan dibuat</div></div></div>
    <div class="stat"><span class="stat-ico"><?= icon('check') ?></span><div><div class="stat-val"><?= (int)$rs['total'] ?></div><div class="stat-label">RSVP masuk</div></div></div>
    <div class="stat"><span class="stat-ico"><?= icon('users') ?></span><div><div class="stat-val"><?= (int)$rs['tamu_hadir'] ?></div><div class="stat-label">Tamu akan hadir</div></div></div>
    <div class="stat"><span class="stat-ico"><?= icon('chat') ?></span><div><div class="stat-val"><?= $totalWishes ?></div><div class="stat-label">Ucapan tamu</div></div></div>
</section>

<?php
$nsLink = has_page('undangan.php') ? 'undangan.php' : 'generator.php';
$nsSteps = [
    ['Buat undangan pertamamu', (int)$totalUndangan > 0, 'generator.php', 'Buat undangan'],
    ['Terima RSVP pertama dari tamu', (int)$rs['total'] > 0, $nsLink, 'Lihat undangan'],
    ['Terima ucapan pertama dari tamu', (int)$totalWishes > 0, $nsLink, 'Lihat undangan'],
];
$nsDone = count(array_filter(array_column($nsSteps, 1)));
if ($nsDone < count($nsSteps)):
?>
<section class="card nextsteps">
    <div class="ns-head">
        <h2 class="card-title">Langkah berikutnya</h2>
        <span class="ns-count"><?= $nsDone ?> dari <?= count($nsSteps) ?> selesai</span>
    </div>
    <div class="ns-bar" aria-hidden="true"><span style="width:<?= round($nsDone / count($nsSteps) * 100) ?>%"></span></div>
    <ol class="ns-list">
        <?php foreach ($nsSteps as $i => $st): ?>
            <li class="<?= $st[1] ? 'done' : '' ?>">
                <span class="ns-dot"><?= $st[1] ? icon('check') : ($i + 1) ?></span>
                <span class="ns-text"><?= e($st[0]) ?></span>
                <?php if (!$st[1]): ?><a href="<?= e($st[2]) ?>"><?= e($st[3]) ?> &rarr;</a><?php endif; ?>
            </li>
        <?php endforeach; ?>
    </ol>
</section>
<?php endif; ?>

<div class="grid-2 mb">
    <section class="card">
        <h2 class="card-title">Kehadiran tamu</h2>
        <?php if ((int)$rs['total'] === 0): ?>
            <p class="muted">Belum ada RSVP. Begitu tamu mengisi RSVP di website undangan, ringkasannya muncul di sini.</p>
        <?php else: ?>
            <div class="stack" role="img" aria-label="Komposisi kehadiran">
                <span class="seg-ok"   style="width:<?= round($rs['hadir'] / $respTotal * 100, 1) ?>%"></span>
                <span class="seg-warn" style="width:<?= round($rs['belum'] / $respTotal * 100, 1) ?>%"></span>
                <span class="seg-no"   style="width:<?= round($rs['tidak'] / $respTotal * 100, 1) ?>%"></span>
            </div>
            <div class="legend">
                <span><i class="seg-ok"></i>Hadir <?= (int)$rs['hadir'] ?></span>
                <span><i class="seg-warn"></i>Belum pasti <?= (int)$rs['belum'] ?></span>
                <span><i class="seg-no"></i>Tidak hadir <?= (int)$rs['tidak'] ?></span>
            </div>
        <?php endif; ?>
        <h3 class="card-sub">RSVP 7 hari terakhir</h3>
        <div class="bars">
            <?php foreach ($days as $d): ?>
                <div class="bar" title="<?= e($d['label']) ?>: <?= $d['count'] ?> RSVP">
                    <em><?= $d['count'] ?: '' ?></em>
                    <b style="height:<?= max(3, round($d['count'] / $maxDay * 70)) ?>px"></b>
                    <small><?= e($d['label']) ?></small>
                </div>
            <?php endforeach; ?>
        </div>
    </section>

    <?php
    require_once __DIR__ . '/../../lib/payment.php';
    require_once __DIR__ . '/../../lib/premium.php';
    $prem = premium_status((int)current_user()['id']);
    ?>
    <section class="card">
        <h2 class="card-title">Paket &amp; kuota</h2>
        <?php if ($quota === null): ?>
            <p><strong><?= $prem['active'] ? 'Paket Premium aktif' : 'Paket Pro aktif' ?></strong></p>
            <?php if ($prem['active']): ?><p class="small muted">Sisa kuota pembuatan AI: <strong><?= (int)$prem['credits'] ?></strong> kali.</p><?php endif; ?>
            <p class="small muted">Prompt tanpa batas sampai <?= e(fmt_date($_SESSION['user']['subscription_expires_at'], false)) ?>.</p>
        <?php else: ?>
            <p><strong><?= $remaining ?></strong> dari <?= $quota ?> kuota tersisa</p>
            <div class="meter" role="progressbar" aria-valuenow="<?= $used ?>" aria-valuemin="0" aria-valuemax="<?= $quota ?>"><span style="width:<?= min(100, round($used / $quota * 100)) ?>%"></span></div>
            <p class="small muted">Kuota direset otomatis setiap hari.</p>
            <form method="post" action="checkout.php" class="form-actions">
                <?= csrf_field() ?>
                <button class="btn-primary" type="submit">Upgrade Pro: Rp18.000 / 30 hari</button>
            </form>
        <?php endif; ?>

        <?php if (!$prem['active']): ?>
            <div style="margin-top:18px;padding-top:16px;border-top:1px solid var(--line);">
                <p><strong>Coba Premium</strong></p>
                <p class="small muted">Undangan dibuat otomatis oleh AI dan langsung online. Mulai Rp<?= number_format(min(array_column(PREMIUM_PLANS, 'price')), 0, ',', '.') ?>.</p>
                <a class="btn-outline btn-sm" href="premium.php">Lihat paket</a>
            </div>
        <?php endif; ?>

    </section>
</div>

<section class="card">
        <h2 class="card-title">Undangan terbaru
            <?php if (has_page('undangan.php')): ?><a href="undangan.php">Lihat semua</a><?php endif; ?>
        </h2>
        <?php if (!$recent): ?>
            <p class="muted">Belum ada undangan. <a href="generator.php">Buat yang pertama</a>.</p>
        <?php else: ?>
            <?php foreach ($recent as $r): ?>
                <div class="list-row">
                    <?php if (has_page('detail.php')): ?>
                        <a class="list-main" href="detail.php?id=<?= (int)$r['id'] ?>"><?= e($r['title']) ?><small><?= e(fmt_date($r['created_at'])) ?></small></a>
                    <?php else: ?>
                        <span class="list-main"><?= e($r['title']) ?><small><?= e(fmt_date($r['created_at'])) ?></small></span>
                    <?php endif; ?>
                    <span class="badge b-accent nowrap"><?= (int)$r['rsvp_count'] ?> RSVP</span>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
</section>

<section class="card">
    <h2 class="card-title">RSVP terbaru
        <?php if (has_page('rsvp.php')): ?><a href="rsvp.php">Kelola RSVP</a><?php endif; ?>
    </h2>
    <?php if (!$recentRsvp): ?>
        <p class="muted">Belum ada RSVP masuk.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="tbl">
                <thead><tr><th>Nama</th><th>Status</th><th class="num">Tamu</th><th>Undangan</th><th>Waktu</th></tr></thead>
                <tbody>
                <?php foreach ($recentRsvp as $r): ?>
                    <tr>
                        <td class="cell-title"><?= e($r['name']) ?></td>
                        <td><?= attending_badge($r['attending']) ?></td>
                        <td class="num"><?= (int)$r['guests'] ?></td>
                        <td class="cell-sub"><?= e($r['title']) ?></td>
                        <td class="cell-sub nowrap"><?= e(fmt_date($r['created_at'])) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
<?php app_footer();