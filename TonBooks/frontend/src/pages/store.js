/**
 * TonBooks — Store Page JS
 * Gerencia a identificação via carteira TON e o carrinho na página principal.
 */

import { WalletInput } from '../components/WalletInput.js';
import { CartWidget }  from '../components/CartWidget.js';
import { Toast }       from '../components/Toast.js';

// ── Inicializar componentes ───────────────────────────────────────────────
const walletInput = new WalletInput('#wallet-input', '#btn-connect', '#btn-disconnect');
const cartWidget  = new CartWidget('#cart-badge');
const toast       = new Toast('#toast-container');

// ── Botões de adicionar ao carrinho ───────────────────────────────────────
document.querySelectorAll('.btn-add-cart').forEach(btn => {
    btn.addEventListener('click', async () => {
        const bookId    = btn.dataset.bookId;
        const bookTitle = btn.dataset.bookTitle;

        // Verificar se está logado
        if (!walletInput.isConnected()) {
            toast.show('⚠️ Cole seu endereço TON no topo para adicionar ao carrinho.', 'warning');
            document.getElementById('wallet-input')?.focus();
            return;
        }

        btn.disabled = true;
        btn.textContent = 'Adicionando...';

        try {
            const res  = await fetch('/api/cart/add', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ book_id: bookId }),
            });
            const data = await res.json();

            if (res.ok && data.ok) {
                btn.textContent = '✅ Adicionado';
                btn.classList.add('btn-ghost');
                btn.classList.remove('btn-primary');
                cartWidget.updateCount(data.count);
                toast.show(`"${bookTitle}" adicionado ao carrinho!`, 'success');
            } else {
                btn.disabled = false;
                btn.textContent = '+ Adicionar ao carrinho';
                toast.show(data.error || 'Erro ao adicionar.', 'error');
            }
        } catch {
            btn.disabled = false;
            btn.textContent = '+ Adicionar ao carrinho';
            toast.show('Erro de conexão.', 'error');
        }
    });
});
