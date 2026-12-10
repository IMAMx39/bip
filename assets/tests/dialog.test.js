import { describe, expect, it } from 'vitest';
import { AnimatedDialog, confirm } from '../src/dialog.js';

const dialogMarkup = () => {
    document.body.innerHTML = `
        <dialog class="bip-dialog" id="d">
            <div class="bip-dialog__scrim" data-bip-dismiss></div>
            <div class="bip-dialog__panel"><button type="button" data-bip-dismiss="ok">OK</button></div>
        </dialog>`;
    return document.getElementById('d');
};

describe('AnimatedDialog', () => {
    it('ouvre et ferme le dialogue', () => {
        const el = dialogMarkup();
        const dialog = new AnimatedDialog(el);
        dialog.open();
        expect(el.open).toBe(true);
        expect(el.querySelector('.bip-dialog__panel').style.opacity).toBe('1');

        el.querySelector('.bip-dialog__scrim').click();
        expect(el.open).toBe(false);
    });

    it('Échap déclenche la fermeture animée', () => {
        const el = dialogMarkup();
        const dialog = new AnimatedDialog(el);
        dialog.open();
        const cancel = new Event('cancel', { cancelable: true });
        el.dispatchEvent(cancel);
        expect(cancel.defaultPrevented).toBe(true);
        expect(el.open).toBe(false);
    });

    it('transmet la valeur de retour de data-bip-dismiss', () => {
        const el = dialogMarkup();
        const dialog = new AnimatedDialog(el);
        let detail = null;
        el.addEventListener('bip:dialog:close', (e) => { detail = e.detail; });
        dialog.open();
        el.querySelector('[data-bip-dismiss="ok"]').click();
        expect(detail).toEqual({ returnValue: 'ok' });
    });
});

describe('confirm()', () => {
    it('résout true quand on confirme, et retire le dialogue', async () => {
        const result = confirm({ title: 'Valider la facture ?', confirmLabel: 'Valider' });
        const dialog = document.querySelector('dialog.bip-dialog');
        expect(dialog.querySelector('.bip-dialog__title').textContent).toBe('Valider la facture ?');
        dialog.querySelector('[data-bip-dismiss="confirm"]').click();
        await expect(result).resolves.toBe(true);
        expect(document.querySelector('dialog')).toBeNull();
    });

    it('résout false quand on annule', async () => {
        const result = confirm({ title: 'Supprimer ?', danger: true });
        const dialog = document.querySelector('dialog.bip-dialog');
        expect(dialog.querySelector('.bip-button--danger')).not.toBeNull();
        dialog.querySelector('[data-bip-dismiss="cancel"].bip-button').click();
        await expect(result).resolves.toBe(false);
    });
});
