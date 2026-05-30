<?php
declare(strict_types=1);

namespace TonBooks\Services;

use PDO;
use TonBooks\Core\Mailer;
use TonBooks\Models\Book;
use TonBooks\Models\DownloadToken;
use TonBooks\Models\Order;
use TonBooks\Models\OrderStatus;
use TonBooks\Models\UserLibrary;

/**
 * Entrega os ebooks após confirmação de pagamento.
 * Gera tokens de download, atualiza a biblioteca e envia e-mail.
 */
final class DeliveryService
{
    public function __construct(
        private readonly PDO    $pdo,
        private readonly Mailer $mailer,
        private readonly string $rootDir,
    ) {}

    /**
     * Processa a entrega de um pedido pago.
     * Idempotente: se o pedido já foi entregue, não processa novamente.
     */
    public function deliver(int $orderId, string $txHash): void
    {
        $order = Order::findById($this->pdo, $orderId);

        if (!$order || $order->status === OrderStatus::DELIVERED) {
            return;
        }

        $downloadLinks = [];
        $appUrl = rtrim($_ENV['APP_URL'] ?? 'http://localhost:8080', '/');

        foreach ($order->items as $item) {
            $book = Book::findById($this->rootDir, $item->bookId);

            // Adicionar à biblioteca do usuário
            UserLibrary::add($this->pdo, $order->userId, $item->bookId, $orderId);

            // Gerar token de download (48h, 3 usos)
            $token = DownloadToken::create(
                pdo:       $this->pdo,
                userId:    $order->userId,
                orderId:   $orderId,
                bookId:    $item->bookId,
                expiresAt: time() + (48 * 3600),
            );

            $downloadLinks[] = [
                'title' => $book?->title ?? $item->bookId,
                'url'   => $appUrl . '/download/' . $token->token,
            ];
        }

        // Marcar como entregue
        Order::updateStatus($this->pdo, $orderId, OrderStatus::DELIVERED);

        // Enviar e-mail (apenas se tiver e-mail)
        if (!empty($order->buyerEmail)) {
            try {
                $explorerUrl = rtrim(
                    ($_ENV['TON_NETWORK'] ?? 'testnet') === 'testnet'
                        ? 'https://testnet.tonscan.org/tx/'
                        : 'https://tonscan.org/tx/',
                    '/'
                ) . '/' . $txHash;

                $this->mailer->sendOrderDelivery(
                    to:          $order->buyerEmail,
                    links:       $downloadLinks,
                    txHash:      $txHash,
                    explorerUrl: $explorerUrl,
                    orderRef:    $order->commentKey,
                );
            } catch (\Throwable) {
                // Não falhar a entrega por causa do e-mail
                // Em produção, logar este erro
            }
        }
    }
}
