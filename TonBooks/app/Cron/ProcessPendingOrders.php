<?php
declare(strict_types=1);

/**
 * TonBooks — Cron job para processar pedidos pendentes.
 * Verifica todos os pedidos PENDING e detecta pagamentos via SDK.
 *
 * Uso manual: php app/Cron/ProcessPendingOrders.php
 * Cron:       * * * * * php /caminho/para/app/Cron/ProcessPendingOrders.php >> /var/log/tonbooks-cron.log 2>&1
 */

$rootDir = dirname(__DIR__, 2);
require $rootDir . '/vendor/autoload.php';

if (file_exists($rootDir . '/.env')) {
    $dotenv = Dotenv\Dotenv::createImmutable($rootDir);
    $dotenv->load();
}

$_ENV['DB_DRIVER'] ??= 'sqlite';
$_ENV['DB_PATH']   ??= 'database/tonbooks.sqlite';

$start = microtime(true);
echo "[" . date('Y-m-d H:i:s') . "] Iniciando verificação de pedidos pendentes..." . PHP_EOL;

try {
    $pdo        = TonBooks\Core\Database::getInstance($rootDir);
    $ton        = new TonBooks\Services\TonService();
    $payment    = new TonBooks\Services\PaymentService($ton, $pdo);
    $mailer     = new TonBooks\Core\Mailer();
    $delivery   = new TonBooks\Services\DeliveryService($pdo, $mailer, $rootDir);

    $orders  = TonBooks\Models\Order::findPending($pdo);
    $checked = 0;
    $paid    = 0;
    $expired = 0;

    foreach ($orders as $order) {
        $checked++;

        if ($order->isExpired()) {
            TonBooks\Models\Order::updateStatus($pdo, $order->id, TonBooks\Models\OrderStatus::EXPIRED);
            $expired++;
            echo "  EXPIRED: {$order->commentKey}" . PHP_EOL;
            continue;
        }

        // Verificar pagamento via SDK (findByComment + amountTon)
        $isPaid = $payment->check($order);

        if ($isPaid) {
            $paid++;
            // Recarregar para pegar tx_hash
            $updated = TonBooks\Models\Order::findById($pdo, $order->id);
            if ($updated) {
                $delivery->deliver($order->id, (string) $updated->txHash);
            }
            echo "  PAID: {$order->commentKey}" . PHP_EOL;
        }
    }

    $elapsed = round(microtime(true) - $start, 2);
    echo "[" . date('Y-m-d H:i:s') . "] Concluído em {$elapsed}s — verificados:{$checked} pagos:{$paid} expirados:{$expired}" . PHP_EOL;

} catch (\Throwable $e) {
    echo "[ERROR] " . $e->getMessage() . PHP_EOL;
    exit(1);
}
