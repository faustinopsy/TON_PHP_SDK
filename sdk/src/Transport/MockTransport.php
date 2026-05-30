<?php
declare(strict_types=1);

namespace Ton\Transport;

use Ton\Exception\TransportException;

final class MockTransport implements TransportInterface
{
    /** @var array<string, array<string, mixed>> */
    private array $responses = [];

    /** @var array<int, array<string, mixed>> */
    public array $callLog = [];

    /** @param array<string, mixed> $response @return $this */
    public function willReturn(string $method, array $response): self
    {
        $this->responses[$method] = $response;
        return $this;
    }

    public function call(string $method, array $params = []): array
    {
        $this->callLog[] = ['method' => $method, 'params' => $params];

        if (!array_key_exists($method, $this->responses)) {
            throw new TransportException("MockTransport: no response configured for '{$method}'");
        }

        return $this->responses[$method];
    }

    public function sendBoc(string $bocBase64): array
    {
        return $this->call('sendBoc', ['boc' => $bocBase64]);
    }

    public function getBalance(string $address): string
    {
        if (array_key_exists('getBalance', $this->responses)) {
            $resp = $this->responses['getBalance'];
            return (string) ($resp['result'] ?? '1000000000');
        }
        return '1000000000';
    }

    public function getAccountInfo(string $address): array
    {
        return $this->call('getAddressInformation', ['address' => $address]);
    }

    public function getSeqno(string $address): int
    {
        if (array_key_exists('seqno', $this->responses)) {
            return (int) ($this->responses['seqno']['result'] ?? 0);
        }
        return 0;
    }

    public function getMasterchainInfo(): array
    {
        return $this->call('getMasterchainInfo');
    }
}
