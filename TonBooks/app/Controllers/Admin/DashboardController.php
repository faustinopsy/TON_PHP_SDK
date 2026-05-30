<?php
declare(strict_types=1);

namespace TonBooks\Controllers\Admin;

use PDO;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use TonBooks\Core\Renderer;
use TonBooks\Models\Order;
use TonBooks\Models\User;
use TonBooks\Services\TonService;

/**
 * Painel principal do admin — stats + saldo via SDK.
 */
final class DashboardController
{
    public function __construct(
        private readonly PDO        $pdo,
        private readonly TonService $ton,
        private readonly Renderer   $renderer,
    ) {}

    /** GET /admin */
    public function index(Request $request, Response $response): Response
    {
        $storeAddress = $_ENV['TON_STORE_ADDRESS'] ?? '';
        $revenue      = Order::sumRevenue($this->pdo);

        $stats = [
            'total_orders'   => Order::countByStatus($this->pdo, 'PAID') + Order::countByStatus($this->pdo, 'DELIVERED'),
            'total_users'    => User::count($this->pdo),
            'revenue_ton'    => $revenue['ton'],
            'revenue_usd'    => $revenue['usd'],
            // Saldo da carteira da loja — chama o SDK (accounts()->getBalanceTon())
            'wallet_balance' => $storeAddress ? $this->ton->getBalance($storeAddress) : 0.0,
            'wallet_address' => $storeAddress,
            'network'        => $this->ton->getNetwork(),
            'recent_orders'  => Order::findRecent($this->pdo, 10),
            'pending_orders' => Order::findPending($this->pdo),
        ];

        return $this->renderer->render($response, 'admin/dashboard.php', [
            'title'  => 'Dashboard — TonBooks Admin',
            'page'   => 'admin',
            'stats'  => $stats,
        ], 'admin/layout.php');
    }
}
