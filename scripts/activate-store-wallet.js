/**
 * activate-store-wallet.js
 *
 * Faz o deploy (ativação) da carteira da loja na testnet TON.
 * Executa UMA VEZ — após isso a carteira fica "active" e pode enviar TON.
 *
 * Uso:
 *   node activate-store-wallet.js
 *
 * Pré-requisitos:
 *   npm install @ton/ton @ton/crypto
 *   Ter o mnemônico da carteira da loja em TON_STORE_MNEMONIC (ou editar abaixo)
 */

const { mnemonicToPrivateKey } = require('@ton/crypto');
const { WalletContractV4, TonClient, internal } = require('@ton/ton');

// ── Configuração ──────────────────────────────────────────────────────────────
// Cole as 24 palavras do mnemônico da sua carteira da loja:
const MNEMONIC = (process.env.TON_STORE_MNEMONIC || '').split(' ').filter(Boolean);

const API_KEY  = process.env.TONCENTER_API_KEY_TESTNET || '';
const ENDPOINT = 'https://testnet.toncenter.com/api/v2/jsonRPC';

// ─────────────────────────────────────────────────────────────────────────────

if (MNEMONIC.length !== 24) {
    console.error('❌ Erro: TON_STORE_MNEMONIC deve ter 24 palavras.');
    console.error('   Defina a variável de ambiente antes de rodar:');
    console.error('   TON_STORE_MNEMONIC="palavra1 palavra2 ... palavra24" node activate-store-wallet.js');
    process.exit(1);
}

(async () => {
    console.log('=== Ativação da Carteira da Loja (TonBooks) ===\n');

    // 1. Derivar chaves do mnemônico
    const keys   = await mnemonicToPrivateKey(MNEMONIC);
    const wallet = WalletContractV4.create({ publicKey: keys.publicKey, workchain: 0 });

    const client   = new TonClient({ endpoint: ENDPOINT, apiKey: API_KEY });
    const contract = client.open(wallet);

    const address = wallet.address.toString({ testOnly: true, bounceable: false });
    console.log('Endereço (testnet): ' + address);

    // 2. Verificar estado atual
    const state = await client.getContractState(wallet.address);
    console.log('Estado atual      : ' + state.state);
    console.log('Saldo atual       : ' + (Number(state.balance) / 1e9).toFixed(4) + ' TON\n');

    if (state.state === 'active') {
        console.log('✅ Carteira já está ATIVA — nenhuma ação necessária.');
        console.log('   Você já pode enviar TON a partir dela.');
        return;
    }

    if (state.state === 'uninit') {
        const balanceTon = Number(state.balance) / 1e9;
        if (balanceTon < 0.05) {
            console.error('❌ Saldo insuficiente para pagar o deploy (' + balanceTon + ' TON).');
            console.error('   Obtenha TON de teste em @testgiver_ton_bot no Telegram.');
            process.exit(1);
        }

        console.log('⏳ Carteira não inicializada. Iniciando deploy...');
        console.log('   (Enviando 0.01 TON para si mesma para ativar o contrato)\n');
    }

    // 3. Obter seqno e enviar transação de deploy
    try {
        const seqno = await contract.getSeqno();
        console.log('Seqno atual: ' + seqno);

        await contract.sendTransfer({
            seqno:     seqno,
            secretKey: keys.secretKey,
            messages:  [
                internal({
                    to:     wallet.address,
                    value:  '0.01',   // TON para cobrir a taxa de deploy
                    bounce: false,
                    body:   'TonBooks wallet deploy',
                })
            ],
        });

        console.log('\n✅ Transação de deploy enviada com sucesso!');
        console.log('   Aguarde 10-30 segundos e verifique no explorer:');
        console.log('   https://testnet.tonscan.org/address/' + address);
        console.log('\n   Após aparecer como "Active", a carteira da loja estará pronta.');
        console.log('   Reinicie o servidor PHP para a loja funcionar corretamente.');

    } catch (err) {
        console.error('❌ Erro ao enviar transação: ' + err.message);
        console.error('\nTente novamente em alguns segundos.');
        process.exit(1);
    }
})();
