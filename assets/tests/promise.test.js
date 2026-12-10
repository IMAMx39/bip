import { afterEach, beforeEach, describe, expect, it } from 'vitest';
import { Toaster } from '../src/toaster.js';
import { resetForTests, setActiveToaster, toast } from '../src/index.js';

const flush = () => new Promise((r) => setTimeout(r, 0));
const toasts = () => [...document.querySelectorAll('.bip-toast')].map((el) => ({
    type: [...el.classList].find((c) => c.startsWith('bip-toast--'))?.slice(11),
    title: el.querySelector('.bip-toast__title').textContent,
    description: el.querySelector('.bip-toast__description')?.textContent,
}));

beforeEach(() => {
    const root = document.createElement('section');
    document.body.append(root);
    setActiveToaster(new Toaster(root));
});
afterEach(() => resetForTests());

describe('toast.promise()', () => {
    it('affiche le chargement puis le transforme en succès sur le même toast', async () => {
        let resolve;
        const pending = new Promise((r) => { resolve = r; });

        const returned = toast.promise(pending, { loading: 'Export en cours…', success: 'Export prêt' });
        expect(toasts()).toEqual([{ type: 'loading', title: 'Export en cours…', description: undefined }]);

        resolve(42);
        expect(await returned).toBe(42);
        await flush();
        expect(toasts()).toEqual([{ type: 'success', title: 'Export prêt', description: undefined }]);
    });

    it('transforme en erreur si la promesse est rejetée, sans avaler l\'erreur', async () => {
        const failing = Promise.reject(new Error('Terminal injoignable'));

        const returned = toast.promise(failing, {
            loading: 'Synchronisation…',
            success: 'Synchronisé',
            error: (e) => ({ title: 'Synchronisation échouée', description: e.message }),
        });

        await expect(returned).rejects.toThrow('Terminal injoignable');
        await flush();
        expect(toasts()).toEqual([{ type: 'error', title: 'Synchronisation échouée', description: 'Terminal injoignable' }]);
    });

    it('le message de succès peut utiliser le résultat et ajouter des actions', async () => {
        await toast.promise(Promise.resolve({ url: '/exports/7.csv' }), {
            loading: 'Export…',
            success: ({ url }) => ({ title: 'Export prêt', actions: [{ label: 'Télécharger', url }] }),
        });
        await flush();
        expect(document.querySelector('.bip-toast__action').getAttribute('href')).toBe('/exports/7.csv');
    });

    it('accepte une fonction qui renvoie la promesse', async () => {
        expect(await toast.promise(() => Promise.resolve('ok'), { loading: 'X', success: 'Y' })).toBe('ok');
    });

    it('sans message de succès, le toast de chargement se ferme', async () => {
        await toast.promise(Promise.resolve(), { loading: 'Enregistrement…' });
        await flush();
        expect(toasts()).toEqual([]);
    });

    it('une Response fetch() non 2xx compte comme une erreur', async () => {
        const response = new Response('', { status: 500 });
        const returned = await toast.promise(Promise.resolve(response), { loading: 'Envoi…', success: 'Envoyé', error: 'Échec' });

        expect(returned).toBe(response); // la promesse d'origine reste résolue
        await flush();
        expect(toasts()[0]).toMatchObject({ type: 'error', title: 'Échec' });
    });

    it('httpErrors: false garde le succès pour une Response non 2xx', async () => {
        await toast.promise(Promise.resolve(new Response('', { status: 404 })), {
            loading: 'Envoi…', success: 'Terminé', error: 'Échec', httpErrors: false,
        });
        await flush();
        expect(toasts()[0]).toMatchObject({ type: 'success', title: 'Terminé' });
    });

    it('respecte un id fourni', async () => {
        toast.promise(Promise.resolve(), { id: 'pdf-42', loading: 'PDF…', success: 'PDF prêt' });
        expect(document.querySelector('.bip-toast').dataset.id).toBe('pdf-42');
    });
});
