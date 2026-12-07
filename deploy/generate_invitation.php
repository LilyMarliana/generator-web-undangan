<?php
/**
 * Worker pembuat undangan Premium. Dijalankan lewat CLI oleh aplikasi, bukan browser.
 * Pemakaian: php generate_invitation.php <id hosted_invitations>
 */
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }

define('INVITIA_NO_SESSION', true);
require_once '/var/www/invitia/vendor/autoload.php';
require_once '/var/www/invitia/lib/gemini.php';
require_once '/var/www/invitia/lib/premium.php';

function job_fail(PDO $db, int $id, string $msg): void {
    $st = $db->prepare("UPDATE hosted_invitations SET status='failed', error=? WHERE id=? AND status IN ('queued','running')");
    $st->execute([mb_substr($msg, 0, 250), $id]);
    if ($st->rowCount() === 1) {
        $db->prepare("UPDATE users u JOIN hosted_invitations h ON h.user_id = u.id SET u.premium_credits = u.premium_credits + 1 WHERE h.id = ?")
           ->execute([$id]);
    }
    error_log("INVITIA worker job $id gagal: $msg");
}

set_time_limit(400);
$id = (int)($argv[1] ?? 0);
$db = getDB();

$st = $db->prepare(
    "SELECT h.id, h.slug, p.prompt
     FROM hosted_invitations h
     JOIN prompts p ON p.id = h.prompt_id AND p.user_id = h.user_id
     WHERE h.id = ? AND h.status = 'queued'"
);
$st->execute([$id]);
$job = $st->fetch(PDO::FETCH_ASSOC);
if (!$job) { exit(1); }

$db->prepare("UPDATE hosted_invitations SET status='running' WHERE id=?")->execute([$id]);

$text = gemini_generate(invitation_html_prompt(invitation_fix_urls((string)$job['prompt'])), $model, $err);
if ($text === null) { job_fail($db, $id, $err ?: 'AI tidak merespons'); exit(1); }

$html = invitation_extract_html($text);
if ($html === null) { job_fail($db, $id, 'Hasil AI bukan HTML yang utuh'); exit(1); }
$html = invitation_fix_urls($html);
if (strlen($html) > 2000000) { job_fail($db, $id, 'Hasil AI terlalu besar'); exit(1); }

try {
    $s3 = new Aws\S3\S3Client(['version' => 'latest', 'region' => AWS_REGION]);
    $key = premium_s3_key($job['slug']);
    $s3->putObject([
        'Bucket'      => S3_BUCKET,
        'Key'         => $key,
        'Body'        => $html,
        'ContentType' => 'text/html; charset=utf-8',
    ]);
} catch (Throwable $e) {
    job_fail($db, $id, 'Gagal menyimpan ke S3');
    error_log('INVITIA worker S3: ' . $e->getMessage());
    exit(1);
}

$db->prepare("UPDATE hosted_invitations SET status='done', s3_key=?, model=?, error=NULL WHERE id=? AND status='running'")
   ->execute([$key, $model, $id]);
