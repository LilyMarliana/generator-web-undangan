<?php
require_once __DIR__ . '/../../lib/layout.php';
require_once __DIR__ . '/../../lib/premium.php';

require_user();

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$id = (int)($_GET['id'] ?? 0);
if (!owned_prompt($id)) {
    http_response_code(404);
    echo json_encode(['status' => 'not_found']);
    exit;
}

$userId = (int)current_user()['id'];
premium_expire_stale($userId);

$st = getDB()->prepare(
    "SELECT slug, status, error FROM hosted_invitations
     WHERE prompt_id = ? AND user_id = ? ORDER BY id DESC LIMIT 1"
);
$st->execute([$id, $userId]);
$row = $st->fetch(PDO::FETCH_ASSOC);

if (!$row) {
    echo json_encode(['status' => 'none']);
    exit;
}

echo json_encode([
    'status' => $row['status'],
    'url'    => $row['status'] === 'done' ? rtrim(BASE_URL, '/') . '/i/' . $row['slug'] : null,
    'error'  => $row['status'] === 'failed' ? (string)$row['error'] : null,
]);
