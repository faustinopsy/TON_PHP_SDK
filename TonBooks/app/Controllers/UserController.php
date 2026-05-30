<?php
declare(strict_types=1);

namespace TonBooks\Controllers;

use PDO;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use TonBooks\Core\Renderer;
use TonBooks\Core\Session;
use TonBooks\Models\User;
use TonBooks\Services\TonService;

/**
 * Identifica o usuário pelo endereço TON.
 * POST /api/identify → cria ou recupera conta, inicia sessão.
 */
final class UserController
{
    public function __construct(
        private readonly PDO        $pdo,
        private readonly Session    $session,
        private readonly TonService $ton,
    ) {}

    public function identify(Request $request, Response $response): Response
    {
        $body    = (array) $request->getParsedBody();
        $address = trim((string) ($body['wallet_address'] ?? ''));

        if (empty($address)) {
            return $this->json($response, ['error' => 'Endereço TON é obrigatório.'], 400);
        }

        if (!$this->ton->validateAddress($address)) {
            return $this->json($response, [
                'error' => 'Endereço TON inválido. Use o formato EQ... (48 caracteres).'
            ], 422);
        }

        // Normalizar para formato canônico
        $normalized = $this->ton->normalizeAddress($address);

        // Criar ou recuperar usuário
        $user = User::findByWallet($this->pdo, $normalized)
            ?? User::create($this->pdo, $normalized);

        // Atualizar last_seen_at
        User::touch($this->pdo, $user->id);

        // Iniciar sessão (regenerar ID para prevenir session fixation)
        $this->session->regenerate();
        $this->session->set('user_id', $user->id);
        $this->session->set('wallet_address', $normalized);

        return $this->json($response, [
            'user_id'        => $user->id,
            'wallet_address' => $normalized,
            'is_new'         => $user->createdAt === $user->lastSeenAt,
        ]);
    }

    public function logout(Request $request, Response $response): Response
    {
        $this->session->remove('user_id');
        $this->session->remove('wallet_address');
        $this->session->remove('cart');

        return $this->json($response, ['ok' => true]);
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
