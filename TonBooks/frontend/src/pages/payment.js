/**
 * TonBooks — Payment Page JS
 * Polling de status + timer de expiração + copy buttons.
 */

import { Toast } from '../components/Toast.js';

const toast = new Toast('#toast-container');

// Ler dados do pedido embutidos no HTML
const paymentDataEl = document.getElementById('payment-data');
const { orderId, expiresAt, commentKey } = JSON.parse(paymentDataEl?.textContent ?? '{}');

// ── Timer ─────────────────────────────────────────────────────────────────
const timerEl  = document.getElementById('payment-timer');
const barEl     = document.getElementById('timer-bar');
const totalSecs = expiresAt - Math.floor(Date.now() / 1000);

function updateTimer() {
    const remaining = expiresAt - Math.floor(Date.now() / 1000);
    if (remaining <= 0) {
        if (timerEl) { timerEl.textContent = '00:00'; timerEl.classList.add('urgent'); }
        if (barEl)   { barEl.style.width = '0%'; barEl.classList.add('urgent'); }
        return false;
    }
    const m = Math.floor(remaining / 60);
    const s = remaining % 60;
    const urgent = remaining < 120;

    if (timerEl) {
        timerEl.textContent = `${String(m).padStart(2,'0')}:${String(s).padStart(2, '0')}`;
        timerEl.classList.toggle('urgent', urgent);
    }
    if (barEl) {
        const pct = Math.max(0, (remaining / (totalSecs > 0 ? totalSecs : 900)) * 100);
        barEl.style.width = `${pct}%`;
        barEl.classList.toggle('urgent', urgent);
    }
    return true;
}

const timerInterval = setInterval(() => {
    if (!updateTimer()) clearInterval(timerInterval);
}, 1000);

updateTimer();

// ── Polling de status ─────────────────────────────────────────────────────
let polling = true;

async function pollStatus() {
    if (!polling || !orderId) return;

    try {
        const res  = await fetch(`/api/order/${orderId}/status`);
        const data = await res.json();

        if (data.status === 'PAID' || data.status === 'DELIVERED') {
            polling = false;
            clearInterval(timerInterval);

            document.getElementById('payment-pending-area')?.style.setProperty('display', 'none');
            document.getElementById('payment-success')?.style.setProperty('display', 'block');

            setTimeout(() => window.location.href = '/biblioteca', 3000);

        } else if (data.is_final) {
            polling = false;
            clearInterval(timerInterval);
            toast.show('Pedido expirado. Crie um novo pedido.', 'error');
        }
    } catch { /* ignorar erros de rede */ }
}

// Iniciar polling a cada 10 segundos
const pollInterval = setInterval(pollStatus, 10_000);
pollStatus(); // verificação imediata

// ── Copy buttons ──────────────────────────────────────────────────────────
async function copyText(text, msg) {
    try {
        await navigator.clipboard.writeText(text);
        toast.show(msg, 'success');
    } catch {
        toast.show('Copie manualmente: ' + text, 'info');
    }
}

document.getElementById('btn-copy-addr')?.addEventListener('click', () => {
    const addr = document.getElementById('store-address')?.textContent?.trim() ?? '';
    copyText(addr, '✅ Endereço copiado!');
});

document.getElementById('btn-copy-comment')?.addEventListener('click', () => {
    copyText(commentKey, '✅ Código do pedido copiado!');
});
