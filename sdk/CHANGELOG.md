# Changelog

Todas as mudanças notáveis neste projeto são documentadas aqui.
Formato baseado em [Keep a Changelog](https://keepachangelog.com/pt-BR/1.0.0/),
versionamento segue [Semantic Versioning](https://semver.org/lang/pt-BR/).

---

## [Unreleased]

### Adicionado
- Fase 7: PHPStan level 8 com zero erros em todo `src/`
- `phpstan.neon` com configuração de análise estática

---

## [0.1.0-alpha] — 2026-05-29

Primeira versão funcional do SDK. Implementa o ciclo completo:
gerar chaves → ler contas → assinar → enviar transação → detectar pagamento.

### Adicionado

#### Configuração (`src/Config/`)
- `Network` — enum `MAINNET | TESTNET` com `rpcEndpoint()` e `explorerUrl()`
- `TonConfig` — readonly class com `apiKey`, `network`, `timeout`, `retries`, `debug`; `fromEnv()`

#### Exceções (`src/Exception/`)
- `TonException` — base de todas as exceções do SDK
- `TransportException`, `CryptoException`, `WalletException`, `ContractException`

#### Transport (`src/Transport/`)
- `TransportInterface` — contrato HTTP: `call`, `sendBoc`, `getBalance`, `getAccountInfo`, `getSeqno`, `getMasterchainInfo`
- `TonCenterTransport` — implementação HTTP via Guzzle para TonCenter API v2 (testnet e mainnet)
- `MockTransport` — implementação fake com `willReturn()` fluente para testes unitários

#### Endereços (`src/Address/`)
- `TonAddress` — parse e formatação de endereços TON em todos os formatos:
  raw (`0:hex64`), bounceable mainnet (`EQ…`), non-bounceable mainnet (`UQ…`),
  bounceable testnet (`kQ…`), non-bounceable testnet (`kA…`)
- Validação CRC-16/CCITT com mensagem de erro descritiva
- `equals()` para comparação normalizada entre formatos

#### Domínio de contas (`src/Domain/Account/`)
- `Account` — VO readonly: `balance` (nanoTON string), `state`, `code`, `data`, `lastTx`; `balanceTon()`, `isActive()`, `fromApiResponse()`
- `AccountReader` — traduz respostas do transport em objetos `Account`

#### Criptografia (`src/Crypto/`)
- `KeyPair` — VO readonly Ed25519: `secretKey` (64B), `publicKey` (32B), `mnemonic?`; `maskedPublicKey()` para logs seguros
- `Ed25519Signer` — `sign`, `verify`, `derivePublicKey`, `generateKeyPair`, `keyPairFromSeed` — 100% via ext-sodium nativo
- `MnemonicValidator` — valida 24 palavras ASCII; check HMAC-SHA512 com key `"TON default seed"`
- `Mnemonic` — `toKeyPair(array)` e `fromString(string)`: PBKDF2-SHA512(pwd=mnemonic, salt='', iter=100\_000) → seed → Ed25519

#### Células e BOC (`src/Cell/`)
- `BitString` — buffer de bits: `writeBit/Uint/Int/Bytes/Address/Coins`, padding TON canônico (`toBytesWithPadding`)
- `Cell` — estrutura imutável com hash SHA-256 canônico (d1+d2+bits\_padding+refs\_hashes)
- `CellBuilder` — builder fluente: `writeUint/Int/Bytes/Address/Coins/Comment`, `addRef`, `build()`
- `CellSlice` — leitor sequencial com cursor de bits e refs
- `BagOfCells` — serialização BOC genérico (magic `0xB5EE9C72`); BFS com deduplicação por hash; `toBase64()` e `serialize()`

#### Transações (`src/Transaction/` e `src/Domain/`)
- `Message` — monta `int_msg_info` cell: bounce, addr_std, Coins, comentário inline
- `TransactionBuilder` — `buildTransfer(to, amount, seqno, comment, bounce, ttl)` → body Cell (sem assinatura)
- `TransactionSigner` — `sign(bodyCell, secretKey)` → Cell com 512 bits de assinatura Ed25519 prependados
- `TransactionBroadcaster` — `send(signedCell)` → BOC base64 → `sendBoc` → `TransactionResult`
- `TransactionResult` — VO: `hash`, `success`, `error`; `fromApiResponse()`, `success()`, `failure()`
- `IncomingTransaction` — VO de transação recebida com `comment`, `amountTon()`, `fromApiResponse()`
- `TransactionReader` — lê `getTransactions` e filtra incoming messages
- `WalletV4` — constante `SUBWALLET_ID=698983191`; `deriveAddress(pubKey)`, `buildDataCell`, `buildStateInitCell`, `buildTransferBody`
- `WalletReader` — lê saldo, seqno, estado de deploy

#### Serviços (`src/Service/`)
- `AccountService` — `getBalance`, `getBalanceTon`, `getAccount`, `isActive`, `explorerUrl`
- `WalletService` — `unlock(mnemonic)`, `unlockWithKeys(priv, pub)`, `transfer(...)`, `getAddress`, `getAddressBounceable`, `isUnlocked`, `lock()` com `sodium_memzero`
- `TransactionService` — `getIncoming`, `findByComment` (detecção de pagamento por memo), `explorerUrl`
- `ChainService` — `getMasterchainInfo`, `getSeqno`, `getLastBlockSeqno`

#### Façade (`src/TonClient.php`)
- `TonClient` — façade principal; aceita `TonConfig` ou string com a API key
- Lazy instantiation de todos os serviços via `??=`
- `accounts()`, `wallet()`, `transactions()`, `chain()`, `getConfig()`

#### Exemplos (`examples/`)
- `01-generate-keypair.php` — gerar KeyPair e derivar endereço WalletV4
- `02-get-account-balance.php` — ler saldo e estado de qualquer conta
- `03-transfer-ton.php` — fluxo completo unlock → transfer → lock
- `04-get-transaction-history.php` — histórico + `findByComment` para gateway de pagamento
- `05-check-wallet-state.php` — estado de deploy, seqno, info da masterchain

#### Testes
- 104 testes unitários, 159 assertions — cobertura de todas as camadas
- 14 testes de integração contra testnet real (skipped sem `TON_TESTNET=true`)
- Fixtures JSON em `tests/Fixtures/`

### Restrições de segurança aplicadas
- Chave privada nunca serializada, logada ou persistida
- `sodium_memzero()` chamado em `WalletService::lock()` antes de nullificar o KeyPair
- `maskedPublicKey()` expõe apenas os primeiros/últimos 4 bytes da **chave pública**
- Proibido: `eval()`, `shell_exec()`, `exec()`, libs de crypto externas
- Somente `ext-sodium` nativo para operações criptográficas

### Dependências
- **Runtime:** `guzzlehttp/guzzle ^7.8` — única dependência externa
- **Dev:** `phpunit/phpunit ^11.0`, `phpstan/phpstan ^1.10`, `vlucas/phpdotenv ^5.6`
- **PHP:** `>=8.2` com `ext-sodium`, `ext-hash`, `ext-json`, `ext-mbstring`

---

[Unreleased]: https://github.com/faustinopsy/ton-php/compare/v0.1.0-alpha...HEAD
[0.1.0-alpha]: https://github.com/faustinopsy/ton-php/releases/tag/v0.1.0-alpha
