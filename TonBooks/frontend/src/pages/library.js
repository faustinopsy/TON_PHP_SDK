/**
 * TonBooks — Library Page JS
 * Regenerar tokens de download.
 */

import { Toast } from '../components/Toast.js';

const toast = new Toast('#toast-container');

document.querySelectorAll('.btn-regenerate').forEach(btn => {
    btn.addEventListener('click', async () => {
        const bookId = btn.dataset.bookId;
        btn.disabled = true;
        btn.textContent = 'Gerando...';

        try {
            const res  = await fetch('/api/library/regenerate', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ book_id: bookId }),
            });
            const data = await res.json();

            if (res.ok && data.url) {
                window.location.href = data.url;
            } else {
                toast.show(data.error || 'Erro ao gerar link.', 'error');
                btn.disabled = false;
                btn.textContent = '🔄 Gerar novo link';
            }
        } catch {
            toast.show('Erro de conexão.', 'error');
            btn.disabled = false;
            btn.textContent = '🔄 Gerar novo link';
        }
    });
});
