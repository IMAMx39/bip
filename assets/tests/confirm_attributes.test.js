import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { installConfirmAttributes, uninstallConfirmAttributes } from '../src/confirm_attributes.js';
import { label } from '../src/labels.js';

const tick = () => new Promise((r) => setTimeout(r, 0));

const dialog = () => document.querySelector('dialog.bip-dialog');
const accept = () => document.querySelector('[data-bip-dismiss="confirm"].bip-button').click();
const refuse = () => document.querySelector('[data-bip-dismiss="cancel"].bip-button').click();

/** Écouteur posé après celui de Bip : voit ce qui passe, et bloque la vraie navigation de jsdom. */
function spy(type) {
    const fn = vi.fn((e) => e.preventDefault());
    document.addEventListener(type, fn);
    return fn;
}

/** Clics qui atteignent un lien (les clics sur les boutons du dialogue ne comptent pas). */
function linkSpy() {
    const fn = vi.fn();
    const listener = (e) => {
        if (e.target instanceof Element && e.target.closest('a')) {
            e.preventDefault();
            fn(e);
        }
    };
    document.addEventListener('click', listener);
    fn.remove = () => document.removeEventListener('click', listener);
    return fn;
}

let submitted;
let clicked;

beforeEach(() => {
    installConfirmAttributes();
    submitted = spy('submit');
    clicked = linkSpy();
});
afterEach(() => {
    uninstallConfirmAttributes();
    document.removeEventListener('submit', submitted);
    clicked.remove();
});

describe('data-bip-confirm', () => {
    it('bloque l\'envoi du formulaire, puis l\'envoie une fois confirmé', async () => {
        document.body.innerHTML = `
            <form data-bip-confirm="Supprimer le client ?"><button type="submit">Supprimer</button></form>`;

        document.querySelector('button').click();
        await tick();
        expect(submitted).not.toHaveBeenCalled();
        expect(dialog().textContent).toContain('Supprimer le client ?');

        accept();
        await tick();
        expect(submitted).toHaveBeenCalledOnce();
        expect(dialog()).toBeNull();
    });

    it('n\'envoie rien si on annule', async () => {
        document.body.innerHTML = `<form data-bip-confirm="Supprimer ?"><button>Supprimer</button></form>`;

        document.querySelector('button').click();
        await tick();
        refuse();
        await tick();
        expect(submitted).not.toHaveBeenCalled();
    });

    it('redemande à chaque envoi', async () => {
        document.body.innerHTML = `<form data-bip-confirm="Supprimer ?"><button>Supprimer</button></form>`;
        const button = document.querySelector('button');

        button.click();
        await tick();
        accept();
        await tick();

        button.click();
        await tick();
        expect(submitted).toHaveBeenCalledOnce();
        expect(dialog()).not.toBeNull();
    });

    it('lit le message, les libellés et le style danger', async () => {
        document.body.innerHTML = `
            <form data-bip-confirm="Supprimer ?"
                  data-bip-confirm-message="Irréversible."
                  data-bip-confirm-label="Oui, supprimer"
                  data-bip-confirm-cancel-label="Garder"
                  data-bip-confirm-danger>
                <button>Supprimer</button>
            </form>`;

        document.querySelector('button').click();
        await tick();
        const ok = document.querySelector('[data-bip-dismiss="confirm"].bip-button');
        expect(dialog().textContent).toContain('Irréversible.');
        expect(ok.textContent).toBe('Oui, supprimer');
        expect(ok.classList.contains('bip-button--danger')).toBe(true);
        expect(document.querySelector('[data-bip-dismiss="cancel"].bip-button').textContent).toBe('Garder');
    });

    it('utilise les libellés traduits par défaut, et "false" désactive danger', async () => {
        document.body.innerHTML = `<form data-bip-confirm data-bip-confirm-danger="false"><button>Envoyer</button></form>`;

        document.querySelector('button').click();
        await tick();
        const ok = document.querySelector('[data-bip-dismiss="confirm"].bip-button');
        expect(dialog().textContent).toContain(label('confirmTitle'));
        expect(ok.textContent).toBe(label('confirm'));
        expect(ok.classList.contains('bip-button--primary')).toBe(true);
    });

    it('sur un bouton d\'envoi : ne confirme que ce bouton, et garde son name/value', async () => {
        document.body.innerHTML = `
            <form>
                <button name="action" value="save">Enregistrer</button>
                <button name="action" value="delete" data-bip-confirm="Supprimer ?">Supprimer</button>
            </form>`;
        const [save, remove] = document.querySelectorAll('button');

        save.click();
        await tick();
        expect(submitted).toHaveBeenCalledOnce();
        expect(dialog()).toBeNull();

        remove.click();
        await tick();
        expect(submitted).toHaveBeenCalledOnce();

        accept();
        await tick();
        expect(submitted).toHaveBeenCalledTimes(2);
        expect(submitted.mock.calls[1][0].submitter).toBe(remove);
    });

    it('intercepte aussi requestSubmit()', async () => {
        document.body.innerHTML = `<form data-bip-confirm="Envoyer ?"><input name="q"></form>`;

        document.querySelector('form').requestSubmit();
        await tick();
        expect(submitted).not.toHaveBeenCalled();
        expect(dialog()).not.toBeNull();
    });

    it('sur un lien : suit le lien seulement après confirmation', async () => {
        document.body.innerHTML = `<a href="/quitter" data-bip-confirm="Quitter sans enregistrer ?"><span>Quitter</span></a>`;

        document.querySelector('span').click(); // clic sur un enfant du lien
        await tick();
        expect(clicked).not.toHaveBeenCalled();

        accept();
        await tick();
        expect(clicked).toHaveBeenCalledOnce();
        expect(clicked.mock.calls[0][0].target).toBe(document.querySelector('a'));
    });

    it('couvre le HTML ajouté après coup (Turbo Stream, Live Component…)', async () => {
        const form = document.createElement('form');
        form.dataset.bipConfirm = 'Ajouté plus tard ?';
        form.innerHTML = '<button>Envoyer</button>';
        document.body.append(form);

        form.querySelector('button').click();
        await tick();
        expect(submitted).not.toHaveBeenCalled();
        expect(dialog().textContent).toContain('Ajouté plus tard ?');
    });

    it('ignore un clic déjà annulé par un autre script', async () => {
        document.body.innerHTML = `<a href="/x" data-bip-confirm="Sûr ?">Lien</a>`;
        const link = document.querySelector('a');
        window.addEventListener('click', (e) => e.preventDefault(), { capture: true, once: true });
        // installé après celui de Bip : on le réinstalle pour qu'il passe en second
        uninstallConfirmAttributes();
        installConfirmAttributes();

        link.click();
        await tick();
        expect(dialog()).toBeNull();
    });
});
