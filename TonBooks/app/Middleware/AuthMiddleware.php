<?php
declare(strict_types=1);

namespace TonBooks\Middleware;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Slim\Psr7\Response;
use TonBooks\Core\Session;

/**
 * Verifica se o usuário está identificado (tem sessão ativa com user_id).
 * Injeta user_id e wallet_address como atributos da request.
 * Se não autenticado: redireciona para / (GET) ou retorna 401 (API).
 */
final class AuthMiddleware implements MiddlewareInterface
{
    public function __construct(
        private readonly Session $session
    ) {}

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $userId = $this->session->get('user_id');

        if (!$userId) {
            $path = $request->getUri()->getPath();
            $isApi = str_starts_with($path, '/api/');

            if ($isApi) {
                $response = new Response();
                $response->getBody()->write(json_encode(['error' => 'Não identificado. Informe seu endereço TON.']) ?: '');
                return $response
                    ->withStatus(401)
                    ->withHeader('Content-Type', 'application/json');
            }

            $response = new Response();
            return $response
                ->withStatus(302)
                ->withHeader('Location', '/?login=required');
        }

        return $handler->handle(
            $request
                ->withAttribute('user_id', (int) $userId)
                ->withAttribute('wallet_address', $this->session->get('wallet_address', ''))
        );
    }
}
