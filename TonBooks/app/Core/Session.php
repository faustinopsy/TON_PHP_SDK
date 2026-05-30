<?php
declare(strict_types=1);

namespace TonBooks\Core;

/**
 * Wrapper de $_SESSION.
 * Inicia a sessão com parâmetros seguros e provê uma interface consistente.
 */
final class Session
{
    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            $secure   = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
            $lifetime = (int) ($_ENV['SESSION_LIFETIME'] ?? 86400);
            $name     = $_ENV['SESSION_NAME'] ?? 'tonbooks_session';

            session_name($name);
            session_set_cookie_params([
                'lifetime' => $lifetime,
                'path'     => '/',
                'secure'   => $secure,
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
            session_start();
        }
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return $_SESSION[$key] ?? $default;
    }

    public function set(string $key, mixed $value): void
    {
        $_SESSION[$key] = $value;
    }

    public function remove(string $key): void
    {
        unset($_SESSION[$key]);
    }

    public function has(string $key): bool
    {
        return isset($_SESSION[$key]);
    }

    public function destroy(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name() ?: 'PHPSESSID',
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                $params['secure'],
                $params['httponly']
            );
        }
        session_destroy();
    }

    /**
     * Regenera o ID de sessão para prevenir session fixation.
     * Deve ser chamado após login.
     */
    public function regenerate(): void
    {
        session_regenerate_id(true);
    }
}
