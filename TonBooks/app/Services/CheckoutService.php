<?php
declare(strict_types=1);

namespace TonBooks\Services;

use PDO;
use TonBooks\Models\Book;
use TonBooks\Models\Order;
use TonBooks\Models\OrderStatus;

/**
 * Converte o carrinho em um pedido e calcula o total em TON.
 */
final class CheckoutService
{
    public function __construct(
        private readonly PDO        $pdo,
        private readonly TonService $ton,
    ) {}

    /**
     * Cria um pedido a partir dos itens do carrinho.
     *
     * @param array<string, array{book_id:string,title:string,price_usd:float}> $cart
     */
    public function createOrder(
        int    $userId,
        array  $cart,
        string $buyerEmail,
        string $rootDir,
        string $buyerIp = ''
    ): Order {
        if (empty($cart)) {
            throw new \InvalidArgumentException('Carrinho vazio.');
        }

        // Calcular totais
        $totalUsd = array_sum(array_column($cart, 'price_usd'));
        $tonPrice = $this->ton->getTonPriceUsd();
        $totalTon = $tonPrice > 0 ? round($totalUsd / $tonPrice, 4) : 0.0;

        // Gerar comment_key único (ex: ORD-00042)
        $commentKey = $this->generateCommentKey();

        // Expirar em 15 minutos
        $expiresAt = time() + (15 * 60);

        // Criar pedido
        $order = Order::create(
            pdo:        $this->pdo,
            userId:     $userId,
            totalTon:   $totalTon,
            totalUsd:   $totalUsd,
            commentKey: $commentKey,
            buyerEmail: $buyerEmail,
            buyerIp:    $buyerIp,
            expiresAt:  $expiresAt,
        );

        // Adicionar itens
        foreach ($cart as $item) {
            $book    = Book::findById($rootDir, $item['book_id']);
            $priceUsd = (float) $item['price_usd'];
            $priceTon = $tonPrice > 0 ? round($priceUsd / $tonPrice, 6) : 0.0;

            Order::addItem(
                pdo:      $this->pdo,
                orderId:  $order->id,
                bookId:   $item['book_id'],
                priceTon: $priceTon,
                priceUsd: $priceUsd,
            );
        }

        return Order::findById($this->pdo, $order->id)
            ?? throw new \RuntimeException('Pedido não encontrado após criação.');
    }

    private function generateCommentKey(): string
    {
        // Buscar o maior ID atual para formatar corretamente
        $maxId = (int) $this->pdo->query('SELECT COUNT(*) FROM orders')->fetchColumn();
        $next  = $maxId + 1;
        return sprintf('ORD-%05d', $next);
    }
}
