import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { Toaster } from '../src/toaster.js';
import { resetForTests, setActiveToaster, toast } from '../src/index.js';

class FakeAudioContext {
    static instances = [];
    constructor() {
        this.state = 'running';
        this.currentTime = 0;
        this.destination = {};
        this.oscillators = [];
        FakeAudioContext.instances.push(this);
    }
    createOscillator() {
        const osc = { type: '', frequency: { setValueAtTime: vi.fn() }, connect: (node) => node, start: vi.fn(), stop: vi.fn() };
        this.oscillators.push(osc);
        return osc;
    }
    createGain() {
        return { gain: { setValueAtTime: vi.fn(), exponentialRampToValueAtTime: vi.fn() }, connect: (node) => node };
    }
    resume() {
        this.state = 'running';
        return Promise.resolve();
    }
}

const setup = (feedback) => {
    const root = document.createElement('section');
    document.body.append(root);
    const toaster = new Toaster(root, { feedback });
    setActiveToaster(toaster);
    return toaster;
};
const oscillators = () => FakeAudioContext.instances.flatMap((c) => c.oscillators);

beforeEach(() => {
    FakeAudioContext.instances = [];
    window.AudioContext = FakeAudioContext;
    navigator.vibrate = vi.fn(() => true);
    vi.useFakeTimers();
});

afterEach(() => {
    vi.useRealTimers();
    resetForTests();
    delete window.AudioContext;
    delete navigator.vibrate;
});

describe('son et vibration', () => {
    it('désactivés par défaut', () => {
        setup(undefined);
        toast.error('Code-barres inconnu');
        expect(oscillators()).toHaveLength(0);
        expect(navigator.vibrate).not.toHaveBeenCalled();
    });

    it('un son et une vibration selon le type', () => {
        setup({ sound: true, vibrate: true });
        toast.error('Code-barres inconnu');

        expect(oscillators()).toHaveLength(2);
        expect(oscillators()[0].type).toBe('square');
        expect(navigator.vibrate).toHaveBeenCalledWith([90, 60, 90, 60, 90]);
    });

    it('seulement pour les types configurés ; info est muet par défaut', () => {
        setup({ sound: true, vibrate: true, types: ['error'] });
        toast.success('Colis validé');
        vi.advanceTimersByTime(200);
        toast.info('Info');
        expect(oscillators()).toHaveLength(0);
        expect(navigator.vibrate).not.toHaveBeenCalled();
    });

    it('le toast peut forcer ou couper le son', () => {
        setup({ sound: true });
        toast.success('Silencieux', { sound: false });
        expect(oscillators()).toHaveLength(0);

        vi.advanceTimersByTime(200);
        toast.info('Forcé', { sound: true, vibrate: true });
        expect(oscillators()).toHaveLength(1);
        expect(navigator.vibrate).toHaveBeenCalledWith([30]);
    });

    it('chargement : muet, puis le son du résultat', () => {
        setup({ sound: true });
        toast.loading('Validation…', { id: 'v' });
        expect(oscillators()).toHaveLength(0);

        toast.success('Colis validé', { id: 'v' });
        expect(oscillators()).toHaveLength(2);
    });

    it('une rafale ne fait qu\'un seul son', () => {
        setup({ sound: true, vibrate: true });
        ['A', 'B', 'C'].forEach((title) => toast.error(title));
        expect(oscillators()).toHaveLength(2);
        expect(navigator.vibrate).toHaveBeenCalledTimes(1);
    });

    it('pas de son pour une progression ni pour un toast identique renvoyé', () => {
        setup({ sound: true, types: ['warning'] });
        toast.warning('Import', { id: 'i', progress: 10 });
        vi.advanceTimersByTime(200);
        toast.progress('i', 50);
        toast.warning('Import', { id: 'i', progress: 70 });
        vi.advanceTimersByTime(200);
        toast.warning('Import', { id: 'i', progress: 70 });
        expect(oscillators()).toHaveLength(1);
    });

    it('toast.mute() coupe tout et s\'en souvient', () => {
        setup({ sound: true, vibrate: true });
        expect(toast.mute()).toBe(false);
        toast.mute(true);
        toast.error('Erreur');
        expect(oscillators()).toHaveLength(0);
        expect(navigator.vibrate).not.toHaveBeenCalled();
        expect(localStorage.getItem('bip-muted')).toBe('1');

        expect(toast.mute(false)).toBe(false);
        toast.error('Erreur 2');
        expect(oscillators()).toHaveLength(2);
    });

    /**
     * Contexte audio suspendu comme dans un navigateur : la reprise n'aboutit qu'après une
     * interaction avec la page (activated), et sinon reste en attente.
     */
    const suspendedAudio = (page) => class extends FakeAudioContext {
        constructor() { super(); this.state = 'suspended'; }
        resume() {
            if (page.activated) return super.resume();
            return new Promise((resolve) => { page.onActivate = () => { super.resume(); resolve(); }; });
        }
    };

    it('audio pas encore autorisé : muet, puis déverrouillé au premier clic', async () => {
        const page = { activated: false };
        window.AudioContext = suspendedAudio(page);
        setup({ sound: true });
        toast.error('Avant le clic');
        await Promise.resolve();
        expect(oscillators()).toHaveLength(0);

        page.activated = true;
        window.dispatchEvent(new Event('pointerdown'));
        await Promise.resolve();
        vi.advanceTimersByTime(200);
        toast.error('Après le clic');
        expect(oscillators()).toHaveLength(2);
    });

    it('son demandé par le toast alors que bip.feedback.sound est désactivé', async () => {
        const page = { activated: true }; // l'utilisateur a déjà cliqué dans la page
        window.AudioContext = suspendedAudio(page);
        setup({ sound: false });
        toast.error('Scan refusé', { sound: true });
        await Promise.resolve();
        await Promise.resolve();
        expect(oscillators()).toHaveLength(2);
    });

    it('un son qui n\'a pas pu partir à temps n\'est pas joué en retard', async () => {
        const page = { activated: false };
        window.AudioContext = suspendedAudio(page);
        setup({ sound: false });
        toast.error('Scan refusé', { sound: true });

        vi.advanceTimersByTime(5000);
        page.activated = true;
        page.onActivate();
        await Promise.resolve();
        await Promise.resolve();
        expect(oscillators()).toHaveLength(0);
    });

    it('fichier audio fourni pour un type', () => {
        const play = vi.fn(() => Promise.resolve());
        window.Audio = vi.fn(function (src) { this.src = src; this.play = play; });
        setup({ sound: true, sounds: { error: '/sons/erreur.mp3' } });
        toast.error('Code-barres inconnu');

        expect(window.Audio).toHaveBeenCalledWith('/sons/erreur.mp3');
        expect(play).toHaveBeenCalled();
        expect(oscillators()).toHaveLength(0);
    });

    it('configure() sans feedback garde les réglages', () => {
        const toaster = setup({ sound: true });
        toaster.configure({ position: 'top-left' });
        toast.error('Erreur');
        expect(oscillators()).toHaveLength(2);
    });
});
