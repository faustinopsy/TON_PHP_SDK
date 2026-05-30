<?php
declare(strict_types=1);

namespace TonBooks\Core;

/**
 * Helper para resolver caminhos de assets do Vite (JS/CSS).
 *
 * Dev  → aponta para o Vite HMR em http://localhost:5173
 * Prod → lê public/assets/.vite/manifest.json e resolve o hash correto
 */
final class AssetHelper
{
    private static string $env = '';

    /** @var array<string, array<string, string>>|null */
    private static ?array $manifest = null;

    public static function url(string $file): string
    {
        self::$env = self::$env ?: ($_ENV['APP_ENV'] ?? 'production');

        if (self::$env === 'development') {
            return 'http://localhost:5173/src/' . $file;
        }

        // O outDir é public/assets/ → URL pública é /assets/<file-com-hash>
        return '/assets/' . self::resolveHash($file);
    }

    /**
     * Resolve o caminho com hash do manifest do Vite.
     * Fallback: caminho direto (sem hash) se manifest não existir.
     */
    private static function resolveHash(string $file): string
    {
        if (self::$manifest === null) {
            $manifestPath = dirname(__DIR__, 2) . '/public/assets/.vite/manifest.json';
            if (file_exists($manifestPath)) {
                $decoded = json_decode((string) file_get_contents($manifestPath), true);
                self::$manifest = is_array($decoded) ? $decoded : [];
            } else {
                self::$manifest = [];
            }
        }

        // Chave no manifest: "src/pages/store.js" ou "src/styles/app.css"
        $key = 'src/' . $file;
        if (isset(self::$manifest[$key]['file'])) {
            return self::$manifest[$key]['file'];
        }

        // Fallback compatível com build sem manifest
        return 'assets/' . $file;
    }
}
