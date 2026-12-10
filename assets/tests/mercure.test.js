import { afterEach, beforeEach, describe, expect, it } from 'vitest';
import { syncMercure } from '../src/mercure.js';

class FakeEventSource {
    static instances = [];
    constructor(url, init) {
        this.url = url;
        this.init = init;
        this.closed = false;
        this.listeners = {};
        FakeEventSource.instances.push(this);
    }
    addEventListener(type, fn) { this.listeners[type] = fn; }
    close() { this.closed = true; }
    emit(data) { this.listeners.message({ data }); }
}

let shown;
const show = (data) => shown.push(data);
let original;

beforeEach(() => {
    shown = [];
    FakeEventSource.instances = [];
    original = globalThis.EventSource;
    globalThis.EventSource = FakeEventSource;
});
afterEach(() => { globalThis.EventSource = original; });

describe('abonnement Mercure', () => {
    it('s\'abonne au topic privé avec les cookies et affiche les toasts reçus', () => {
        const el = document.createElement('section');
        syncMercure(el, { hub: 'https://hub.example.com/.well-known/mercure', topic: 'bip/toasts/imam%40exemple.fr' }, show);

        const [source] = FakeEventSource.instances;
        expect(source.url).toBe('https://hub.example.com/.well-known/mercure?topic=bip%2Ftoasts%2Fimam%2540exemple.fr');
        expect(source.init).toEqual({ withCredentials: true });

        source.emit(JSON.stringify([{ type: 'success', title: 'Export prêt' }, { title: 'Deux' }]));
        expect(shown).toEqual([{ type: 'success', title: 'Export prêt' }, { title: 'Deux' }]);
    });

    it('garde la connexion tant que le topic ne change pas (navigation Turbo)', () => {
        const el = document.createElement('section');
        const config = { hub: '/.well-known/mercure', topic: 'bip/toasts/a' };
        syncMercure(el, config, show);
        syncMercure(el, { ...config }, show);
        expect(FakeEventSource.instances).toHaveLength(1);

        syncMercure(el, { ...config, topic: 'bip/toasts/b' }, show);
        expect(FakeEventSource.instances).toHaveLength(2);
        expect(FakeEventSource.instances[0].closed).toBe(true);
    });

    it('ferme la connexion à la déconnexion de l\'utilisateur', () => {
        const el = document.createElement('section');
        syncMercure(el, { hub: '/hub', topic: 't' }, show);
        syncMercure(el, false, show);
        expect(FakeEventSource.instances[0].closed).toBe(true);
        expect(el.bipMercure).toBeUndefined();
    });

    it('ignore un message invalide', () => {
        const el = document.createElement('section');
        syncMercure(el, { hub: '/hub', topic: 't' }, show);
        const error = console.error;
        console.error = () => {};
        FakeEventSource.instances[0].emit('pas du JSON');
        console.error = error;
        expect(shown).toEqual([]);
    });
});
