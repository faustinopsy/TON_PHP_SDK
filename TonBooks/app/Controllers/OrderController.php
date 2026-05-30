<?php
declare(strict_types=1);

namespace TonBooks\Controllers;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use TonBooks\Core\Session;
use TonBooks\Services\CartService;
use TonBooks\Services\CheckoutService;

/**
 * Cria um pedido a partir do carrinho.
 * POST /api/checkout
 */
final class OrderController
{
    public function __construct(
        private readonly CheckoutService $checkout,
        private readonly Session         $session,
    ) {}

    public function checkout(Request $request, Response $response): Response
    {
        $body       = (array) $request->getParsedBody();
        $email      = trim((string) ($body['email'] ?? ''));
        $userId     = (int) $request->getAttribute('user_id');

        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return $this->json($response, ['error' => 'E-mail inválido.'], 422);
        }

        $cart = $this->session->get('cart', []);

        if (empty($cart)) {
            return $this->json($response, ['error' => 'Carrinho vazio.'], 422);
        }

        $rootDir = dirname(__DIR__, 2);
        $ip      = $_SERVER['REMOTE_ADDR'] ?? '';

        try {
            // Salvar e-mail na sessão para uso posterior
            $this->session->set('buyer_email', $email);

            // Criar o pedido
            $order = $this->checkout->createOrder(
                userId:     $userId,
                cart:       $cart,
                buyerEmail: $email,
                rootDir:    $rootDir,
                buyerIp:    $ip,
            );

            // Limpar carrinho após criar o pedido
            $this->session->set('cart', []);

            $storeAddress = $_ENV['TON_STORE_ADDRESS'] ?? '';

            return $this->json($response, [
                'ok'            => true,
                'order_id'      => $order->id,
                'total_ton'     => $order->totalTon,
                'total_usd'     => $order->totalUsd,
                'comment_key'   => $order->commentKey,
                'store_address' => $storeAddress,
                'expires_at'    => $order->expiresAt,
            ]);
        } catch (\InvalidArgumentException $e) {
            return $this->json($response, ['error' => $e->getMessage()], 422);
        } catch (\Throwable $e) {
            return $this->json($response, ['error' => 'Erro interno ao criar pedido.'], 500);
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
