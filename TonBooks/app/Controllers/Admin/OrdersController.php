<?php
declare(strict_types=1);

namespace TonBooks\Controllers\Admin;

use PDO;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use TonBooks\Core\Renderer;
use TonBooks\Models\Order;
use TonBooks\Models\OrderStatus;
use TonBooks\Services\DeliveryService;

final class OrdersController
{
    public function __construct(
        private readonly PDO             $pdo,
        private readonly DeliveryService $delivery,
        private readonly Renderer        $renderer,
    ) {}

    /** GET /admin/orders */
    public function list(Request $request, Response $response): Response
    {
        $params = $request->getQueryParams();
        $status = $params['status'] ?? null;
        $page   = max(1, (int) ($params['page'] ?? 1));

        $orders = Order::findByStatus($this->pdo, $status, $page, 20);
        $total  = Order::countByStatus($this->pdo, $status);

        return $this->renderer->render($response, 'admin/orders.php', [
            'title'        => 'Pedidos — TonBooks Admin',
            'page'         => 'admin',
            'orders'       => $orders,
            'total'        => $total,
            'currentPage'  => $page,
            'currentStatus'=> $status,
        ], 'admin/layout.php');
    }

    /** POST /admin/orders/{id}/resend */
    public function resend(Request $request, Response $response, array $args): Response
    {
        $orderId = (int) ($args['id'] ?? 0);
        $order   = Order::findById($this->pdo, $orderId);

        if (!$order || $order->status !== OrderStatus::DELIVERED) {
            return $this->json($response, ['error' => 'Pedido inválido para reenvio.'], 400);
        }

        $this->delivery->deliver($orderId, (string) $order->txHash);

        return $this->json($response, ['ok' => true, 'message' => 'E-mail reenviado.']);
    }

    /** @param array<string, mixed> $data */
    private function json(Response $response, array $data, int $status = 200): Response
    {
        $response->getBody()->write((string) json_encode($data));
        return $response->withStatus($status)->withHeader('Content-Type', 'application/json');
    }
}
