<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../lib/auth.php';

$base   = rtrim(BASE_URL, '/');
$in     = is_logged_in();
$dash   = $base . ($in ? (($_SESSION['user']['role'] ?? '') === 'admin' ? '/pages/admin/dashboard.php' : '/pages/user/dashboard.php') : '/pages/login.php');
$harga  = 'Rp' . number_format(defined('PRO_PRICE') ? PRO_PRICE : 18000, 0, ',', '.');
$hari   = defined('PRO_DURATION_DAYS') ? PRO_DURATION_DAYS : 30;
$waNum  = '6281958431365';
$wa     = 'https://wa.me/' . $waNum . '?text=' . rawurlencode('Halo Invitia, saya ingin bertanya.');
$ig     = 'https://www.instagram.com/'; // ganti dengan link akun Instagram Invitia
$waE    = e($wa);
$igE    = e($ig);
$apiUrl = $base . '/api.php';
$upd    = 'Terakhir diperbarui: 8 Desember 2026';

$P = [];
$P['tentang'] = ['Tentang kami', <<<HTML
<p>Invitia membantu pasangan membuat website undangan pernikahan tanpa menulis kode dan tanpa menulis prompt dari nol. Kamu mengisi formulir lima langkah, lalu kami menyusun prompt lengkap yang siap kamu tempelkan ke AI favoritmu (ChatGPT, Claude, Cursor, dan lainnya). Kalau ingin lebih praktis, paket Premium membuatkan undangannya sekaligus dan langsung meng-hosting-nya.</p>
<div class="cards"><div><b>Wizard 5 langkah</b>Data pernikahan, tema, elemen, cerita, lalu review.</div><div><b>Prompt siap pakai</b>Instruksi desain dan teknis yang rinci untuk AI.</div><div><b>RSVP &amp; ucapan</b>API dengan kunci unik per undangan, hasilnya tampil di dashboard.</div><div><b>Undangan otomatis</b>Paket Premium: AI membuat undangannya dan kami yang meng-hosting-nya.</div></div>
<h3>Untuk siapa?</h3>
<p>Untuk pasangan yang ingin undangan digital yang personal tanpa belajar coding, dan untuk yang sudah punya AI favorit tetapi butuh prompt yang rapi dan lengkap. Tema, warna, musik, dan cerita bisa kamu atur sendiri.</p>
<h3>Pilihan paket</h3>
<ul><li><b>Free:</b> 5 prompt per hari, cukup untuk satu undangan lengkap.</li>
<li><b>Pro:</b> prompt tanpa batas harian selama {$hari} hari.</li>
<li><b>Premium:</b> undangan dibuat otomatis oleh AI dan di-hosting di alamat khusus, mulai Rp38.000 untuk 7 hari.</li></ul>
<p>Detail harga ada di halaman <a href="?p=paket">Paket &amp; Harga</a>.</p>
<p>Invitia dikembangkan oleh tim mahasiswa sebagai proyek SaaS. Kritik dan saran sangat kami hargai, lihat halaman <a href="?p=kontak">Hubungi kami</a>.</p>
HTML];
$P['cara-penggunaan'] = ['Cara penggunaan', <<<HTML
<p>Ada dua cara memakai Invitia. Pilih sesuai paketmu.</p>
<h3>Cara 1: Lewat prompt (Free dan Pro)</h3>
<ol class="steps">
<li><b>Daftar atau masuk.</b> Bisa dengan email atau akun Google.</li>
<li><b>Buka Buat Undangan</b> dan isi lima langkah: Data Pernikahan, Tema &amp; Gaya Visual, Elemen Website &amp; Upload, Cerita &amp; Ucapan, lalu Review &amp; Generate. Contoh: pasangan <i>Marliana &amp; Choi Seungcheol</i>.</li>
<li><b>Salin prompt</b> yang dihasilkan dan tempel ke AI developer pilihanmu.</li>
<li><b>Pasang website</b> hasil AI. Form RSVP dan ucapan sudah terhubung ke API milik undanganmu.</li>
<li><b>Pantau di dashboard.</b> Lihat RSVP, ekspor daftar tamu, dan sembunyikan ucapan yang tidak pantas.</li>
</ol>
<h3>Cara 2: Otomatis (Premium)</h3>
<ol class="steps">
<li><b>Pilih paket Premium</b> dari kartu Premium di dashboard (7, 14, atau 30 hari), lalu bayar lewat Midtrans.</li>
<li><b>Buat prompt</b> lewat wizard lima langkah seperti biasa.</li>
<li><b>Buka detail prompt</b>, cari kartu Undangan Online, lalu tekan <b>Buat Otomatis</b>. Prosesnya berjalan di latar belakang dan statusnya diperbarui sendiri.</li>
<li><b>Bagikan alamat undangan</b> yang muncul. Form RSVP dan ucapan sudah terhubung otomatis.</li>
<li><b>Pantau di dashboard</b> seperti biasa.</li>
</ol>
<p class="note">Setiap pembuatan otomatis memakai 1 kuota, dan kuota dikembalikan otomatis kalau pembuatannya gagal. Undangan yang di-hosting bisa dibuka selama masa Premium aktif.</p>
<p class="note">Tips: tulis cerita dan ucapan secara garis besar saja. AI yang akan merapikan bahasanya. Foto maksimal 2 MB dan musik maksimal 5 MB.</p>
HTML];
$P['paket'] = ['Paket & Harga', <<<HTML
<table><thead><tr><th></th><th>Free</th><th>Pro</th><th>Premium</th></tr></thead><tbody>
<tr><th>Harga</th><td>Rp0</td><td>{$harga} / {$hari} hari</td><td>mulai Rp38.000 / 7 hari</td></tr>
<tr><th>Prompt per hari</th><td>5</td><td>Tanpa batas</td><td>Tanpa batas</td></tr>
<tr><th>Wizard, tema, elemen website</th><td>✓</td><td>✓</td><td>✓</td></tr>
<tr><th>API RSVP &amp; ucapan, ekspor RSVP</th><td>✓</td><td>✓</td><td>✓</td></tr>
<tr><th>Undangan dibuat otomatis oleh AI</th><td>–</td><td>–</td><td>✓</td></tr>
<tr><th>Hosting undangan online</th><td>–</td><td>–</td><td>✓</td></tr>
</tbody></table>
<h3>Cara upgrade</h3>
<p>Masuk ke dashboard, pilih upgrade ke Pro atau paket Premium, lalu bayar lewat Midtrans. Paket aktif otomatis setelah pembayaran lunas dan berlaku {$hari} hari. Membayar lagi sebelum masa aktif habis akan menambah {$hari} hari dari sisa masa aktifmu. Pro tidak diperpanjang otomatis.</p>
<h3>Paket Premium</h3>
<p>Premium membuat undangan website otomatis dengan AI dan men-hosting-nya di alamat khusus. Semua fitur Pro sudah termasuk.</p>
<table><thead><tr><th>Paket</th><th>Harga</th><th>Pembuatan AI</th></tr></thead><tbody>
<tr><th>7 hari</th><td>Rp38.000</td><td>3 kali</td></tr>
<tr><th>14 hari</th><td>Rp45.000</td><td>5 kali</td></tr>
<tr><th>30 hari</th><td>Rp50.000</td><td>10 kali</td></tr>
</tbody></table>
<p>Undangan yang di-hosting hanya bisa dibuka selama masa Premium aktif. Pilih paketnya dari kartu Premium di dashboard.</p>
HTML];
$P['faq'] = ['Pertanyaan umum', <<<HTML
<details open><summary>Apakah hasilnya langsung berupa website?</summary><p>Pada paket Free dan Pro, Invitia menghasilkan prompt yang kamu berikan ke AI untuk menulis kode website undangannya. Pada paket Premium, undangannya dibuat otomatis dan langsung di-hosting.</p></details>
<details><summary>Saya tidak bisa coding, apakah tetap bisa?</summary><p>Bisa. Kamu hanya mengisi formulir dan menyalin hasilnya, atau memakai Premium agar undangannya dibuat otomatis.</p></details>
<details><summary>Berapa kuota harian?</summary><p>Free mendapat 5 prompt per hari dan reset setiap hari. Pro dan Premium tidak dibatasi per hari.</p></details>
<details><summary>Bagaimana RSVP dan ucapan tamu tersimpan?</summary><p>Setiap undangan punya API key unik. Website undangan mengirim data ke API, lalu muncul di dashboard-mu.</p></details>
<details><summary>Apakah Pro diperpanjang otomatis?</summary><p>Tidak. Setiap pembayaran menambah {$hari} hari masa aktif.</p></details>
<details><summary>Apa bedanya Premium dengan Pro?</summary><p>Premium membuat undangan otomatis dengan AI dan meng-hosting-nya di alamat khusus, selama masa Premium aktif. Pro hanya membuka prompt tanpa batas harian.</p></details>
<details><summary>Berapa kali bisa membuat undangan otomatis?</summary><p>Sesuai kuota paket Premium: 3 kali (7 hari), 5 kali (14 hari), atau 10 kali (30 hari). Jika pembuatan gagal, kuota dikembalikan otomatis.</p></details>
<details><summary>Sampai kapan undangan Premium bisa dibuka?</summary><p>Selama masa Premium aktif. Setelah berakhir, tautannya menampilkan pesan bahwa masa aktif telah berakhir. Dengan membeli paket lagi, undangannya bisa dibuka kembali.</p></details>
<details><summary>Apakah isi undangan saya dikirim ke AI?</summary><p>Hanya pada paket Premium, saat kamu menekan Buat Otomatis: isi prompt dikirim ke Google Gemini untuk menyusun undangan. Pada Free dan Pro, kamu sendiri yang menempelkan prompt ke AI pilihanmu.</p></details>
<details><summary>Foto dan musik apa yang bisa diunggah?</summary><p>Foto maksimal 2 MB dan musik maksimal 5 MB. Keduanya disimpan di penyimpanan cloud dan dihapus saat prompt terkait dihapus.</p></details>
<details><summary>Boleh mengedit setelah prompt dibuat?</summary><p>Boleh. Prompt tersimpan di dashboard dan bisa diedit, dihapus, atau di-generate ulang.</p></details>
HTML];
$P['api'] = ['Panduan integrasi API', '<p>Setiap undangan memiliki API key unik di halaman detailnya. Semua respons berformat JSON dengan kolom <code>success</code>. Bila gagal, ada kolom <code>error</code>.</p>'
 . '<p>Base URL: <code>' . e($apiUrl) . '</code></p>'
 . '<table><thead><tr><th>Endpoint</th><th>Fungsi</th></tr></thead><tbody>'
 . '<tr><td><code>GET ?action=info&amp;api_key=KEY</code></td><td>Nama mempelai</td></tr>'
 . '<tr><td><code>GET ?action=rsvp&amp;api_key=KEY</code></td><td>Daftar RSVP</td></tr>'
 . '<tr><td><code>POST ?action=rsvp&amp;api_key=KEY</code></td><td>Kirim RSVP</td></tr>'
 . '<tr><td><code>GET ?action=wish&amp;api_key=KEY</code></td><td>Daftar ucapan (yang disembunyikan tidak tampil)</td></tr>'
 . '<tr><td><code>POST ?action=wish&amp;api_key=KEY</code></td><td>Kirim ucapan</td></tr></tbody></table>'
 . '<pre>POST ?action=rsvp&amp;api_key=KEY
{ "name": "Choi Seungcheol", "attending": "hadir", "guests": 2, "message": "Selamat!" }

POST ?action=wish&amp;api_key=KEY
{ "name": "Marliana", "message": "Semoga bahagia selalu" }</pre>'
 . '<p class="note"><code>attending</code> berisi <code>hadir</code>, <code>tidak_hadir</code>, atau <code>belum_pasti</code>. Batas: nama 100 karakter, pesan 1000 karakter, tamu 1 sampai 50, dan 30 kiriman per menit per undangan.</p>'];
