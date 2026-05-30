<?php
declare(strict_types=1);

namespace TonBooks\Services;

use PDO;
use TonBooks\Models\DownloadToken;

/**
 * Valida tokens de download e serve o arquivo PDF protegido.
 */
final class DownloadService
{
    public function __construct(
        private readonly PDO    $pdo,
        private readonly string $rootDir,
    ) {}

    /**
     * Valida o token e retorna as informações para servir o arquivo.
     *
     * @return array{token: DownloadToken, filePath: string, fileName: string}
     * @throws \InvalidArgumentException se o token for inválido
     */
    public function validateAndConsume(string $tokenStr, int $userId): array
    {
        $token = DownloadToken::findByToken($this->pdo, $tokenStr)
            ?? throw new \InvalidArgumentException('Token de download não encontrado.');

        if ($token->userId !== $userId) {
            throw new \InvalidArgumentException('Token não pertence a este usuário.');
        }

        if ($token->isExpired()) {
            throw new \InvalidArgumentException('Token de download expirado.');
        }

        if ($token->isExhausted()) {
            throw new \InvalidArgumentException('Limite de downloads atingido para este token.');
        }

        // Encontrar o arquivo
        $filePath = $this->rootDir . '/storage/ebooks/' . basename($token->bookId) . '.pdf';

        // Tentar encontrar pelo catálogo
        $catalogPath = $this->rootDir . '/storage/catalog.json';
        if (file_exists($catalogPath)) {
            $catalog = json_decode((string) file_get_contents($catalogPath), true) ?? [];
            foreach ($catalog as $item) {
                if ($item['id'] === $token->bookId) {
                    $filePath = $this->rootDir . '/storage/ebooks/' . $item['file'];
                    break;
                }
            }
        }

        if (!file_exists($filePath)) {
            throw new \RuntimeException('Arquivo não encontrado no servidor.');
        }

        // Consumir (decrementar contador)
        DownloadToken::consume($this->pdo, $token->id);

        return [
            'token'    => $token,
            'filePath' => $filePath,
            'fileName' => basename($filePath),
        ];
    }
}
