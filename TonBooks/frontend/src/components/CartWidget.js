/**
 * TonBooks — CartWidget Component
 * Atualiza o badge de contagem do carrinho no header.
 */
export class CartWidget {
    #badge;

    constructor(selector) {
        this.#badge = document.querySelector(selector);
    }

    updateCount(n) {
        if (!this.#badge) return;
        this.#badge.textContent = String(n);
        this.#badge.classList.toggle('visible', n > 0);
    }
}
