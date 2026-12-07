<?php
require_once __DIR__ . '/../../lib/layout.php';
require_once __DIR__ . '/../../lib/payment.php';

require_user();

$planKey = (string)($_POST['plan'] ?? '');
$plan = premium_plan_info($planKey);

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_check($_POST['csrf'] ?? '') || $plan === null) {
    msg_add('error', 'Permintaan pembayaran tidak valid.');
    redirect('dashboard.php');
}

$db = getDB();
$user = current_user();
$orderId = 'PREMIUM-' . $user['id'] . '-' . bin2hex(random_bytes(12));
$paymentCreated = false;

try {
    $stmt = $db->prepare(
        "INSERT INTO payments (user_id, midtrans_order_id, amount, plan)
        VALUES (?, ?, ?, ?)"
    );
    $stmt->execute([$user['id'], $orderId, $plan['price'], $planKey]);
    $paymentCreated = true;

    midtrans_configure();

    $snapUrl = \Midtrans\Snap::getSnapUrl([
        'transaction_details' => [
            'order_id' => $orderId,
            'gross_amount' => $plan['price'],
        ],
        'item_details' => [[
            'id' => str_replace('_', '-', $planKey),
            'price' => $plan['price'],
            'quantity' => 1,
            'name' => $plan['name'],
        ]],
        'customer_details' => [
            'first_name' => $user['name'],
            'email' => $user['email'],
        ],
        'callbacks' => [
            'finish' => BASE_URL . '/pages/user/payment.php?order_id=' . rawurlencode($orderId),
        ],
    ]);

    redirect($snapUrl);
} catch (Throwable $e) {
    error_log('checkout_premium: ' . $e->getMessage());

    if ($paymentCreated) {
        $db->prepare("UPDATE payments SET status='failure' WHERE midtrans_order_id=?")
            ->execute([$orderId]);
    }

    msg_add('error', 'Pembayaran belum dapat dibuat. Silakan coba lagi.');
    redirect('dashboard.php');
}
