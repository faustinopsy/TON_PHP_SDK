# Guia de Testes — faustinopsy/ton-php

> **Para quem:** desenvolvedor que quer rodar, entender ou contribuir
> com os testes do SDK.

---

## Índice

1. [Pré-requisitos](#1-pré-requisitos)
2. [Estrutura de testes](#2-estrutura-de-testes)
3. [Testes unitários — rodar sem rede](#3-testes-unitários--rodar-sem-rede)
4. [Testes de integração — rodar contra a testnet](#4-testes-de-integração--rodar-contra-a-testnet)
5. [Análise estática PHPStan](#5-análise-estática-phpstan)
6. [O que cada suite testa](#6-o-que-cada-suite-testa)
7. [Vetores de teste criptográficos](#7-vetores-de-teste-criptográficos)
8. [Diagnóstico de falhas comuns](#8-diagnóstico-de-falhas-comuns)

---

## 1. Pré-requisitos

```bash
# PHP 8.2+
php -v

# Extensão sodium habilitada (obrigatória)
php -m | grep sodium
# Se não aparecer:
#   Linux:   sudo apt install php8.2-sodium
#   Windows: descomentar "extension=sodium" em C:\php\php.ini
#   macOS:   já vem no brew install php

# Instalar dependências (incluindo as de dev)
cd sdk/
composer install
```

Verificar que tudo está ok:

```bash
php -r "echo sodium_crypto_sign_keypair() ? 'sodium OK' : 'falhou';"
# sodium OK

vendor/bin/phpunit --version
# PHPUnit 11.x.x

vendor/bin/phpstan --version
# PHPStan - PHP Static Analysis Tool 1.x.x
```

---

## 2. Estrutura de testes

```
sdk/
├── tests/
│   ├── Unit/                        ← sem rede, sem env, sempre rodam
│   │   ├── Address/
│   │   │   └── TonAddressTest.php   ← parse, CRC, formatos, round-trip
│   │   ├── Cell/
│   │   │   ├── BitStringTest.php    ← escrita de bits, padding TON
│   │   │   └── BagOfCellsTest.php   ← serialização BOC, hashes canônicos
│   │   ├── Crypto/
│   │   │   ├── KeyPairTest.php      ← VO, masking seguro
│   │   │   ├── Ed25519SignerTest.php ← sign/verify com vetores fixos
│   │   │   └── MnemonicTest.php     ← derivação PBKDF2 determinística
│   │   └── Transaction/
│   │       └── TransactionBuilderTest.php ← pipeline completo com MockTransport
│   ├── Integration/
│   │   └── TestnetIntegrationTest.php     ← requer TON_TESTNET=true + API key
│   └── Fixtures/
│       ├── account_response.json    ← resposta simulada de getAddressInformation
│       ├── seqno_response.json      ← resposta simulada de runGetMethod seqno
│       └── broadcast_response.json  ← resposta simulada de sendBoc
└── phpunit.xml                      ← configura as suites Unit e Integration
```

---

## 3. Testes unitários — rodar sem rede

Os testes unitários **não precisam de API key, internet ou carteira TON**.
Tudo roda localmente com o `MockTransport`.

### Rodar todos os unitários

```bash
cd sdk/
vendor/bin/phpunit tests/Unit
```

Saída esperada:

```
PHPUnit 11.x.x by Sebastian Bergmann and contributors.

Runtime: PHP 8.4.x
Configuration: phpunit.xml

...............................................................  63 / 104 ( 60%)
.........................................                       104 / 104 (100%)

Time: 00:01.2, Memory: 10.00 MB

OK (104 tests, 159 assertions)
```

### Rodar apenas uma suite específica

```bash
# Apenas criptografia
vendor/bin/phpunit tests/Unit/Crypto

# Apenas endereços
vendor/bin/phpunit tests/Unit/Address

# Apenas células e BOC
vendor/bin/phpunit tests/Unit/Cell

# Apenas transações
vendor/bin/phpunit tests/Unit/Transaction
```

### Rodar um teste específico

```bash
# Um arquivo
vendor/bin/phpunit tests/Unit/Crypto/Ed25519SignerTest.php

# Um método específico
vendor/bin/phpunit --filter test_sign_with_raw_bytes_produces_known_signature
```

---

## 4. Testes de integração — rodar contra a testnet

Os testes de integração fazem chamadas **reais** para a testnet TON.
Requerem uma API key do TonCenter e um endereço com saldo.

### 4.1 Obter as credenciais

**API key testnet:**
```
1. Abrir o Telegram
2. Buscar: @tontestnetapibot
3. Enviar: /start
4. Enviar: /getcredentials
5. Copiar a chave retornada
```

**Endereço testnet com saldo:**
```
1. Abrir o Telegram
2. Buscar: @testgiver_ton_bot
3. Enviar: /start
4. Enviar seu endereço TON testnet
5. Receber 2 TON de teste
```

> Se não tiver um endereço testnet, use qualquer endereço público ativo.
> Para consultas de saldo e transações, qualquer endereço serve.
> Para testar `transfer`, você precisa da carteira e do mnemônico.

### 4.2 Definir variáveis de ambiente

**Linux / macOS:**

```bash
export TON_TESTNET=true
export TONCENTER_API_KEY_TESTNET="sua_chave_aqui"
export TON_ADDRESS_TESTNET="EQseu_endereco_testnet_aqui"

vendor/bin/phpunit tests/Integration
```

**Windows PowerShell:**

```powershell
$env:TON_TESTNET = "true"
$env:TONCENTER_API_KEY_TESTNET = "sua_chave_aqui"
$env:TON_ADDRESS_TESTNET = "EQseu_endereco_testnet_aqui"

vendor/bin/phpunit tests/Integration
```

**Ou em uma linha (Linux/macOS):**

```bash
TON_TESTNET=true \
TONCENTER_API_KEY_TESTNET="sua_chave" \
TON_ADDRESS_TESTNET="EQ..." \
vendor/bin/phpunit tests/Integration
```

### 4.3 Saída esperada com credenciais válidas

```
PHPUnit 11.x.x by Sebastian Bergmann and contributors.

Runtime: PHP 8.4.x

..............                                                    14 / 14 (100%)

Time: 00:03.8, Memory: 10.00 MB

OK (14 tests, 28 assertions)
```

### 4.4 Saída sem credenciais (comportamento correto)

Sem as variáveis definidas, os testes são pulados automaticamente — nunca falham:

```bash
vendor/bin/phpunit tests/Integration
```

```
SSSSSSSSSSSSSS                                                    14 / 14 (100%)

OK, but some tests were skipped!
Tests: 14, Assertions: 0, Skipped: 14.
```

### 4.5 Rodar tudo junto (unitários + integração)

```bash
TON_TESTNET=true \
TONCENTER_API_KEY_TESTNET="sua_chave" \
TON_ADDRESS_TESTNET="EQ..." \
vendor/bin/phpunit
```

---

## 5. Análise estática PHPStan

O SDK é verificado com **PHPStan level 8** — o mais rigoroso antes do level 9/10.

```bash
cd sdk/

# Rodar com a configuração do projeto (level 8 automático)
vendor/bin/phpstan analyse

# Rodar explicitando o level
vendor/bin/phpstan analyse src --level=8

# Saída esperada
# [OK] No errors
```

PHPStan verifica:
- Tipos de retorno e parâmetros
- Acessos a propriedades potencialmente null
- `hex2bin()` retornando `false`
- Arrays sem tipo especificado
- Constantes não usadas

---

## 6. O que cada suite testa

### `TonAddressTest` (18 testes)

| Teste | O que verifica |
|-------|----------------|
| `test_parse_raw_address` | Parse do formato `0:hex64` |
| `test_parse_bounceable_mainnet` | Round-trip `EQ...` → parse → encode |
| `test_parse_non_bounceable_mainnet` | Round-trip `UQ...` |
| `test_parse_bounceable_testnet` | Round-trip `kQ...` |
| `test_parse_non_bounceable_testnet` | Round-trip `kA...` (tag 0x90, não `0Q`) |
| `test_crc_mismatch_throws` | CRC corrompido lança `TonException` |
| `test_to_raw_round_trip` | Raw → parse → toRaw idempotente |
| `test_equals_*` | Comparação entre formatos diferentes |

### `BitStringTest` (24 testes)

| Teste | O que verifica |
|-------|----------------|
| `test_write_uint_32_bits` | `pack('N', 698983191)` === output |
| `test_write_addr_std_uses_267_bits` | addr_std ocupa exatamente 267 bits |
| `test_to_bytes_with_padding_adds_terminator` | `101` → `10110000` = 0xB0 |
| `test_to_bytes_with_padding_aligned_adds_extra_byte` | Byte alinhado gera byte extra 0x80 |
| `test_overflow_throws` | Escrever além da capacidade lança exceção |

### `BagOfCellsTest` (11 testes)

| Teste | O que verifica |
|-------|----------------|
| `test_serialized_boc_starts_with_magic` | BOC começa com `\xB5\xEE\x9C\x72` |
| `test_to_base64_is_valid_base64` | Output é base64 válido |
| `test_empty_cell_hash_is_known` | Hash da cell vazia = SHA256(`\x00\x00\x80`) |
| `test_single_byte_cell_hash` | Hash da cell 0xFF determinístico |
| `test_builder_slice_roundtrip_*` | CellBuilder → build → CellSlice → leitura idêntica |

### `Ed25519SignerTest` (13 testes)

| Teste | O que verifica |
|-------|----------------|
| `test_sign_with_raw_bytes_produces_known_signature` | Assinatura determinística contra vetor fixo |
| `test_sign_accepts_hex_secret_key` | Aceita hex de 128 chars além de bytes raw |
| `test_verify_valid_signature_returns_true` | Verificação de assinatura conhecida |
| `test_verify_tampered_signature_returns_false` | Assinatura corrompida é detectada |
| `test_keypair_from_seed_is_deterministic` | Mesma seed → mesmo par de chaves |

### `MnemonicTest` (16 testes)

| Teste | O que verifica |
|-------|----------------|
| `test_to_key_pair_produces_known_public_key` | `abandon × 24` → chave pública fixa |
| `test_to_key_pair_is_deterministic` | Mesma entrada → mesma saída sempre |
| `test_to_key_pair_secret_key_ends_with_public_key` | Convenção libsodium: `sk[32..63] == pk` |
| `test_from_string_trims_extra_whitespace` | Espaços extras não quebram derivação |
| `test_throws_on_non_alpha_word` | Palavra com número lança exceção |

### `TransactionBuilderTest` (17 testes)

| Teste | O que verifica |
|-------|----------------|
| `test_build_transfer_encodes_subwallet_id` | Primeiro uint32 = 698983191 |
| `test_build_transfer_encodes_seqno` | seqno correto na posição certa |
| `test_signed_cell_has_512_extra_bits` | Cell assinada = 512 + bits originais |
| `test_signed_cell_signature_verifies` | Ed25519 verifica a assinatura extraída |
| `test_broadcaster_sends_boc_and_returns_result` | MockTransport recebe BOC e retorna hash |
| `test_broadcaster_boc_starts_with_magic_prefix` | BOC enviado começa com `te6ccgE` |
| `test_walletv4_derives_address_deterministically` | Mesma chave → mesmo endereço sempre |

### `TestnetIntegrationTest` (14 testes)

| Teste | O que verifica (contra testnet real) |
|-------|--------------------------------------|
| `test_get_balance_returns_string` | API retorna nanoTON como string numérica |
| `test_get_account_returns_valid_state` | State é `active`, `uninitialized` ou `frozen` |
| `test_get_masterchain_info_returns_array` | `ok: true` na resposta |
| `test_get_last_block_seqno_is_positive` | Número de bloco > 0 |
| `test_get_incoming_returns_array` | `getTransactions` retorna array |
| `test_find_by_comment_returns_null_for_unknown` | Comentário inventado retorna null |
| `test_explorer_url_contains_address` | URL contém `testnet.tonscan.org` |
| `test_tonclient_accepts_string_api_key` | `new TonClient("key")` funciona |

---

## 7. Vetores de teste criptográficos

Estes valores são fixos e usados nos testes. Se os testes falharem,
verifique primeiro se a extensão sodium está correta.

### Ed25519 — vetor de referência

```
seed (32 bytes):  4242424242424242424242424242424242424242424242424242424242424242
public key (32B): 2152f8d19b791d24453242e15f2eab6cb7cffa7b6a5ed30097960e069881db12
secret key (64B): <seed> || <public key>   (convenção libsodium)
message:          "hello ton"
signature (64B):  0c83007e0896a2c5b5471d8182a1e714c6554b759a631e9c50df67c3ca330469
                  0a2f7ea87494946fa8cfc185ca90a7eb4a92d24e91cc1a1f1639c10ac406680a
```

### Mnemonic — vetor de referência

```
mnemônico: "abandon" repetido 24 vezes
algoritmo: PBKDF2-SHA512(password=mnemônico, salt="", iterations=100000, keylen=64)
seed:      17ad4489425c20a374bc46a2a65f9b697fd1c09c0b9e2c31d2a960c63ef35aab
pubkey:    78413cb9ddf1e00c8e2bc47c9afefa98e1f1015f4a1a033ff8632b5886405ab3
```

> Atenção: o algoritmo TON usa `salt=""` (vazio). BIP39 usa `salt="mnemonic"`.
> São incompatíveis — não misturar.

### Cell hash — vetor de referência

```
Cell vazia (0 bits, 0 refs):
  repr = chr(d1=0) + chr(d2=0) + toBytesWithPadding = \x00\x00\x80
  hash = SHA256("\x00\x00\x80") = aba8db92774ccde0...

Cell com 0xFF (8 bits alinhados):
  repr = chr(0) + chr(2) + \xFF + \x80
  hash = SHA256("\x00\x02\xFF\x80")
```

---

## 8. Diagnóstico de falhas comuns

### "sodium extension not found"

```bash
# Verificar se está carregada
php -m | grep sodium

# Linux — instalar
sudo apt install php8.2-sodium

# Windows — habilitar no php.ini
# Localizar o php.ini:
php --ini
# Editar e descomentar:
#   ;extension=sodium   →   extension=sodium
```

### "composer install" falha com ext-sodium

O `composer.json` exige `ext-sodium`. Habilitar a extensão primeiro (ver acima)
e depois rodar o composer novamente.

### Testes de integração falham com "SSL certificate"

```bash
# Pode ser proxy corporativo ou antivírus interceptando HTTPS
# Testar conexão direta:
curl -v "https://testnet.toncenter.com/api/v2/getMasterchainInfo"
```

### "TransportException: HTTP 401"

A API key está inválida ou expirada. Obter uma nova em `@tontestnetapibot`.

### "TransportException: HTTP 429 Too Many Requests"

O plano gratuito do TonCenter permite 1 req/s. Se rodar todos os testes
de integração de uma vez, pode atingir o limite. Aguardar alguns segundos
e tentar novamente.

### Assinatura diferente do esperado

Verificar se a chave está no formato correto:
- `secretKey` deve ter **64 bytes** (não 32)
- Os primeiros 32 bytes são a chave privada
- Os últimos 32 bytes são a chave pública
- É a convenção libsodium — diferente do formato "apenas 32 bytes privados"

```php
// Verificar tamanho
$kp = Mnemonic::fromString('suas 24 palavras...');
echo strlen($kp->secretKey); // deve ser 64
echo strlen($kp->publicKey); // deve ser 32
```
