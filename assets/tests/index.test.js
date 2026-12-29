import { afterEach, describe, expect, it } from 'vitest';
import { Toaster } from '../src/toaster.js';
import { resetForTests, setActiveToaster, toast, watchPayloads } from '../src/index.js';

const titles = () => [...document.querySelectorAll('.bip-toast__title')].map((el) => el.textContent);

afterEach(() => resetForTests());

describe('API publique', () => {
    it('met en attente les toasts envoyés avant le toaster', () => {
        expect(toast.success('Avant')).toBeNull();
        const root = document.createElement('section');
        document.body.append(root);
        setActiveToaster(new Toaster(root));
        expect(titles()).toEqual(['Avant']);
    });

    it('lit les payloads rendus par Twig puis ceux ajoutés plus tard (Turbo)', async () => {
        const root = document.createElement('section');
        document.body.append(root);
        setActiveToaster(new Toaster(root));

        const initial = document.createElement('template');
        initial.setAttribute('data-bip-payload', JSON.stringify([{ type: 'success', title: 'Rendu serveur' }]));
        document.body.append(initial);
        watchPayloads();
        expect(titles()).toEqual(['Rendu serveur']);
        expect(document.querySelector('template[data-bip-payload]')).toBeNull();

        const streamed = document.createElement('template');
        streamed.setAttribute('data-bip-payload', JSON.stringify({ title: 'Turbo Stream' }));
        root.append(streamed);
        await new Promise((r) => setTimeout(r, 0)); // laisse passer le MutationObserver
        expect(titles()).toContain('Turbo Stream');
    });

    it('lit les toasts de la page reçue par un Turbo Frame, sauf ceux du cadre, déjà insérés par Turbo', async () => {
        document.body.innerHTML = '<section></section><turbo-frame id="form"></turbo-frame>';
        setActiveToaster(new Toaster(document.querySelector('section')));
        watchPayloads();
        const payload = (title) => `<template data-bip-payload='[{"title":"${title}"}]'></template>`;
        const render = async (responseHTML) => {
            document.getElementById('form').dispatchEvent(new CustomEvent('turbo:frame-render', { bubbles: true, detail: { fetchResponse: { responseHTML: Promise.resolve(responseHTML) } } }));
            await new Promise((r) => setTimeout(r, 0));
        };

        await render(`<body><turbo-frame id="form">${payload('Dans le cadre')}</turbo-frame>${payload('Enregistré')}</body>`);
        expect(titles()).toEqual(['Enregistré']);

        await render('<body>Sans toast</body>');
        await render(undefined); // réponse qui n'est pas en HTML
        expect(titles()).toEqual(['Enregistré']);
    });

    it('écoute l\'événement window bip:toast', () => {
        const root = document.createElement('section');
        document.body.append(root);
        setActiveToaster(new Toaster(root));
        watchPayloads();
        window.dispatchEvent(new CustomEvent('bip:toast', { detail: { title: 'Par événement' } }));
        expect(titles()).toEqual(['Par événement']);
    });
});
