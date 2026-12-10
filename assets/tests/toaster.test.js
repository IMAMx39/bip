import { afterEach, describe, expect, it, vi } from 'vitest';
import { Toaster, normalize } from '../src/toaster.js';

const setup = (options = {}) => {
    const root = document.createElement('section');
    document.body.append(root);
    return { root, toaster: new Toaster(root, options) };
};
const visible = (root) => [...root.querySelectorAll('.bip-toast')];

afterEach(() => vi.useRealTimers());

describe('Toaster', () => {
    it('affiche un toast avec titre, description et rôle ARIA', () => {
        const { root, toaster } = setup();
        toaster.show({ type: 'error', title: 'Synchronisation échouée', description: 'Terminal injoignable' });

        const [el] = visible(root);
        expect(el.classList.contains('bip-toast--error')).toBe(true);
        expect(el.getAttribute('role')).toBe('alert');
        expect(el.querySelector('.bip-toast__title').textContent).toBe('Synchronisation échouée');
        expect(el.querySelector('.bip-toast__description').textContent).toBe('Terminal injoignable');
        expect(root.dataset.position).toBe('bottom-right');
    });

    it('échappe le contenu (pas d\'injection HTML)', () => {
        const { root, toaster } = setup();
        toaster.show({ title: '<img src=x onerror=alert(1)>' });
        expect(root.querySelector('img')).toBeNull();
        expect(root.querySelector('.bip-toast__title').textContent).toContain('<img');
    });

    it('transforme sur place un toast qui a le même id', () => {
        const { root, toaster } = setup();
        toaster.show({ id: 'save', type: 'loading', title: 'Enregistrement…' });
        toaster.show({ id: 'save', type: 'success', title: 'Facture validée' });

        const toasts = visible(root);
        expect(toasts).toHaveLength(1);
        expect(toasts[0].classList.contains('bip-toast--success')).toBe(true);
        expect(toasts[0].textContent).toContain('Facture validée');
    });

    it('respecte maxVisible en retirant les plus anciens', () => {
        const { root, toaster } = setup({ maxVisible: 2 });
        ['A', 'B', 'C'].forEach((title) => toaster.show({ title }));
        const titles = visible(root).map((el) => el.querySelector('.bip-toast__title').textContent);
        expect(titles).toEqual(['B', 'C']);
    });

    it('ferme automatiquement selon la durée du type', () => {
        vi.useFakeTimers();
        const { root, toaster } = setup({ durations: { success: 1000 } });
        toaster.show({ type: 'success', title: 'OK' });
        toaster.show({ type: 'loading', title: 'En cours' });

        vi.advanceTimersByTime(1100);
        const titles = visible(root).map((el) => el.textContent);
        expect(titles).toHaveLength(1);
        expect(titles[0]).toContain('En cours');
    });

    it('met la fermeture en pause au survol', () => {
        vi.useFakeTimers();
        const { root, toaster } = setup();
        toaster.show({ type: 'success', title: 'OK', duration: 1000 });
        const [el] = visible(root);

        vi.advanceTimersByTime(500);
        el.dispatchEvent(new Event('mouseenter'));
        vi.advanceTimersByTime(5000);
        expect(visible(root)).toHaveLength(1);

        el.dispatchEvent(new Event('mouseleave'));
        vi.advanceTimersByTime(1100);
        expect(visible(root)).toHaveLength(0);
    });

    it('rend les actions : lien pour une url, bouton pour un callback', () => {
        const { root, toaster } = setup();
        const onClick = vi.fn();
        toaster.show({ title: 'X', actions: [{ label: 'Ouvrir', url: '/factures/1' }, { label: 'Annuler', onClick }] });

        const link = root.querySelector('a.bip-toast__action');
        expect(link.getAttribute('href')).toBe('/factures/1');
        root.querySelector('button.bip-toast__action').click();
        expect(onClick).toHaveBeenCalledOnce();
        expect(visible(root)).toHaveLength(0);
    });

    it('refuse les urls javascript:', () => {
        const { root, toaster } = setup();
        toaster.show({ title: 'X', actions: [{ label: 'Piège', url: 'javascript:alert(1)' }] });
        expect(root.querySelector('a')).toBeNull();
    });

    it('le bouton fermer retire le toast', () => {
        const { root, toaster } = setup();
        toaster.show({ title: 'X' });
        root.querySelector('.bip-toast__close').click();
        expect(visible(root)).toHaveLength(0);
    });
});

describe('normalize', () => {
    it('exige un titre', () => {
        expect(() => normalize({ title: '' })).toThrow(TypeError);
    });
    it('remplace un type inconnu par info', () => {
        expect(normalize({ title: 'X', type: 'nope' }).type).toBe('info');
    });
});