$P['syarat'] = ['Syarat & ketentuan', <<<HTML
<h3>Penggunaan layanan</h3>
<ul><li>Invitia adalah alat untuk menyusun prompt undangan pernikahan digital, dan pada paket Premium juga membuat serta meng-hosting undangannya.</li>
<li>Akun yang menyalahgunakan layanan, misalnya spam lewat API, dapat dinonaktifkan oleh admin.</li></ul>
<h3>Konten</h3>
<ul><li>Kamu bertanggung jawab atas data, foto, dan musik yang kamu unggah. Jangan mengunggah konten yang melanggar hukum atau hak pihak lain.</li>
<li>Pada paket Premium, undangan dibuat oleh AI. Periksa hasilnya (nama, tanggal, lokasi, dan tautan) sebelum dibagikan, karena AI bisa melakukan kesalahan.</li></ul>
<h3>Paket dan kuota</h3>
<ul><li>Kuota harian mengikuti paket yang aktif.</li>
<li>Paket Pro dan Premium tidak diperpanjang otomatis. Setiap pembayaran menambah masa aktif.</li>
<li>Kuota pembuatan undangan otomatis hanya bisa dipakai selama masa Premium aktif.</li></ul>
<h3>Undangan yang di-hosting</h3>
<ul><li>Siapa pun yang memiliki tautannya dapat membuka undangan. Bagikan hanya kepada tamu yang kamu inginkan.</li>
<li>Undangan hanya bisa dibuka selama masa Premium aktif. Setelah berakhir, tautannya menampilkan pesan bahwa masa aktif telah berakhir.</li></ul>
<h3>Perubahan ketentuan</h3>
<ul><li>Kami dapat memperbarui ketentuan ini dari waktu ke waktu. Versi terbaru selalu ada di halaman ini.</li></ul>
<p class="note">{$upd}</p>
HTML];
$P['privasi'] = ['Kebijakan privasi', <<<HTML
<h3>Data yang kami simpan</h3>
<ul><li>Nama, email, data undangan, serta RSVP dan ucapan yang dikirim tamu.</li>
<li><b>Login:</b> dikelola lewat Supabase Auth (email atau Google). Kami tidak melihat kata sandi Google-mu.</li>
<li><b>Foto dan musik:</b> disimpan di penyimpanan cloud (AWS S3, wilayah Sydney) dan dihapus saat prompt terkait dihapus.</li>
<li><b>Pembayaran:</b> diproses Midtrans. Kami hanya menyimpan nomor pesanan, nominal, status, dan notifikasi transaksi, bukan data kartu atau rekeningmu.</li>
<li><b>Cookie:</b> hanya cookie sesi untuk menjaga login dan keamanan formulir.</li></ul>
<h3>Layanan pihak ketiga</h3>
<ul><li><b>Supabase</b> untuk login, <b>Midtrans</b> untuk pembayaran, dan <b>Amazon Web Services</b> untuk server dan penyimpanan file.</li>
<li><b>Google Gemini (khusus Premium):</b> saat kamu menekan Buat Otomatis, isi prompt (data pasangan, cerita, dan tautan foto serta musik) dikirim ke Google Gemini API untuk menyusun undangan. Pengolahannya mengikuti ketentuan Google. Pada paket Free dan Pro, Invitia tidak mengirim data ke AI; kamu sendiri yang menempelkan prompt ke AI pilihanmu.</li></ul>
<h3>Undangan yang di-hosting</h3>
<ul><li>Undangan Premium dapat dibuka oleh siapa pun yang memiliki tautannya. Alamatnya memakai kode acak yang sulit ditebak, tetapi tetap bagikan hanya kepada tamu yang kamu inginkan.</li></ul>
<h3>Hak dan komitmen kami</h3>
<ul><li>Kamu dapat menghapus prompt milikmu sendiri lewat dashboard. Untuk permintaan lain terkait datamu, hubungi kami lewat halaman <a href="?p=kontak">Hubungi kami</a>.</li>
<li>Kami tidak menjual data pengguna.</li></ul>
<p class="note">{$upd}</p>
HTML];
$P['pembayaran'] = ['Kebijakan pembayaran', <<<HTML
<h3>Harga</h3>
<ul><li>Pro berharga {$harga} untuk {$hari} hari, dibayar sekali tanpa langganan otomatis.</li>
<li>Premium tersedia dalam tiga pilihan: 7 hari Rp38.000 (3 kuota pembuatan), 14 hari Rp45.000 (5 kuota), dan 30 hari Rp50.000 (10 kuota).</li></ul>
<h3>Pembayaran</h3>
<ul><li>Pembayaran diproses oleh Midtrans dengan berbagai metode yang tersedia di halaman bayar.</li>
<li>Paket aktif otomatis setelah pembayaran lunas. Jika belum aktif setelah beberapa menit, muat ulang dashboard lalu hubungi kami.</li>
<li>Tagihan yang tidak dibayar akan kedaluwarsa dan tidak dikenakan biaya.</li></ul>
<h3>Perpanjangan dan kuota</h3>
<ul><li>Membayar lagi sebelum masa aktif habis menambah masa aktif dari sisa waktumu.</li>
<li>Kuota pembuatan Premium dipakai satu per satu, dan dikembalikan otomatis jika pembuatannya gagal.</li></ul>
<h3>Pengembalian dana</h3>
<ul><li>Permintaan pengembalian dana ditinjau satu per satu. Ajukan lewat halaman <a href="?p=kontak">Hubungi kami</a> dengan menyertakan nomor pesanan.</li></ul>
<p class="note">{$upd}</p>
HTML];
$P['kontak'] = ['Hubungi kami', <<<HTML
<p>Ada pertanyaan, kendala, atau saran? Pilih cara yang paling nyaman buatmu. Kami berusaha membalas secepatnya.</p>
<div class="cc">
<a class="cc-i wa" href="{$waE}" target="_blank" rel="noopener"><b>WhatsApp</b><span>+62 819-5843-1365</span><em>Chat langsung →</em></a>
<a class="cc-i ig" href="{$igE}" target="_blank" rel="noopener"><b>Instagram</b><span>Segera hadir</span><em>Kunjungi →</em></a>
</div>

<h3>Bantuan cepat</h3>
<p>Jawabannya mungkin sudah ada di sini:</p>
<div class="cards">
<a href="?p=paket"><b>Paket &amp; harga</b>Pro, Premium, masa aktif, dan cara bayar.</a>
<a href="?p=pembayaran"><b>Masalah pembayaran</b>Paket belum aktif atau butuh pengembalian dana.</a>
<a href="?p=api"><b>Integrasi API</b>Endpoint RSVP dan ucapan tamu.</a>
<a href="?p=faq"><b>Pertanyaan umum</b>Jawaban untuk hal yang paling sering ditanyakan.</a>
</div>

<h3>Kirim pesan lewat WhatsApp</h3>
<p>Isi form ini, lalu kami buka WhatsApp dengan pesan yang sudah terisi. Kamu tinggal menekan kirim.</p>
<form class="wf" id="waForm">
<label for="wfName">Nama</label>
<input id="wfName" type="text" maxlength="60" placeholder="Nama kamu" required>
<label for="wfTopic">Topik</label>
<select id="wfTopic">
<option>Pertanyaan umum</option><option>Kendala teknis</option><option>Pembayaran / upgrade paket</option><option>Pengembalian dana</option><option>Saran &amp; masukan</option><option>Kerja sama</option>
</select>
<label for="wfMsg">Pesan</label>
<textarea id="wfMsg" rows="4" maxlength="600" placeholder="Ceritakan singkat apa yang bisa kami bantu" required></textarea>
<button type="submit" class="btn">Buka WhatsApp</button>
</form>

<h3>Sebelum menghubungi, siapkan</h3>
<ul>
<li>Email akun yang kamu pakai untuk masuk ke Invitia.</li>
<li>Nomor pesanan, kalau menyangkut pembayaran (ada di riwayat transaksi).</li>
<li>Tangkapan layar dan langkah yang kamu lakukan, kalau menyangkut kendala teknis.</li>
</ul>
<p class="note">Demi keamananmu, jangan pernah mengirim kata sandi atau kunci rahasia apa pun lewat WhatsApp maupun Instagram.</p>
HTML];

