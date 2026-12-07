<?php
define('INVITIA_NO_SESSION', true);
require_once __DIR__ . '/vendor/autoload.php';
require_once '/etc/invitia/config.php';
require_once __DIR__ . '/lib/gemini.php';

use Aws\S3\S3Client;
use Aws\Exception\AwsException;

function inv_404() { http_response_code(404); exit('Undangan tidak ditemukan'); }

function inv_expired() {
    http_response_code(410);
    header('Content-Type: text/html; charset=utf-8');
    header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'");
    header('X-Content-Type-Options: nosniff');
    echo <<<'HTML'
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="robots" content="noindex">
<title>Undangan tidak aktif</title>
<style>
body{font-family:system-ui,-apple-system,"Segoe UI",sans-serif;background:#f5f0e8;color:#2a2018;display:grid;place-items:center;min-height:100vh;margin:0;padding:24px;text-align:center}
h1{font-size:1.35rem;margin:0 0 8px}
p{color:#7a6c5d;margin:0}
</style>
</head>
<body>
<div>
<h1>Masa aktif undangan telah berakhir</h1>
<p>Silakan hubungi pengundang untuk informasi lebih lanjut.</p>
</div>
</body>
</html>
HTML;
    exit;
}

$slug = $_GET['s'] ?? '';
if (!preg_match('/^[a-z0-9-]{6,64}$/', $slug)) { inv_404(); }

$st = getDB()->prepare("SELECT h.s3_key, (u.plan = 'premium' AND u.subscription_expires_at > NOW()) AS aktif FROM hosted_invitations h JOIN users u ON u.id = h.user_id WHERE h.slug = ? AND h.status = 'done'");
$st->execute([$slug]);
$row = $st->fetch();
if (!$row || !$row['s3_key']) { inv_404(); }
if (!(int)$row['aktif']) { inv_expired(); }

try {
    $s3 = new S3Client(['version' => 'latest', 'region' => AWS_REGION]);
    $obj = $s3->getObject(['Bucket' => S3_BUCKET, 'Key' => $row['s3_key']]);

    header('Content-Type: text/html; charset=utf-8');
    // sandbox tanpa allow-same-origin: dokumen tidak bisa menyentuh cookie/sesi INVITIA
    header("Content-Security-Policy: sandbox allow-scripts allow-popups allow-forms; default-src 'none'; "
        . "script-src 'unsafe-inline' https://cdnjs.cloudflare.com https://cdn.jsdelivr.net; "
        . "style-src 'unsafe-inline' https://fonts.googleapis.com https://cdnjs.cloudflare.com; "
        . "font-src https://fonts.gstatic.com data:; img-src 'self' https: data:; media-src 'self' https:; "
        . "connect-src https://invitia.nextbuildapp.my.id; form-action 'none'; base-uri 'none'");
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: no-referrer');
    header('Cache-Control: public, max-age=300');
    echo invitation_fix_urls((string)$obj['Body']);
} catch (AwsException $e) {
    inv_404();
}
