import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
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

    it('anime les toasts avec le ressort configuré (bip.spring)', () => {
        const { toaster } = setup({ spring: { stiffness: 600, damping: 18 } });
        toaster.show({ title: 'Vif' });
        expect(toaster.toasts[0].y.config).toMatchObject({ stiffness: 600, damping: 18, mass: 1 });

        // Sans réglage : le ressort par défaut
        const other = setup().toaster;
        other.show({ title: 'Normal' });
        expect(other.toasts[0].y.config).toMatchObject({ stiffness: 380, damping: 30 });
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

    it('un toast survolé qui devient persistant ne se ferme pas quand la souris sort', () => {
        vi.useFakeTimers();
        const { root, toaster } = setup();
        toaster.show({ id: 'export', type: 'success', title: 'Export prêt', duration: 1000 });
        const [el] = visible(root);

        el.dispatchEvent(new Event('mouseenter'));
        toaster.show({ id: 'export', type: 'loading', title: 'Nouvel export…' });
        el.dispatchEvent(new Event('mouseleave'));
        vi.advanceTimersByTime(60_000);
        expect(visible(root)).toHaveLength(1);
    });

    it('un toast transformé sous la souris garde toute sa durée pour la sortie', () => {
        vi.useFakeTimers();
        const { root, toaster } = setup();
        toaster.show({ id: 'export', type: 'loading', title: 'Export…' });
        const [el] = visible(root);

        el.dispatchEvent(new Event('mouseenter'));
        toaster.show({ id: 'export', type: 'success', title: 'Export prêt', duration: 2000 });
        vi.advanceTimersByTime(60_000);
        expect(visible(root)).toHaveLength(1);

        el.dispatchEvent(new Event('mouseleave'));
        vi.advanceTimersByTime(1900);
        expect(visible(root)).toHaveLength(1);
        vi.advanceTimersByTime(200);
        expect(visible(root)).toHaveLength(0);
    });

    it('un toast qui a le focus clavier reste en pause quand la souris sort', () => {
        vi.useFakeTimers();
        const { root, toaster } = setup();
        toaster.show({ type: 'success', title: 'OK', duration: 1000 });
        const [el] = visible(root);
        const close = el.querySelector('.bip-toast__close');

        close.focus();
        el.dispatchEvent(new Event('mouseenter'));
        el.dispatchEvent(new Event('mouseleave'));
        vi.advanceTimersByTime(60_000);
        expect(visible(root)).toHaveLength(1);

        close.blur();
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

    describe('conteneur sorti de la page (rendu Turbo)', () => {
        // jsdom ne calcule aucune mise en page : hauteur simulée, nulle hors du document comme dans un navigateur
        let restore;
        beforeEach(() => {
            const original = Object.getOwnPropertyDescriptor(HTMLElement.prototype, 'offsetHeight');
            Object.defineProperty(HTMLElement.prototype, 'offsetHeight', {
                configurable: true,
                get() { return this.isConnected ? 52 : 0; },
            });
            restore = () => Object.defineProperty(HTMLElement.prototype, 'offsetHeight', original);
        });
        afterEach(() => restore());

        it('attend le retour du conteneur pour créer le toast à sa vraie hauteur', async () => {
            const { root, toaster } = setup();
            root.remove();

            expect(toaster.show({ id: 'bye', title: 'Vous êtes déconnecté.' })).toBe('bye');
            expect(visible(root)).toHaveLength(0);

            document.body.append(root);
            await new Promise((r) => requestAnimationFrame(r));
            await new Promise((r) => requestAnimationFrame(r));

            const [el] = visible(root);
            expect(el.textContent).toContain('Vous êtes déconnecté.');
            expect(el.style.height).toBe('52px');
        });

        it('garde l\'ordre, la dernière version d\'un même id, et oublie les toasts fermés entre-temps', () => {
            const { root, toaster } = setup();
            root.remove();
            toaster.show({ id: 'a', title: 'A' });
            toaster.show({ id: 'b', title: 'B' });
            toaster.show({ id: 'a', type: 'success', title: 'A bis' });
            toaster.show({ id: 'c', title: 'C' });
            toaster.dismiss('c');

            document.body.append(root);
            toaster.flushDeferred();
            expect(visible(root).map((el) => el.querySelector('.bip-toast__title').textContent)).toEqual(['A bis', 'B']);
        });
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
