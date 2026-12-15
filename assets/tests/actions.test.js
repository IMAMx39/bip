import { describe, expect, it, vi } from 'vitest';
import { Toaster } from '../src/toaster.js';

const setup = () => {
    const root = document.createElement('section');
    document.body.append(root);
    return { root, toaster: new Toaster(root) };
};
const tick = () => new Promise((r) => setTimeout(r, 0));

describe('actions de toast', () => {
    it('une action GET est un lien', () => {
        const { root, toaster } = setup();
        toaster.show({ title: 'Facture validée', actions: [{ label: 'Ouvrir', url: '/factures/118' }] });

        const link = root.querySelector('a.bip-toast__action');
        expect(link.getAttribute('href')).toBe('/factures/118');
        expect(root.querySelector('form')).toBeNull();
    });

    it('un lien d\'action n\'est pas préchargé par Turbo au survol', () => {
        // Le lien « Quitter » d'un switch_user (?_switch_user=_exit) agit dès qu'il est appelé
        const { root, toaster } = setup();
        toaster.show({ title: 'Vous agissez en tant que paul', actions: [{ label: 'Quitter', url: '/?_switch_user=_exit' }] });

        expect(root.querySelector('a.bip-toast__action').getAttribute('data-turbo-prefetch')).toBe('false');
    });

    it('une action POST est un formulaire avec le jeton CSRF', () => {
        const { root, toaster } = setup();
        toaster.show({
            title: 'Client supprimé',
            actions: [{ label: 'Annuler', url: '/clients/42/restaurer', method: 'POST', token: 'abc123' }],
        });

        const form = root.querySelector('form.bip-toast__action-form');
        expect(form.getAttribute('method')).toBe('post');
        expect(form.getAttribute('action')).toBe('/clients/42/restaurer');
        expect(form.querySelector('input[name="_token"]').value).toBe('abc123');

        const button = form.querySelector('button');
        expect(button.type).toBe('submit');
        expect(button.textContent).toBe('Annuler');
        expect(button.classList.contains('bip-toast__action--primary')).toBe(true);
    });

    it('sans jeton, le formulaire POST n\'a pas de champ _token', () => {
        const { root, toaster } = setup();
        toaster.show({ title: 'X', actions: [{ label: 'Go', url: '/go', method: 'post' }] });
        expect(root.querySelector('form')).not.toBeNull();
        expect(root.querySelector('input[name="_token"]')).toBeNull();
    });

    it('refuse une URL javascript: même en POST', () => {
        const { root, toaster } = setup();
        toaster.show({ title: 'X', actions: [{ label: 'Go', url: 'javascript:alert(1)', method: 'POST' }] });
        expect(root.querySelector('form')).toBeNull();
        expect(root.querySelector('a')).toBeNull();
    });

    // Le navigateur retire tabulations, retours à la ligne et caractères de contrôle avant de lire le protocole
    it.each([
        ['retour à la ligne', 'java\nscript:alert(1)'],
        ['tabulation', 'java\tscript:alert(1)'],
        ['caractère de contrôle', '\x01javascript:alert(1)'],
        ['majuscules', ' JavaScript:alert(1)'],
        ['data:', 'data:text/html,<script>alert(1)</script>'],
    ])('refuse une URL dangereuse déguisée (%s)', (_, url) => {
        const { root, toaster } = setup();
        toaster.show({ title: 'X', actions: [{ label: 'GET', url }, { label: 'POST', url, method: 'POST' }] });
        expect(root.querySelector('a')).toBeNull();
        expect(root.querySelector('form')).toBeNull();
    });

    it.each(['/factures/1', '?page=2', 'https://exemple.fr/a', 'mailto:a@exemple.fr', 'blob:https://exemple.fr/1234', 'monapp://commande/1'])(
        'accepte l\'URL %s',
        (url) => {
            const { root, toaster } = setup();
            toaster.show({ title: 'X', actions: [{ label: 'Ouvrir', url }] });
            expect(root.querySelector('a.bip-toast__action').getAttribute('href')).toBe(url);
        },
    );

    it('après l\'envoi, ferme le toast et bloque un second envoi', async () => {
        const { root, toaster } = setup();
        toaster.show({ title: 'Client supprimé', actions: [{ label: 'Annuler', url: '/r', method: 'POST', token: 't' }] });
        const form = root.querySelector('form');

        // Simule l'interception par Turbo (pas de navigation dans jsdom)
        const intercepted = vi.fn((e) => e.preventDefault());
        document.addEventListener('submit', intercepted);

        form.dispatchEvent(new Event('submit', { bubbles: true, cancelable: true }));
        expect(root.querySelectorAll('.bip-toast')).toHaveLength(1); // pas retiré pendant l'événement
        await tick();
        expect(form.querySelector('button').disabled).toBe(true);
        expect(root.querySelectorAll('.bip-toast')).toHaveLength(0);

        const second = new Event('submit', { bubbles: true, cancelable: true });
        form.dispatchEvent(second);
        expect(second.defaultPrevented).toBe(true);
        document.removeEventListener('submit', intercepted);
    });
});
