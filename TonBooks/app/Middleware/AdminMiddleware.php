<?php
declare(strict_types=1);

namespace TonBooks\Middleware;

use PDO;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Slim\Psr7\Response;

/**
 * Verifica o cookie de sessão do admin.
 * Redireciona para /admin/login se não autenticado.
 */
final class AdminMiddleware implements MiddlewareInterface
{
    public function __construct(
        private readonly PDO $pdo
    ) {}

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $cookies = $request->getCookieParams();
        $token   = $cookies['admin_token'] ?? '';

        if (empty($token) || !$this->isValidToken($token)) {
            $response = new Response();
            return $response
                ->withStatus(302)
                ->withHeader('Location', '/admin/login');
        }

        return $handler->handle($request->withAttribute('admin_token', $token));
    }

    private function isValidToken(string $token): bool
    {
        $now  = time();
        $stmt = $this->pdo->prepare(
            'SELECT COUNT(*) FROM admin_sessions WHERE token = ? AND expires_at > ?'
        );
        $stmt->execute([$token, $now]);
        return ((int) $stmt->fetchColumn()) > 0;
    }
}
