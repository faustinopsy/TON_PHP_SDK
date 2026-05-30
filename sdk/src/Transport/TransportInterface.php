<?php
declare(strict_types=1);

namespace Ton\Transport;

use Ton\Exception\TransportException;

interface TransportInterface
{
    /**
     * Chama um método da TonCenter API v2 via JSON-RPC.
     *
     * @param  string  $method  Nome do método (ex: "getAddressBalance")
     * @param  array<string, mixed>  $params  Parâmetros do método
     * @return array<string, mixed>
     * @throws TransportException
     */
    public function call(string $method, array $params = []): array;

    /**
     * Envia uma transação como BOC serializado em base64.
     *
     * @return array<string, mixed>
     * @throws TransportException
     */
    public function sendBoc(string $bocBase64): array;

    /**
     * Consulta o saldo de uma conta em nanoTON.
     *
     * @throws TransportException
     */
    public function getBalance(string $address): string;

    /**
     * Consulta informações completas de uma conta.
     *
     * @return array<string, mixed>
     * @throws TransportException
     */
    public function getAccountInfo(string $address): array;

    /**
     * Consulta o número de sequência (seqno) de uma wallet.
     *
     * @throws TransportException
     */
    public function getSeqno(string $address): int;

    /**
     * Consulta o bloco mais recente da masterchain.
     *
     * @return array<string, mixed>
     * @throws TransportException
     */
    public function getMasterchainInfo(): array;
}