$p = (isset($_GET['p']) && is_string($_GET['p']) && isset($P[$_GET['p']])) ? $_GET['p'] : 'tentang';
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($P[$p][0]) ?> · Invitia</title>
<link rel="icon" type="image/png" href="<?= e($base) ?>/assets/favicon.png">
<link href="https://fonts.googleapis.com/css2?family=Fraunces:wght@500;600;700&family=Work+Sans:wght@400;500;600&display=swap" rel="stylesheet">
<style>
:root{--ink:#2b241d;--bg:#f6f1e9;--cream:#fbf3e5;--surface:#fffdf9;--accent:#a8503a;--soft:#f1ded6;--border:#e5dcca;--muted:#8a8072;--gut:max(clamp(20px,5vw,44px),calc((100vw - 1280px)/2))}
*{margin:0;padding:0;box-sizing:border-box}html{scroll-behavior:smooth}
body{font:16px/1.7 'Work Sans',system-ui,sans-serif;background:var(--bg);color:var(--ink)}
a{color:var(--accent)}
.nav{display:flex;align-items:center;justify-content:space-between;padding:16px var(--gut);background:rgba(246,241,233,.9);backdrop-filter:blur(10px);border-bottom:1px solid var(--border);position:sticky;top:0;z-index:20}
.nav img{height:30px;width:auto}.nav div{display:flex;gap:20px;font-size:14px}.nav a{text-decoration:none;color:var(--muted)}.nav a:hover{color:var(--accent)}
.hero{text-align:center;padding:40px 20px 28px}
.hero h1{font:700 clamp(30px,5vw,46px)/1.15 'Fraunces',Georgia,serif;animation:up .7s both}
.hero p{color:var(--muted);margin-top:8px;animation:up .7s .1s both}
@keyframes up{from{opacity:0;transform:translateY(16px)}}
.wrap{padding:10px var(--gut) 64px;display:grid;grid-template-columns:250px 1fr;gap:28px;align-items:stretch}
.side{align-self:start;position:sticky;top:84px;display:grid;gap:2px;background:var(--surface);border:1px solid var(--border);border-radius:22px;padding:18px 12px}
.side a{display:block;padding:9px 12px;line-height:1.4;border-radius:12px;text-decoration:none;color:var(--ink);transition:.25s;border:1px solid transparent}
.side a:hover{background:var(--soft);transform:translateX(4px)}
.side a.on{background:var(--accent);color:#fff}
.side-h{font-size:11px;font-weight:600;letter-spacing:.1em;text-transform:uppercase;color:var(--muted);padding:16px 12px 6px}.side-h:first-child{padding-top:2px}
.card{background:var(--surface);border:1px solid var(--border);border-radius:22px;padding:clamp(22px,4vw,40px);animation:up .6s .15s both;min-height:320px;min-width:0;overflow-x:auto}
.card h2{font:700 28px 'Fraunces',Georgia,serif;margin-bottom:16px}.card h3{font:600 20px 'Fraunces',serif;margin:26px 0 8px}
.card p,.card ul,.card ol,.card table,.card pre{margin-bottom:14px}.card ul,.card ol{padding-left:22px}.card li{margin-bottom:6px}
.cards{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:14px;margin:18px 0}
.cards div,.cards a{display:block;background:var(--cream);border:1px solid var(--border);border-radius:16px;padding:16px;font-size:14px;color:#5b5146;text-decoration:none;transition:.3s}
.cards div:hover,.cards a:hover{transform:translateY(-5px);box-shadow:0 14px 28px rgba(43,36,29,.1)}.cards b{display:block;font:600 16px 'Fraunces',serif;color:var(--ink);margin-bottom:4px}
.cc{display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:16px;margin:20px 0}
.cc-i{display:block;border-radius:20px;padding:22px;text-decoration:none;color:#fff;transition:.3s;position:relative;overflow:hidden}
.cc-i:hover{transform:translateY(-5px) rotate(-.5deg);box-shadow:0 18px 34px rgba(43,36,29,.2)}
.cc-i.wa{background:linear-gradient(135deg,#25a85a,#1b7e43)}
.cc-i.ig{background:linear-gradient(135deg,#f5a03a,#e0407a 55%,#8a3ab9)}
.cc-i b{display:block;font:700 22px 'Fraunces',serif}.cc-i span{display:block;opacity:.92;margin:2px 0 14px}.cc-i em{font-style:normal;font-weight:600;font-size:14px}
.wf{display:grid;gap:6px;margin:14px 0 8px}
.wf label{font-size:13px;font-weight:600;color:#5b5146;margin-top:8px}
.wf input,.wf select,.wf textarea{width:100%;padding:11px 14px;border:1px solid var(--border);border-radius:12px;font:inherit;background:var(--surface);color:var(--ink);transition:.2s}
.wf input:focus,.wf select:focus,.wf textarea:focus{outline:2px solid var(--soft);border-color:var(--accent)}
.wf .btn{justify-self:start;margin-top:12px;border:0;cursor:pointer;font:600 16px 'Work Sans',sans-serif}
.steps li::marker{color:var(--accent);font-weight:700}
.note{background:var(--cream);border-left:3px solid var(--accent);padding:12px 16px;border-radius:0 12px 12px 0;font-size:14px;color:#5b5146}
table{width:100%;border-collapse:collapse;font-size:14.5px}
th,td{padding:12px 14px;border-bottom:1px solid var(--border);text-align:left}thead th{background:var(--cream)}
code{background:var(--soft);padding:2px 6px;border-radius:6px;font-size:13px;word-break:break-all}
pre{background:#2b241d;color:#f1ded6;border-radius:14px;padding:16px;overflow-x:auto;font-size:13px;line-height:1.7}
details{border-bottom:1px solid var(--border)}summary{cursor:pointer;padding:16px 28px 16px 0;font-weight:600;list-style:none;position:relative}
summary::-webkit-details-marker{display:none}summary:after{content:"+";position:absolute;right:4px;font-size:22px;color:var(--accent);transition:.3s}
details[open] summary:after{transform:rotate(45deg)}details p{color:#5b5146;animation:up .4s both}
.btn{display:inline-block;background:var(--accent);color:#fff;padding:12px 24px;border-radius:99px;text-decoration:none;font-weight:600;transition:.25s}
.btn:hover{transform:translateY(-3px);box-shadow:0 12px 24px rgba(168,80,58,.3)}
@media(max-width:800px){.wrap{grid-template-columns:1fr;gap:20px}.side{position:static;grid-template-columns:repeat(3,1fr);gap:8px;padding:16px 14px}.side a{display:flex;align-items:center;justify-content:center;text-align:center;white-space:normal;padding:10px 6px;font-size:14px;line-height:1.3;background:var(--cream);border-color:var(--border)}.side a:hover{transform:none}.side a.on{border-color:var(--accent)}.side-h{grid-column:1/-1;text-align:center;padding:10px 0 0}.side-h:first-child{padding-top:0}.card table{font-size:13.5px}.card th,.card td{padding:10px 8px}}
@media(max-width:420px){.side a{font-size:13px;padding:10px 4px}}
@media(prefers-reduced-motion:reduce){*{animation:none!important;transition:none!important}}
</style>
</head>
<body>
<nav class="nav">
    <a href="<?= e($base) ?>/index.php"><img src="<?= e($base) ?>/assets/logo-wordmark.png" alt="Invitia"></a>
    <div><a href="<?= e($base) ?>/index.php">Beranda</a><a href="<?= e($dash) ?>"><?= $in ? 'Dashboard' : 'Masuk' ?></a></div>
</nav>
<header class="hero"><h1>Pusat Bantuan</h1><p>Panduan, kebijakan, dan jawaban untuk pengguna Invitia.</p></header>
<div class="wrap">
    <aside class="side" aria-label="Menu bantuan">
        <?php
        $sideGroups = ['Perusahaan' => ['tentang', 'cara-penggunaan', 'kontak'], 'Bantuan' => ['paket', 'faq', 'api'], 'Kebijakan' => ['syarat', 'privasi', 'pembayaran']];
        $sideRest = array_values(array_diff(array_keys($P), array_merge(...array_values($sideGroups))));
        if ($sideRest) { $sideGroups['Lainnya'] = $sideRest; }
        foreach ($sideGroups as $sideLabel => $sideKeys): ?>
        <p class="side-h"><?= e($sideLabel) ?></p>
        <?php foreach ($sideKeys as $sk): if (!isset($P[$sk])) { continue; } ?><a href="?p=<?= e($sk) ?>" class="<?= $sk === $p ? 'on' : '' ?>"><?= e($P[$sk][0]) ?></a><?php endforeach; ?>
        <?php endforeach; ?>
    </aside>
    <article class="card"><h2><?= e($P[$p][0]) ?></h2><?= $P[$p][1] ?></article>
</div>
<?php require __DIR__ . '/../lib/site_footer.php'; ?>
<script>
(function(){
    var f=document.getElementById('waForm');
    if(!f)return;
    f.addEventListener('submit',function(e){
        e.preventDefault();
        var n=document.getElementById('wfName').value.trim(),
            t=document.getElementById('wfTopic').value,
            m=document.getElementById('wfMsg').value.trim();
        if(!n||!m)return;
        var text='Halo Invitia, saya '+n+'.\nTopik: '+t+'\n\n'+m;
        window.open('https://wa.me/<?= $waNum ?>?text='+encodeURIComponent(text),'_blank','noopener');
    });
})();
</script>
</body>
</html>