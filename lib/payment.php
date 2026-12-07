 <?php
  require_once '/etc/invitia/config.php';
  require_once __DIR__ . '/../vendor/autoload.php';

  const PRO_PRICE = 18000;
  const PRO_DURATION_DAYS = 30;

  function midtrans_configure(): void {
      if (MIDTRANS_SERVER_KEY === '') {
          throw new RuntimeException('Midtrans Server Key belum dikonfigurasi.');
      }

      \Midtrans\Config::$serverKey = MIDTRANS_SERVER_KEY;
      \Midtrans\Config::$isProduction = MIDTRANS_IS_PRODUCTION;
      \Midtrans\Config::$isSanitized = true;
      \Midtrans\Config::$is3ds = true;
  }

const PREMIUM_PLANS = [
    'premium_7'  => ['name' => 'Paket Premium 7 Hari',  'price' => 38000, 'days' => 7,  'credits' => 3],
    'premium_14' => ['name' => 'Paket Premium 14 Hari', 'price' => 45000, 'days' => 14, 'credits' => 5],
    'premium_30' => ['name' => 'Paket Premium 30 Hari', 'price' => 50000, 'days' => 30, 'credits' => 10],
];

function premium_plan_info(string $plan): ?array {
    return PREMIUM_PLANS[$plan] ?? null;
}
