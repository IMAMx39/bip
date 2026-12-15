import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { Toaster } from '../src/toaster.js';

const setup = (options = {}) => {
    const root = document.createElement('section');
    document.body.append(root);
    return { root, toaster: new Toaster(root, options) };
};
const visible = (root) => [...root.querySelectorAll('.bip-toast')];

/** Simule le passage de l'onglet en arrière-plan ou au premier plan. */
function setHidden(hidden) {
    Object.defineProperty(document, 'hidden', { configurable: true, get: () => hidden });
    document.dispatchEvent(new Event('visibilitychange'));
}

beforeEach(() => vi.useFakeTimers());
afterEach(() => {
    vi.useRealTimers();
    setHidden(false);
});

describe('onglet caché', () => {
    it('met la fermeture en pause pendant que l\'onglet est caché', () => {
        const { root, toaster } = setup();
        toaster.show({ type: 'success', title: 'OK', duration: 2000 });

        vi.advanceTimersByTime(500);
        setHidden(true);
        vi.advanceTimersByTime(60_000);
        expect(visible(root)).toHaveLength(1);

        setHidden(false);
        vi.advanceTimersByTime(1400); // il restait 1500 ms
        expect(visible(root)).toHaveLength(1);
        vi.advanceTimersByTime(200);
        expect(visible(root)).toHaveLength(0);
    });

    it('un toast reçu dans un onglet caché garde toute sa durée pour le retour', () => {
        const { root, toaster } = setup();
        setHidden(true);
        toaster.show({ type: 'success', title: 'Export prêt', duration: 3000 });

        vi.advanceTimersByTime(60_000);
        expect(visible(root)).toHaveLength(1);

        setHidden(false);
        vi.advanceTimersByTime(2900);
        expect(visible(root)).toHaveLength(1);
        vi.advanceTimersByTime(200);
        expect(visible(root)).toHaveLength(0);
    });

    it('un toaster créé dans un onglet déjà caché attend aussi', () => {
        Object.defineProperty(document, 'hidden', { configurable: true, get: () => true });
        const { root, toaster } = setup();
        toaster.show({ type: 'info', title: 'Bonjour', duration: 1000 });

        vi.advanceTimersByTime(10_000);
        expect(visible(root)).toHaveLength(1);

        setHidden(false);
        vi.advanceTimersByTime(1100);
        expect(visible(root)).toHaveLength(0);
    });

    it('au retour, la pile dépliée sous la souris reste en pause', () => {
        const { root, toaster } = setup({ stack: 'collapsed' });
        toaster.show({ type: 'success', title: 'OK', duration: 1000 });

        root.dispatchEvent(new MouseEvent('mouseenter'));
        setHidden(true);
        setHidden(false);
        vi.advanceTimersByTime(10_000);
        expect(visible(root)).toHaveLength(1);

        root.dispatchEvent(new MouseEvent('mouseleave'));
        vi.advanceTimersByTime(1100);
        expect(visible(root)).toHaveLength(0);
    });

    it('un toast devenu persistant dans l\'onglet caché ne se ferme pas au retour', () => {
        const { root, toaster } = setup();
        toaster.show({ id: 'bip-offline', type: 'success', title: 'De nouveau en ligne', duration: 1000 });
        setHidden(true);
        toaster.show({ id: 'bip-offline', type: 'warning', title: 'Hors ligne', duration: null });

        setHidden(false);
        vi.advanceTimersByTime(60_000);
        expect(visible(root)).toHaveLength(1);
    });

    it('les toasts persistants et de chargement ne sont pas touchés', () => {
        const { root, toaster } = setup();
        toaster.show({ type: 'loading', title: 'En cours' });
        toaster.show({ type: 'info', title: 'Persistant', duration: null });

        setHidden(true);
        setHidden(false);
        vi.advanceTimersByTime(60_000);
        expect(visible(root)).toHaveLength(2);
    });
});
