/**
 * TonBooks — Admin Page JS
 * Reenvio de e-mail via fetch.
 */

import { Toast } from '../components/Toast.js';

const toast = new Toast('#toast-container') ?? { show: console.log };

document.querySelectorAll('.btn-resend').forEach(btn => {
    btn.addEventListener('click', async () => {
        const orderId = btn.dataset.orderId;
        if (!confirm('Reenviar e-mail de entrega para este pedido?')) return;

        btn.disabled = true;
        btn.textContent = 'Enviando...';

        const res  = await fetch(`/admin/orders/${orderId}/resend`, { method: 'POST' });
        const data = await res.json();

        btn.disabled = false;
        btn.textContent = 'Reenviar e-mail';

        if (data.ok) {
            toast.show('✅ E-mail reenviado com sucesso.', 'success');
        } else {
            toast.show(data.error || 'Erro ao reenviar.', 'error');
        }
    });
});
