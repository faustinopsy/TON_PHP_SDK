<?php
declare(strict_types=1);

namespace TonBooks\Controllers;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use TonBooks\Core\Renderer;
use TonBooks\Core\Session;
use TonBooks\Services\CartService;

/**
 * Gerencia o carrinho de compras.
 */
final class CartController
{
    public function __construct(
        private readonly CartService $cart,
        private readonly Renderer    $renderer,
    ) {}

    /** GET /carrinho */
    public function show(Request $request, Response $response): Response
    {
        /** @var Session $session */
        $session = $request->getAttribute('session')
            ?? new Session(); // fallback: instanciar direto (já foi iniciada no App)

        return $this->renderer->render($response, 'cart/index.php', [
            'title'   => 'Carrinho — TonBooks',
            'page'    => 'cart',
            'items'   => $this->cart->getCart(),
            'total'   => $this->cart->totalUsd(),
            'session' => $session,
        ]);
    }

    /** GET /api/cart */
    public function getJson(Request $request, Response $response): Response
    {
        return $this->json($response, [
            'items' => array_values($this->cart->getCart()),
            'count' => $this->cart->count(),
            'total' => $this->cart->totalUsd(),
        ]);
    }

    /** POST /api/cart/add */
    public function add(Request $request, Response $response): Response
    {
        $body   = (array) $request->getParsedBody();
        $bookId = trim((string) ($body['book_id'] ?? ''));
        $userId = (int) $request->getAttribute('user_id');

        if (empty($bookId)) {
            return $this->json($response, ['error' => 'book_id é obrigatório.'], 400);
        }

        $rootDir = dirname(__DIR__, 2);

        try {
            $this->cart->add($bookId, $userId, $rootDir);
            return $this->json($response, [
                'ok'    => true,
                'count' => $this->cart->count(),
            ]);
        } catch (\InvalidArgumentException $e) {
            return $this->json($response, ['error' => $e->getMessage()], 422);
        }
    }

    /** DELETE /api/cart/{book_id} */
    public function remove(Request $request, Response $response, array $args): Response
    {
        $bookId = $args['book_id'] ?? '';
        $this->cart->remove($bookId);
        return $this->json($response, [
            'ok'    => true,
            'count' => $this->cart->count(),
        ]);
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
