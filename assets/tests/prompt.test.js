import { afterEach, describe, expect, it } from 'vitest';
import { prompt } from '../src/dialog.js';
import { resetLabels, setLabels } from '../src/labels.js';

const dialog = () => document.querySelector('dialog.bip-dialog');
const input = () => dialog().querySelector('.bip-field__input');
const submit = () => dialog().querySelector('form').requestSubmit();

afterEach(() => resetLabels());

describe('prompt()', () => {
    it('résout la valeur saisie et retire le dialogue', async () => {
        const result = prompt({ title: 'Renommer le dossier', label: 'Nom', value: 'Devis 2026' });

        expect(dialog().querySelector('.bip-dialog__title').textContent).toBe('Renommer le dossier');
        expect(dialog().querySelector('label').htmlFor).toBe(input().id);
        expect(input().value).toBe('Devis 2026');
        expect(document.activeElement).toBe(input());

        input().value = 'Devis 2027';
        submit();
        await expect(result).resolves.toBe('Devis 2027');
        expect(dialog()).toBeNull();
    });

    it('résout null quand on annule', async () => {
        const result = prompt({ title: 'Motif' });
        dialog().querySelector('[data-bip-dismiss="cancel"].bip-button').click();
        await expect(result).resolves.toBeNull();
    });

    it('sans label, le champ est nommé par le titre', () => {
        prompt({ title: 'Motif du refus' });
        expect(input().getAttribute('aria-labelledby')).toBe(dialog().getAttribute('aria-labelledby'));
    });

    it('required : refuse un champ vide avec un message traduit', async () => {
        setLabels({ required: 'Ce champ est obligatoire.' });
        const result = prompt({ title: 'Motif', required: true });

        input().value = '   ';
        submit();
        const error = dialog().querySelector('.bip-field__error');
        expect(dialog().open).toBe(true);
        expect(error.hidden).toBe(false);
        expect(error.textContent).toBe('Ce champ est obligatoire.');
        expect(input().getAttribute('aria-invalid')).toBe('true');
        expect(input().getAttribute('aria-describedby')).toBe(error.id);

        input().value = 'Rupture de stock';
        input().dispatchEvent(new Event('input'));
        expect(error.hidden).toBe(true);
        submit();
        await expect(result).resolves.toBe('Rupture de stock');
    });

    it('validate() : affiche le message renvoyé', async () => {
        const result = prompt({
            title: 'Quantité',
            type: 'number',
            validate: (v) => (Number(v) > 0 ? null : 'La quantité doit être positive.'),
        });
        expect(input().type).toBe('number');

        input().value = '0';
        submit();
        expect(dialog().querySelector('.bip-field__error').textContent).toBe('La quantité doit être positive.');

        input().value = '12';
        submit();
        await expect(result).resolves.toBe('12');
    });

    it('multiline : textarea, Ctrl+Entrée valide', async () => {
        const result = prompt({ title: 'Commentaire', multiline: true });
        expect(input().tagName).toBe('TEXTAREA');

        input().value = 'Ligne 1\nLigne 2';
        input().dispatchEvent(new KeyboardEvent('keydown', { key: 'Enter', ctrlKey: true, bubbles: true }));
        await expect(result).resolves.toBe('Ligne 1\nLigne 2');
    });

    it('échappe le contenu', () => {
        prompt({ title: '<img src=x>', label: '<b>Nom</b>', message: '<script>' });
        expect(dialog().querySelector('img, b, script')).toBeNull();
    });
});
