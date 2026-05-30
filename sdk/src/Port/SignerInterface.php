<?php
declare(strict_types=1);

namespace Ton\Port;

use Ton\Exception\CryptoException;

interface SignerInterface
{
    /**
     * Assina bytes raw e retorna a assinatura de 64 bytes.
     *
     * @throws CryptoException
     */
    public function sign(string $message, string $secretKey): string;
}
