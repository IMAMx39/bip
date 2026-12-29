import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { Application } from '@hotwired/stimulus';
import ConfirmController from '../src/controllers/confirm_controller.js';
import DialogController from '../src/controllers/dialog_controller.js';
import ToasterController, { resetRenderSync } from '../src/controllers/toaster_controller.js';
import { resetForTests, toast } from '../src/index.js';
import { label } from '../src/labels.js';
import { uninstallConfirmAttributes } from '../src/confirm_attributes.js';

let app;
const tick = () => new Promise((r) => setTimeout(r, 0));

beforeEach(() => {
    app = Application.start();
    app.register('imamx95--bip--confirm', ConfirmController);
    app.register('imamx95--bip--dialog', DialogController);
    app.register('imamx95--bip--toaster', ToasterController);
});
afterEach(() => { app.stop(); resetForTests(); resetRenderSync(); uninstallConfirmAttributes(); });

describe('toaster_controller', () => {
    it('affiche les flashes rendus par Twig et garde son instance si Turbo déplace l\'élément', async () => {
        document.body.innerHTML = `
            <section id="bip-toaster" data-controller="imamx95--bip--toaster"
                data-imamx95--bip--toaster-options-value='{"position":"top-right","maxVisible":5,"durations":{},"turboConfirm":false}'></section>
            <template data-bip-payload='[{"type":"success","title":"Commande enregistrée"}]'></template>`;
        await tick();

        const root = document.getElementById('bip-toaster');
        expect(root.dataset.position).toBe('top-right');
        expect(root.textContent).toContain('Commande enregistrée');

        const instance = root.bipToaster;
        const fresh = document.createElement('div');
        fresh.append(root); // simule le déplacement d'un élément data-turbo-permanent
        document.body.replaceChildren(fresh);
        await tick();
        expect(root.bipToaster).toBe(instance);
        expect(root.querySelectorAll('.bip-toast')).toHaveLength(1);
    });
});

describe('toaster_controller et navigation Turbo', () => {
    class FakeEventSource {
        static instances = [];
        constructor(url) {
            this.url = url;
            this.closed = false;
            FakeEventSource.instances.push(this);
        }
        addEventListener() {}
        close() { this.closed = true; }
    }

    let originalEventSource;
    beforeEach(() => {
        FakeEventSource.instances = [];
        originalEventSource = globalThis.EventSource;
        globalThis.EventSource = FakeEventSource;
    });
    afterEach(() => { globalThis.EventSource = originalEventSource; });

    const options = (extra) => JSON.stringify({ position: 'top-right', maxVisible: 5, durations: {}, turboConfirm: false, ...extra });
    const toaster = (extra) => `<section id="bip-toaster" data-turbo-permanent data-controller="imamx95--bip--toaster"
        data-imamx95--bip--toaster-options-value='${options(extra)}'></section>`;

    /** Rendu Turbo : before-render avec la nouvelle page, puis l'ancien conteneur permanent remplace le nouveau. */
    async function turboRender(html) {
        const newBody = document.createElement('body');
        newBody.innerHTML = html;
        document.dispatchEvent(new CustomEvent('turbo:before-render', { detail: { newBody } }));

        const current = document.getElementById('bip-toaster');
        const placeholder = newBody.querySelector('#bip-toaster');
        if (current && placeholder) placeholder.replaceWith(current);
        document.body.replaceChildren(...newBody.childNodes);
        await tick();
    }

    it('suit l\'utilisateur de la nouvelle page : connexion, changement de compte, déconnexion', async () => {
        document.body.innerHTML = toaster({ mercure: false });
        await tick();
        expect(FakeEventSource.instances).toHaveLength(0);

        await turboRender(toaster({ mercure: { hub: '/hub', topic: 'bip/toasts/alice' } }));
        expect(FakeEventSource.instances).toHaveLength(1);
        expect(FakeEventSource.instances[0].url).toContain('topic=bip%2Ftoasts%2Falice');

        await turboRender(toaster({ mercure: { hub: '/hub', topic: 'bip/toasts/bob' } }));
        expect(FakeEventSource.instances[0].closed).toBe(true);
        expect(FakeEventSource.instances[1].url).toContain('topic=bip%2Ftoasts%2Fbob');

        await turboRender(toaster({ mercure: false }));
        expect(FakeEventSource.instances[1].closed).toBe(true);
        expect(document.getElementById('bip-toaster').bipMercure).toBeUndefined();
    });

    it('garde le conteneur et ses toasts, mais prend les libellés de la nouvelle page', async () => {
        document.body.innerHTML = toaster({ labels: { close: 'Fermer' } });
        await tick();
        const root = document.getElementById('bip-toaster');
        root.bipToaster.show({ type: 'info', title: 'Toujours là' });

        await turboRender(toaster({ labels: { close: 'Schließen' } }));
        expect(document.getElementById('bip-toaster')).toBe(root);
        expect(root.textContent).toContain('Toujours là');
        expect(label('close')).toBe('Schließen');
    });

    it('le premier toast de la nouvelle page a déjà les libellés de cette page', async () => {
        document.body.innerHTML = toaster({ labels: { close: 'Fermer' } });
        await tick();

        // Dans un navigateur, Turbo insère la nouvelle page (et son payload) avant que Stimulus voie
        // le changement d'options : elles doivent donc être appliquées dès turbo:before-render.
        const newBody = document.createElement('body');
        newBody.innerHTML = toaster({ labels: { close: 'Close' } })
            + `<template data-bip-payload='[{"type":"info","title":"Language: English"}]'></template>`;
        document.dispatchEvent(new CustomEvent('turbo:before-render', { detail: { newBody } }));
        expect(label('close')).toBe('Close');
        const current = document.getElementById('bip-toaster');
        newBody.querySelector('#bip-toaster').replaceWith(current);
        document.body.replaceChildren(...newBody.childNodes);
        await tick();

        const close = current.querySelector('.bip-toast .bip-toast__close');
        expect(current.textContent).toContain('Language: English');
        expect(close.getAttribute('aria-label')).toBe('Close');
    });

    it('un toast reçu pendant que Turbo déplace le conteneur s\'affiche une fois le conteneur revenu', async () => {
        document.body.innerHTML = toaster({});
        await tick();
        const current = document.getElementById('bip-toaster');

        const newBody = document.createElement('body');
        newBody.innerHTML = toaster({});
        document.dispatchEvent(new CustomEvent('turbo:before-render', { detail: { newBody } }));
        newBody.querySelector('#bip-toaster').replaceWith(current); // conteneur hors du document
        window.dispatchEvent(new CustomEvent('bip:toast', { detail: { title: 'Bienvenue, paul' } }));
        expect(current.querySelectorAll('.bip-toast')).toHaveLength(0);

        document.body.replaceChildren(...newBody.childNodes);
        await tick();
        expect(current.querySelectorAll('.bip-toast')).toHaveLength(1);
        expect(current.textContent).toContain('Bienvenue, paul');
    });

    it('retire les toasts de l\'utilisateur précédent, et garde ceux de la nouvelle page', async () => {
        const alice = toaster({ mercure: { hub: '/hub', topic: 'bip/toasts/alice' } });
        const titles = () => document.getElementById('bip-toaster').bipToaster.toasts.map((t) => t.data.title);
        const bye = '<template data-bip-payload=\'[{"type":"info","title":"À bientôt"}]\'></template>';

        for (const next of [{ mercure: false }, { mercure: { hub: '/hub', topic: 'bip/toasts/bob' } }]) {
            document.body.innerHTML = alice;
            await tick();
            toast({ title: 'Résultat privé', duration: null });

            await turboRender(alice);
            expect(titles()).toEqual(['Résultat privé']); // même utilisateur : le toast reste

            await turboRender(toaster(next) + bye);
            expect(titles()).toEqual(['À bientôt']);
        }
    });

    it('garde les toasts d\'un visiteur qui se connecte', async () => {
        document.body.innerHTML = toaster({ mercure: false });
        await tick();
        toast({ title: 'Bienvenue', duration: null });

        await turboRender(toaster({ mercure: { hub: '/hub', topic: 'bip/toasts/alice' } }));
        expect(document.getElementById('bip-toaster').bipToaster.toasts).toHaveLength(1);
    });

    it('ferme l\'abonnement Mercure si la nouvelle page n\'a pas de conteneur', async () => {
        document.body.innerHTML = toaster({ mercure: { hub: '/hub', topic: 'bip/toasts/alice' } });
        await tick();
        expect(FakeEventSource.instances).toHaveLength(1);

        await turboRender('<main>Page sans toasts</main>');
        expect(FakeEventSource.instances[0].closed).toBe(true);
    });
});

