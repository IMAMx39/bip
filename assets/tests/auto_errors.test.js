import { afterEach, beforeEach, describe, expect, it } from 'vitest';
import { Toaster } from '../src/toaster.js';
import { resetForTests, setActiveToaster, toast } from '../src/index.js';
import { installAutoErrors } from '../src/auto_errors.js';

const toasts = () => [...document.querySelectorAll('.bip-toast')].map((el) => ({
    type: [...el.classList].find((c) => c.startsWith('bip-toast--'))?.slice(11),
    title: el.querySelector('.bip-toast__title').textContent,
}));

const respond = (target, status) => target.dispatchEvent(new CustomEvent('turbo:before-fetch-response', {
    bubbles: true, cancelable: true, detail: { fetchResponse: { statusCode: status } },
}));

const ALL = { serverError: true, network: true, forbidden: true, sessionExpired: true, offline: true, loginUrl: '/login' };

let form;
beforeEach(() => {
    const root = document.createElement('section');
    document.body.append(root);
    setActiveToaster(new Toaster(root));
    form = document.createElement('form');
    document.body.append(form);
});
afterEach(() => resetForTests());

describe('toasts d\'erreur automatiques', () => {
    it('erreur 500 sur un formulaire Turbo', () => {
        installAutoErrors(ALL, toast);
        respond(form, 500);
        expect(toasts()).toEqual([{ type: 'error', title: 'Something went wrong. Please try again.' }]);
    });

    it('erreur dans une turbo-frame', () => {
        installAutoErrors(ALL, toast);
        const frame = document.createElement('turbo-frame');
        document.body.append(frame);
        respond(frame, 503);
        expect(toasts()).toHaveLength(1);
    });

    it('ignore les navigations de page et les préchargements de liens', () => {
        installAutoErrors(ALL, toast);
        respond(document.documentElement, 500);
        const link = document.createElement('a');
        document.body.append(link);
        respond(link, 500);
        expect(toasts()).toEqual([]);
    });

    it('ignore les réponses réussies et les erreurs de validation (422)', () => {
        installAutoErrors(ALL, toast);
        respond(form, 200);
        respond(form, 422);
        expect(toasts()).toEqual([]);
    });

    it('401 : session expirée avec un bouton pour se reconnecter', () => {
        installAutoErrors(ALL, toast);
        respond(form, 401);
        expect(toasts()).toEqual([{ type: 'warning', title: 'Your session has expired.' }]);
        expect(document.querySelector('.bip-toast__action').getAttribute('href')).toBe('/login');
    });

    it('403 : action non autorisée', () => {
        installAutoErrors(ALL, toast);
        respond(form, 403);
        expect(toasts()[0].title).toBe('You are not allowed to do this.');
    });

    it('erreur réseau', () => {
        installAutoErrors(ALL, toast);
        form.dispatchEvent(new CustomEvent('turbo:fetch-request-error', { bubbles: true, detail: { error: new TypeError('Failed to fetch') } }));
        expect(toasts()).toEqual([{ type: 'error', title: 'Unable to reach the server.' }]);
    });

    it('hors ligne puis en ligne : le même toast se transforme', () => {
        installAutoErrors(ALL, toast);
        window.dispatchEvent(new Event('offline'));
        expect(toasts()).toEqual([{ type: 'warning', title: 'You are offline.' }]);
        window.dispatchEvent(new Event('online'));
        expect(toasts()).toEqual([{ type: 'success', title: 'Back online.' }]);
    });

    it('chaque cas se désactive', () => {
        installAutoErrors({ ...ALL, serverError: false, offline: false }, toast);
        respond(form, 500);
        window.dispatchEvent(new Event('offline'));
        expect(toasts()).toEqual([]);
    });

    it('rien n\'est installé avec autoErrors: false', () => {
        installAutoErrors(false, toast);
        respond(form, 500);
        expect(toasts()).toEqual([]);
    });
});
