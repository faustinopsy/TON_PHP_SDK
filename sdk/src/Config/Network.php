<?php
declare(strict_types=1);

namespace Ton\Config;

enum Network: string
{
    case MAINNET = 'mainnet';
    case TESTNET = 'testnet';

    public function rpcEndpoint(): string
    {
        return match($this) {
            self::MAINNET => 'https://toncenter.com/api/v2/jsonRPC',
            self::TESTNET => 'https://testnet.toncenter.com/api/v2/jsonRPC',
        };
    }

    public function explorerUrl(string $address): string
    {
        $base = match($this) {
            self::MAINNET => 'https://tonscan.org/address/',
            self::TESTNET => 'https://testnet.tonscan.org/address/',
        };
        return $base . $address;
    }

    public function isTestnet(): bool
    {
        return $this === self::TESTNET;
    }
}
