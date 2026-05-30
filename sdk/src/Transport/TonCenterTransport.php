<?php
declare(strict_types=1);

namespace Ton\Transport;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;
use Psr\Http\Message\ResponseInterface;
use Ton\Config\TonConfig;
use Ton\Exception\TransportException;

/**
 * Transporte HTTP via TonCenter API v2.
 *
 * Documentação da API: https://toncenter.com/api/v2/
 * Testnet:  https://testnet.toncenter.com/api/v2/
 *
 * Todos os métodos usam JSON-RPC (POST /jsonRPC).
 */
final class TonCenterTransport implements TransportInterface
{
    private readonly Client $http;
    private readonly string $endpoint;
    private readonly string $apiKey;

    public function __construct(TonConfig $config)
    {
        $this->endpoint = $config->endpoint;
        $this->apiKey   = $config->apiKey;
        $this->http     = new Client([
            'timeout'     => $config->timeout,
            'http_errors' => false,
            'headers'     => [
                'Content-Type' => 'application/json',
                'Accept'       => 'application/json',
            ],
        ]);
    }

    public function call(string $method, array $params = []): array
    {
        $lastException = null;

        // Retry até 3 vezes para erros 500 temporários do TonCenter (LITE_SERVER_NOTREADY)
        for ($attempt = 0; $attempt < 3; $attempt++) {
            if ($attempt > 0) {
                sleep(2); // backoff entre tentativas
            }

            try {
                $response = $this->http->post($this->endpoint, [
                    'json'    => [
                        'id'      => 1,
                        'jsonrpc' => '2.0',
                        'method'  => $method,
                        'params'  => $params,
                    ],
                    'headers' => ['X-API-Key' => $this->apiKey],
                ]);

                // Se for 500, tentar novamente (erros temporários do liteserver)
                if ($response->getStatusCode() === 500) {
                    $lastException = new TransportException(
                        "HTTP 500 from {$method} (attempt " . ($attempt + 1) . ")"
                    );
                    continue;
                }

                return $this->parse($response, $method);

            } catch (GuzzleException $e) {
                $lastException = new TransportException(
                    "HTTP error calling {$method}: " . $e->getMessage(),
                    previous: $e,
                );
            }
        }

        throw $lastException ?? new TransportException("Failed to call {$method} after 3 attempts");
    }

    public function sendBoc(string $bocBase64): array
    {
        return $this->call('sendBoc', ['boc' => $bocBase64]);
    }

    public function getBalance(string $address): string
    {
        $result = $this->call('getAddressBalance', ['address' => $address]);
        return (string) ($result['result'] ?? '0');
    }

    public function getAccountInfo(string $address): array
    {
        return $this->call('getAddressInformation', ['address' => $address]);
    }

    public function getSeqno(string $address): int
    {
        try {
            $result = $this->call('runGetMethod', [
                'address' => $address,
                'method'  => 'seqno',
                'stack'   => [],
            ]);

            $stack = $result['result']['stack'] ?? [];
            if (isset($stack[0][1])) {
                return (int) hexdec(ltrim((string) $stack[0][1], '0x'));
            }
            return 0;
        } catch (TransportException) {
            // Wallet não inicializada ainda — seqno = 0
            return 0;
        }
    }

    public function getMasterchainInfo(): array
    {
        return $this->call('getMasterchainInfo');
    }

    /** @return array<string, mixed> */
    private function parse(ResponseInterface $response, string $method): array
    {
        $body = (string) $response->getBody();
        $data = json_decode($body, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new TransportException(
                "Invalid JSON from {$method}: " . substr($body, 0, 200)
            );
        }

        if ($response->getStatusCode() >= 400) {
            $error = $data['error']['message'] ?? $body;
            throw new TransportException(
                "HTTP {$response->getStatusCode()} from {$method}: {$error}"
            );
        }

        if (isset($data['error'])) {
            $msg = is_array($data['error'])
                ? ($data['error']['message'] ?? json_encode($data['error']))
                : (string) $data['error'];
            throw new TransportException("API error from {$method}: {$msg}");
        }

        return $data;
    }
}
