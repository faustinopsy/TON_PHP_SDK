<?php
declare(strict_types=1);

namespace TonBooks\Controllers\Admin;

use PDO;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

/**
 * Autenticação do painel admin.
 */
final class AdminAuthController
{
    public function __construct(
        private readonly PDO $pdo,
    ) {}

    /** GET /admin/login */
    public function loginPage(Request $request, Response $response): Response
    {
        $html = <<<HTML
        <!DOCTYPE html>
        <html lang="pt-BR">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>Admin Login — TonBooks</title>
            <link rel="preconnect" href="https://fonts.googleapis.com">
            <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600&display=swap" rel="stylesheet">
            <style>
                *{box-sizing:border-box;margin:0;padding:0}
                body{font-family:'Inter',sans-serif;background:#060d1f;color:#e2e8f0;min-height:100vh;display:flex;align-items:center;justify-content:center;}
                .card{background:#0d1f3c;border:1px solid rgba(0,136,204,.2);border-radius:16px;padding:40px;width:100%;max-width:380px;}
                h1{font-size:1.5rem;margin-bottom:8px;color:#fff;}
                p{color:#64748b;font-size:.9rem;margin-bottom:32px;}
                label{display:block;font-size:.85rem;color:#94a3b8;margin-bottom:6px;}
                input{width:100%;padding:12px 16px;background:#0a1628;border:1px solid rgba(0,136,204,.2);border-radius:8px;color:#e2e8f0;font-size:.9rem;margin-bottom:24px;font-family:inherit;}
                input:focus{outline:none;border-color:#0088cc;box-shadow:0 0 0 3px rgba(0,136,204,.15);}
                button{width:100%;padding:12px;background:linear-gradient(135deg,#0088cc,#00aaff);color:#fff;border:none;border-radius:8px;font-size:.95rem;font-weight:600;cursor:pointer;}
                button:hover{opacity:.9;}
                .error{background:rgba(239,68,68,.1);border:1px solid #ef4444;border-radius:8px;padding:12px;color:#ef4444;font-size:.85rem;margin-bottom:16px;display:none;}
            </style>
        </head>
        <body>
            <div class="card">
                <h1>📚 TonBooks Admin</h1>
                <p>Painel de controle da loja</p>
                <div class="error" id="error"></div>
                <form id="loginForm">
                    <label for="password">Senha</label>
                    <input type="password" id="password" name="password" placeholder="••••••••" required autofocus>
                    <button type="submit">Entrar</button>
                </form>
            </div>
            <script>
                document.getElementById('loginForm').addEventListener('submit', async (e) => {
                    e.preventDefault();
                    const pwd = document.getElementById('password').value;
                    const err = document.getElementById('error');
                    const res = await fetch('/admin/login', {
                        method: 'POST',
                        headers: {'Content-Type': 'application/json'},
                        body: JSON.stringify({password: pwd})
                    });
                    const data = await res.json();
                    if (data.ok) {
                        window.location.href = '/admin';
                    } else {
                        err.textContent = data.error || 'Senha incorreta';
                        err.style.display = 'block';
                    }
                });
            </script>
        </body>
        </html>
        HTML;

        $response->getBody()->write($html);
        return $response->withHeader('Content-Type', 'text/html; charset=UTF-8');
    }

    /** POST /admin/login */
    public function login(Request $request, Response $response): Response
    {
        $body     = (array) $request->getParsedBody();
        $password = (string) ($body['password'] ?? '');
        $hash     = $_ENV['ADMIN_PASSWORD_HASH'] ?? '';

        if (empty($hash) || !password_verify($password, $hash)) {
            return $this->json($response, ['error' => 'Senha incorreta.'], 401);
        }

        // Gerar token de sessão admin
        $token     = bin2hex(random_bytes(32));
        $expiresAt = time() + (8 * 3600); // 8 horas

        $this->pdo->prepare(
            'INSERT INTO admin_sessions (token, expires_at) VALUES (?,?)'
        )->execute([$token, $expiresAt]);

        // Cookie HttpOnly + SameSite=Strict + Path=/admin
        $cookieStr = "admin_token={$token}; HttpOnly; SameSite=Strict; Path=/; Max-Age=28800";
        if (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
            $cookieStr .= '; Secure';
        }

        return $this->json($response, ['ok' => true])
            ->withHeader('Set-Cookie', $cookieStr);
    }

    /** POST /admin/logout */
    public function logout(Request $request, Response $response): Response
    {
        $cookies = $request->getCookieParams();
        $token   = $cookies['admin_token'] ?? '';

        if ($token) {
            $this->pdo->prepare('DELETE FROM admin_sessions WHERE token = ?')
                ->execute([$token]);
        }

        $response = $this->json($response, ['ok' => true])
            ->withHeader('Set-Cookie', 'admin_token=; HttpOnly; SameSite=Strict; Path=/; Max-Age=0');

        return $response->withStatus(302)->withHeader('Location', '/admin/login');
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
