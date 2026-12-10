import { afterEach, describe, expect, it, vi } from 'vitest';
import { Toaster } from '../src/toaster.js';
import { resetForTests, setActiveToaster, toast } from '../src/index.js';

const setup = (options = {}) => {
    const root = document.createElement('section');
    document.body.append(root);
    const toaster = new Toaster(root, options);
    setActiveToaster(toaster);
    return { root, toaster };
};
const bar = (root) => root.querySelector('.bip-toast__progress');

afterEach(() => {
    vi.useRealTimers();
    resetForTests();
});

describe('barre de progression', () => {
    it('affiche une barre accessible quand progress est donné', () => {
        const { root } = setup();
        toast.loading('Import des articles…', { id: 'import', progress: 25 });

        const track = bar(root);
        expect(track.getAttribute('role')).toBe('progressbar');
        expect(track.getAttribute('aria-valuenow')).toBe('25');
        expect(track.getAttribute('aria-label')).toBe('Import des articles…');
        expect(track.firstElementChild.style.transform).toBe('scaleX(0.25)');
    });

    it("pas de barre sans progress", () => {
        const { root } = setup();
        toast.info('Info');
        expect(bar(root)).toBeNull();
    });

    it('toast.progress() avance la barre sans réafficher le toast', () => {
        const { root } = setup();
        toast.loading('Import', { id: 'import', progress: 0 });
        const track = bar(root);

        toast.progress('import', 60);
        expect(bar(root)).toBe(track); // même élément : pas de re-rendu
        expect(track.getAttribute('aria-valuenow')).toBe('60');
    });

    it('le même toast renvoyé avec une autre progression (Mercure, Turbo Stream) ne fait que bouger la barre', () => {
        const { root } = setup();
        toast({ id: 'import', type: 'loading', title: 'Import', progress: 10 });
        const track = bar(root);
        toast({ id: 'import', type: 'loading', title: 'Import', progress: 70 });

        expect(bar(root)).toBe(track);
        expect(track.getAttribute('aria-valuenow')).toBe('70');
    });

    it('borne la valeur entre 0 et 100 et accepte une chaîne numérique', () => {
        const { root } = setup();
        toast.loading('Import', { id: 'a', progress: '140' });
        expect(bar(root).getAttribute('aria-valuenow')).toBe('100');
        toast.progress('a', -5);
        expect(bar(root).getAttribute('aria-valuenow')).toBe('0');
    });

    it('ajoute la barre à un toast qui n\'en avait pas, et null la retire', () => {
        const { root } = setup();
        toast.loading('Préparation', { id: 'job' });
        toast.progress('job', 30);
        expect(bar(root).getAttribute('aria-valuenow')).toBe('30');

        toast.progress('job', null);
        expect(bar(root)).toBeNull();
    });

    it('le passage en succès retire la barre', () => {
        const { root } = setup();
        toast.loading('Import', { id: 'import', progress: 90 });
        toast.success('Import terminé', { id: 'import' });
        expect(bar(root)).toBeNull();
        expect(root.querySelector('.bip-toast--success')).not.toBeNull();
    });

    it('une mise à jour de progression ne relance pas la minuterie', () => {
        vi.useFakeTimers();
        const { root } = setup({ durations: { info: 1000 } });
        toast.info('Synchro', { id: 's', progress: 10 });
        vi.advanceTimersByTime(600);
        toast.progress('s', 50);
        vi.advanceTimersByTime(500);
        expect(root.querySelector('.bip-toast')).toBeNull();
    });

    it('ignore un id inconnu', () => {
        setup();
        expect(() => toast.progress('inconnu', 50)).not.toThrow();
    });
});
