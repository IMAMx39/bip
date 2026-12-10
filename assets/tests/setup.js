import { beforeEach } from 'vitest';

// Par défaut : mouvement réduit => les ressorts sautent à leur cible, ce qui rend les tests déterministes.
// Un test peut repasser à false pour simuler l'animation.
globalThis.reducedMotion = true;
window.matchMedia = (query) => ({
    matches: query.includes('reduce') ? globalThis.reducedMotion : false,
    media: query,
    addEventListener() {},
    removeEventListener() {},
});

// jsdom n'implémente pas encore showModal()/close() sur <dialog>
if (!HTMLDialogElement.prototype.showModal || !('open' in HTMLDialogElement.prototype)) {
    HTMLDialogElement.prototype.showModal = function () { this.setAttribute('open', ''); };
}
HTMLDialogElement.prototype.showModal = function () { this.setAttribute('open', ''); };
HTMLDialogElement.prototype.close = function (value = '') {
    this.removeAttribute('open');
    this.returnValue = value;
    this.dispatchEvent(new Event('close'));
};

beforeEach(() => {
    globalThis.reducedMotion = true;
    document.body.replaceChildren();
});
