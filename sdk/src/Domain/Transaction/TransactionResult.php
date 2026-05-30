<?php
declare(strict_types=1);

namespace Ton\Domain\Transaction;

/**
 * Value Object imutável que representa o resultado de uma transação enviada.
 */
final readonly class TransactionResult
{
    public function __construct(
        public string  $hash,        // hash da transação (hex 64 chars)
        public bool    $success,     // true = broadcast aceito pela API
        public ?string $error = null,// mensagem de erro se success=false
    ) {}

    public function isSuccess(): bool
    {
        return $this->success;
    }

    /**
     * Constrói a partir da resposta da API sendBoc.
     *
     * @param array<string, mixed> $response
     */
    public static function fromApiResponse(array $response): self
    {
        $ok   = ($response['ok'] ?? false) === true;
        $hash = (string) ($response['result']['hash'] ?? '');

        if (!$ok) {
            $error = (string) ($response['error'] ?? 'Unknown error');
            return new self(hash: '', success: false, error: $error);
        }

        return new self(hash: $hash, success: true);
    }

    /**
     * Constrói um resultado de sucesso com hash conhecido.
     * Usado pelo MockTransport em testes.
     */
    public static function success(string $hash): self
    {
        return new self(hash: $hash, success: true);
    }

    public static function failure(string $error): self
    {
        return new self(hash: '', success: false, error: $error);
    }
}
