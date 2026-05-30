<?php
declare(strict_types=1);

namespace TonBooks\Controllers;

use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\Writer\PngWriter;
use PDO;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use TonBooks\Core\Renderer;
use TonBooks\Core\Session;
use TonBooks\Models\Order;
use TonBooks\Models\OrderStatus;
use TonBooks\Services\DeliveryService;
use TonBooks\Services\PaymentService;

/**
 * Página de pagamento e endpoint de polling de status.
 */
final class PaymentController
{
    public function __construct(
        private readonly PDO             $pdo,
        private readonly PaymentService  $payment,
        private readonly DeliveryService $delivery,
        private readonly Renderer        $renderer,
        private readonly Session         $session,
    ) {}

    /** GET /pagar/{id} — exibe a página de pagamento */
    public function show(Request $request, Response $response, array $args): Response
    {
        $orderId = (int) ($args['id'] ?? 0);
        $order   = Order::findById($this->pdo, $orderId);

        if (!$order) {
            $response->getBody()->write('<h1>Pedido não encontrado</h1>');
            return $response->withStatus(404);
        }

        // Gerar QR code com deeplink Tonkeeper
        // amount deve ser em nanoTON (inteiro): 1 TON = 1_000_000_000 nanoTON
        $storeAddress = $_ENV['TON_STORE_ADDRESS'] ?? '';
        $nanoAmount   = (string) (int) bcmul((string) $order->totalTon, '1000000000', 0);
        $deeplink     = "ton://transfer/{$storeAddress}?amount={$nanoAmount}&text=" . urlencode($order->commentKey);
        $qrDataUri    = $this->generateQr($deeplink);

        return $this->renderer->render($response, 'payment/index.php', [
            'title'        => "Pagamento {$order->commentKey} — TonBooks",
            'page'         => 'payment',
            'order'        => $order,
            'storeAddress' => $storeAddress,
            'qrDataUri'    => $qrDataUri,
            'session'      => $this->session,
        ]);
    }

    /** GET /api/order/{id}/status — polling endpoint */
    public function status(Request $request, Response $response, array $args): Response
    {
        $orderId = (int) ($args['id'] ?? 0);
        $order   = Order::findById($this->pdo, $orderId);

        if (!$order) {
            return $this->json($response, ['error' => 'Pedido não encontrado.'], 404);
        }

        // Verificar pagamento via SDK
        $isPaid = $this->payment->check($order);

        // Recarregar pedido para pegar status atualizado
        $order = Order::findById($this->pdo, $orderId);

        if ($isPaid && $order && $order->status === OrderStatus::PAID) {
            // Disparar entrega
            $this->delivery->deliver($orderId, (string) $order->txHash);
        }

        return $this->json($response, [
            'status'   => $order?->status->value ?? 'UNKNOWN',
            'is_final' => $order?->status->isFinal() ?? false,
            'tx_hash'  => $order?->txHash,
        ]);
    }

    private function generateQr(string $data): string
    {
        try {
            $result = Builder::create()
                ->writer(new PngWriter())
                ->data($data)
                ->encoding(new Encoding('UTF-8'))
                ->size(200)
                ->margin(10)
                ->build();

            return $result->getDataUri();
        } catch (\Throwable) {
            return '';
        }
    }

    /** @param array<string, mixed> $data */
    private function json(Response $response, array $data, int $status = 200): Response
    {
        $response->getBody()->write((string) json_encode($data));
        return $response
            ->withStatus($status)
            ->withHeader('Content-Type', 'application/json');
    }
}
