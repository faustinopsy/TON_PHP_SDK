/**
 * TonBooks — WalletInput Component
 * Gerencia o campo de endereço TON: validação, identificação e desconexão.
 */
export class WalletInput {
    #input;
    #connectBtn;
    #disconnectBtn;
    #connected = false;

    constructor(inputSel, connectSel, disconnectSel) {
        this.#input          = document.querySelector(inputSel);
        this.#connectBtn     = document.querySelector(connectSel);
        this.#disconnectBtn  = document.querySelector(disconnectSel);

        this.#init();
    }

    #init() {
        if (this.#input) {
            this.#input.addEventListener('input', () => this.#validateInput());
            this.#connectBtn?.addEventListener('click', () => this.#identify());
        }
        if (this.#disconnectBtn) {
            this.#disconnectBtn.addEventListener('click', () => this.#disconnect());
        }

        // Se já conectado (sessão PHP), marcar como conectado
        if (document.getElementById('wallet-connected')) {
            this.#connected = true;
        }
    }

    #validateInput() {
        const val = this.#input?.value?.trim() ?? '';
        // Endereço TON: EQ, UQ, kQ, 0: + comprimento mínimo
        // Aceita todos os formatos TON:
        // EQ/UQ (mainnet bounceable/non-bounceable)
        // kQ/kA (testnet bounceable/non-bounceable tag 0x91/0x90)
        // 0Q     (testnet non-bounceable tag 0x90 com workchain 0 — produz prefixo 0Q)
        // 0:hex  (formato raw)
        const valid = /^(EQ|UQ|kQ|kA|0Q|0:)[A-Za-z0-9_\-]{44,}$/.test(val);

        this.#input?.classList.toggle('valid', valid);
        this.#input?.classList.toggle('invalid', val.length > 4 && !valid);

        if (this.#connectBtn) {
            this.#connectBtn.disabled = !valid;
        }
    }

    async #identify() {
        const address = this.#input?.value?.trim() ?? '';
        if (!address) return;

        this.#connectBtn && (this.#connectBtn.disabled = true);
        this.#connectBtn && (this.#connectBtn.textContent = 'Verificando...');

        try {
            const res  = await fetch('/api/identify', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ wallet_address: address }),
            });
            const data = await res.json();

            if (res.ok && data.user_id) {
                window.location.reload();
            } else {
                this.#connectBtn && (this.#connectBtn.textContent = 'Entrar');
                this.#connectBtn && (this.#connectBtn.disabled = false);
                this.#input?.classList.add('invalid');
                alert(data.error || 'Endereço inválido.');
            }
        } catch {
            this.#connectBtn && (this.#connectBtn.textContent = 'Entrar');
            this.#connectBtn && (this.#connectBtn.disabled = false);
        }
    }

    async #disconnect() {
        try {
            await fetch('/api/identify', { method: 'DELETE' });
        } catch {
            // ignorar erros de rede — o reload limpa o estado visual
        } finally {
            window.location.reload();
        }
    }

    isConnected() {
        return this.#connected;
    }
}
