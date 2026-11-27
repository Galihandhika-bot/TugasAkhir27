<?php
require __DIR__.'/vendor/autoload.php';
$app = require __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
\Midtrans\Config::$serverKey = (string) config('services.midtrans.server_key');
\Midtrans\Config::$isProduction = (bool) config('services.midtrans.is_production', false);
\Midtrans\Config::$isSanitized = true;
\Midtrans\Config::$is3ds = true;
try {
    $r = \Midtrans\Snap::createTransaction([
        'transaction_details' => ['order_id' => 'CHAN-'.uniqid(), 'gross_amount' => 1000],
    ]);
    echo $r->redirect_url, "\n";
} catch (\Throwable $e) {
    echo 'FAIL: ', $e->getMessage(), "\n";
}
