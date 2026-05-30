/**
 * TonBooks — Cart Page JS
 * Remove itens + submit checkout via fetch.
 */

import { Toast } from '../components/Toast.js';

const toast = new Toast('#toast-container');

// ── Remover itens ─────────────────────────────────────────────────────────
document.querySelectorAll('.cart-item-remove').forEach(btn => {
    btn.addEventListener('click', async () => {
        const bookId = btn.dataset.bookId;
        btn.disabled = true;

        const res = await fetch(`/api/cart/${bookId}`, { method: 'DELETE' });

        if (res.ok) {
            document.getElementById(`cart-item-${bookId}`)?.remove();
            const remaining = document.querySelectorAll('.cart-item').length;
            if (remaining === 0) window.location.reload();
        } else {
            btn.disabled = false;
            toast.show('Erro ao remover item.', 'error');
        }
    });
});

// ── Checkout ──────────────────────────────────────────────────────────────
document.getElementById('checkout-form')?.addEventListener('submit', async (e) => {
    e.preventDefault();
    const email  = document.getElementById('buyer-email')?.value ?? '';
    const btnCh  = document.getElementById('btn-checkout');
    if (btnCh) { btnCh.disabled = true; btnCh.textContent = 'Processando...'; }

    try {
        const res  = await fetch('/api/checkout', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ email }),
        });
        const data = await res.json();

        if (res.ok && data.order_id) {
            window.location.href = `/pagar/${data.order_id}`;
        } else {
            toast.show(data.error || 'Erro ao criar pedido.', 'error');
            if (btnCh) { btnCh.disabled = false; btnCh.textContent = 'Ir para pagamento →'; }
        }
    } catch {
        toast.show('Erro de conexão.', 'error');
        if (btnCh) { btnCh.disabled = false; btnCh.textContent = 'Ir para pagamento →'; }
    }
});
