import { afterEach, beforeEach, describe, expect, it } from 'vitest';
import { Application } from '@hotwired/stimulus';
import ConfirmController from '../src/controllers/confirm_controller.js';
import ToasterController from '../src/controllers/toaster_controller.js';
import { confirm } from '../src/dialog.js';
import { DEFAULT_LABELS, label, setLabels } from '../src/labels.js';
import { Toaster } from '../src/toaster.js';
import { resetForTests } from '../src/index.js';

const tick = () => new Promise((r) => setTimeout(r, 0));

afterEach(() => resetForTests());

describe('libellés', () => {
    it('sont en anglais par défaut', () => {
        expect(label('close')).toBe('Close');
        expect(label('cancel')).toBe(DEFAULT_LABELS.cancel);
    });

    it('setLabels() remplace seulement les libellés connus et non vides', () => {
        setLabels({ close: 'Fermer', cancel: '', inconnu: 'x' });
        expect(label('close')).toBe('Fermer');
        expect(label('cancel')).toBe('Cancel');
        expect(label('inconnu')).toBeUndefined();
    });

    it('le Toaster applique labels.close au bouton de fermeture', () => {
        const root = document.createElement('section');
        document.body.append(root);
        new Toaster(root, { labels: { close: 'Schließen' } }).show({ title: 'Gespeichert' });
        expect(root.querySelector('.bip-toast__close').getAttribute('aria-label')).toBe('Schließen');
    });

    it('confirm() utilise les libellés courants par défaut', async () => {
        setLabels({ confirm: 'Confirmer', cancel: 'Annuler' });
        const result = confirm({ title: 'Valider ?' });
        const buttons = [...document.querySelectorAll('.bip-dialog__footer button')].map((b) => b.textContent);
        expect(buttons).toEqual(['Annuler', 'Confirmer']);
        document.querySelector('[data-bip-dismiss="cancel"]').click();
        expect(await result).toBe(false);
    });
});

describe('libellés fournis par {{ bip_toaster() }}', () => {
    let app;
    beforeEach(() => {
        app = Application.start();
        app.register('imamx95--bip--toaster', ToasterController);
        app.register('imamx95--bip--confirm', ConfirmController);
    });
    afterEach(() => app.stop());

    it('le contrôleur confirm prend les libellés traduits quand aucune valeur n\'est donnée', async () => {
        document.body.innerHTML = `
            <section id="bip-toaster" data-controller="imamx95--bip--toaster"
                data-imamx95--bip--toaster-options-value='{"position":"bottom-right","turboConfirm":false,"labels":{"confirm":"Confirmer","cancel":"Annuler","confirmTitle":"Confirmer ?"}}'></section>
            <form data-controller="imamx95--bip--confirm"><button type="submit">Supprimer</button></form>`;
        await tick();

        document.querySelector('form button').click();
        await tick();

        const dialog = document.querySelector('dialog.bip-dialog');
        expect(dialog.querySelector('.bip-dialog__title').textContent).toBe('Confirmer ?');
        const buttons = [...dialog.querySelectorAll('.bip-dialog__footer button')].map((b) => b.textContent);
        expect(buttons).toEqual(['Annuler', 'Confirmer']);
        dialog.querySelector('[data-bip-dismiss="cancel"]').click();
    });
});
