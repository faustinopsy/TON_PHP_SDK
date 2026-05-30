<?php
declare(strict_types=1);

namespace Ton\Config;

final readonly class TonConfig
{
    public string $endpoint;

    public function __construct(
        public string  $apiKey,
        public Network $network  = Network::TESTNET,
        public int     $timeout  = 10,
        public int     $retries  = 2,
        public bool    $debug    = false,
        ?string        $endpoint = null,
    ) {
        $this->endpoint = $endpoint ?? $network->rpcEndpoint();
    }

    public static function fromEnv(): self
    {
        $network = Network::from($_ENV['TON_NETWORK'] ?? 'testnet');
        $key     = $network === Network::TESTNET
            ? ($_ENV['TONCENTER_API_KEY_TESTNET'] ?? '')
            : ($_ENV['TONCENTER_API_KEY_MAINNET'] ?? '');

        return new self(
            apiKey:  $key,
            network: $network,
            timeout: (int) ($_ENV['TON_TIMEOUT'] ?? 10),
            debug:   ($_ENV['TON_DEBUG'] ?? 'false') === 'true',
        );
    }
}
