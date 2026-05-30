export class Toast {
    #container;
    constructor(sel) { this.#container = document.querySelector(sel); }
    show(msg, type = 'info', duration = 4000) {
        if (!this.#container) { console.log(msg); return; }
        const el = document.createElement('div');
        el.className = `toast ${type}`;
        el.textContent = msg;
        this.#container.appendChild(el);
        setTimeout(() => el.remove(), duration);
    }
}