describe('confirm_controller', () => {
    it('bloque l\'envoi du formulaire tant qu\'on n\'a pas confirmé', async () => {
        document.body.innerHTML = `
            <form data-controller="imamx95--bip--confirm" data-imamx95--bip--confirm-title-value="Supprimer ?">
                <button type="submit">Supprimer</button>
            </form>`;
        await tick();
        const form = document.querySelector('form');
        const submitted = vi.fn((e) => e.preventDefault());
        form.addEventListener('submit', submitted);

        form.querySelector('button').click();
        await tick();
        expect(submitted).not.toHaveBeenCalled();

        document.querySelector('[data-bip-dismiss="confirm"].bip-button').click();
        await tick();
        expect(submitted).toHaveBeenCalledOnce();
    });
});

describe('data-bip-confirm', () => {
    it('est actif dès que {{ bip_toaster() }} est sur la page, sans Turbo', async () => {
        document.body.innerHTML = `
            <section id="bip-toaster" data-controller="imamx95--bip--toaster"
                data-imamx95--bip--toaster-options-value='{"turboConfirm":false}'></section>
            <form data-bip-confirm="Supprimer ?"><button>Supprimer</button></form>`;
        await tick();
        const form = document.querySelector('form');
        const submitted = vi.fn((e) => e.preventDefault());
        form.addEventListener('submit', submitted);

        form.querySelector('button').click();
        await tick();
        expect(submitted).not.toHaveBeenCalled();

        document.querySelector('[data-bip-dismiss="confirm"].bip-button').click();
        await tick();
        expect(submitted).toHaveBeenCalledOnce();
    });
});

describe('dialog_controller', () => {
    it('s\'ouvre depuis un bouton data-bip-open', async () => {
        document.body.innerHTML = `
            <button type="button" data-bip-open="contact">Ouvrir</button>
            <dialog id="contact" class="bip-dialog" data-controller="imamx95--bip--dialog">
                <div class="bip-dialog__scrim" data-bip-dismiss></div>
                <div class="bip-dialog__panel">Contenu</div>
            </dialog>`;
        await tick();
        document.querySelector('[data-bip-open]').click();
        expect(document.getElementById('contact').open).toBe(true);
    });

    it('s\'ouvre au chargement avec open-value', async () => {
        document.body.innerHTML = `
            <dialog id="x" class="bip-dialog" data-controller="imamx95--bip--dialog" data-imamx95--bip--dialog-open-value="true">
                <div class="bip-dialog__panel">Erreurs</div>
            </dialog>`;
        await tick();
        expect(document.getElementById('x').open).toBe(true);
    });
});
