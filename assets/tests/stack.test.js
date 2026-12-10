import { afterEach, describe, expect, it, vi } from 'vitest';
import { Toaster } from '../src/toaster.js';

const setup = (options = {}) => {
    const root = document.createElement('section');
    document.body.append(root);
    return { root, toaster: new Toaster(root, { stack: 'collapsed', ...options }) };
};
const toasts = (root) => [...root.querySelectorAll('.bip-toast')];
const byTitle = (root, title) => toasts(root).find((el) => el.textContent.includes(title));
const scaleOf = (el) => Number(/scale\(([^)]+)\)/.exec(el.style.transform)[1]);

afterEach(() => vi.useRealTimers());

describe('pile repliée (stack: collapsed)', () => {
    it('en mode expanded (défaut), rien ne change', () => {
        const root = document.createElement('section');
        document.body.append(root);
        const toaster = new Toaster(root);
        ['A', 'B'].forEach((title) => toaster.show({ title }));

        expect(root.classList.contains('bip-toaster--collapsible')).toBe(false);
        root.dispatchEvent(new MouseEvent('mouseenter'));
        expect(root.classList.contains('bip-toaster--expanded')).toBe(false);
        expect(toasts(root).map(scaleOf)).toEqual([1, 1]);
    });

    it('replie : le plus récent devant, les autres réduits derrière, au-delà de 3 masqués', () => {
        const { root, toaster } = setup();
        ['A', 'B', 'C', 'D'].forEach((title) => toaster.show({ title }));

        expect(root.classList.contains('bip-toaster--collapsible')).toBe(true);
        expect(scaleOf(byTitle(root, 'D'))).toBe(1);
        expect(scaleOf(byTitle(root, 'C'))).toBeCloseTo(0.95);
        expect(byTitle(root, 'D').style.zIndex).toBe('4');
        expect(byTitle(root, 'A').style.zIndex).toBe('1');
        expect(byTitle(root, 'A').style.opacity).toBe('0');
        expect(byTitle(root, 'A').inert).toBe(true);
        expect(byTitle(root, 'B').inert).toBe(false);
    });

    it('se déplie au survol et se replie en sortant', () => {
        const { root, toaster } = setup();
        ['A', 'B', 'C', 'D'].forEach((title) => toaster.show({ title }));

        root.dispatchEvent(new MouseEvent('mouseenter'));
        expect(root.classList.contains('bip-toaster--expanded')).toBe(true);
        expect(toasts(root).map(scaleOf)).toEqual([1, 1, 1, 1]);
        expect(byTitle(root, 'A').inert).toBe(false);
        expect(byTitle(root, 'A').style.opacity).toBe('1');

        root.dispatchEvent(new MouseEvent('mouseleave'));
        expect(root.classList.contains('bip-toaster--expanded')).toBe(false);
        expect(scaleOf(byTitle(root, 'C'))).toBeCloseTo(0.95);
    });

    it('se déplie quand le focus clavier entre, se replie quand il sort', () => {
        const { root, toaster } = setup();
        toaster.show({ title: 'A' });
        const outside = document.createElement('button');
        document.body.append(outside);

        root.querySelector('.bip-toast__close').focus();
        expect(root.classList.contains('bip-toaster--expanded')).toBe(true);
        outside.focus();
        expect(root.classList.contains('bip-toaster--expanded')).toBe(false);
    });

    it('met toutes les minuteries en pause tant que la pile est dépliée', () => {
        vi.useFakeTimers();
        const { root, toaster } = setup({ durations: { info: 1000 } });
        toaster.show({ title: 'A' });
        toaster.show({ title: 'B' });

        root.dispatchEvent(new MouseEvent('mouseenter'));
        toaster.show({ title: 'C' }); // arrivé pendant le survol : en pause lui aussi
        // passer d'un toast à l'autre ne relance rien
        byTitle(root, 'A').dispatchEvent(new MouseEvent('mouseleave'));
        vi.advanceTimersByTime(5000);
        expect(toasts(root)).toHaveLength(3);

        root.dispatchEvent(new MouseEvent('mouseleave'));
        vi.advanceTimersByTime(1100);
        expect(toasts(root)).toHaveLength(0);
    });

    it('configure() peut changer de mode à la volée', () => {
        const { root, toaster } = setup();
        ['A', 'B'].forEach((title) => toaster.show({ title }));
        root.dispatchEvent(new MouseEvent('mouseenter'));

        toaster.configure({ stack: 'expanded' });
        expect(root.classList.contains('bip-toaster--collapsible')).toBe(false);
        expect(root.classList.contains('bip-toaster--expanded')).toBe(false);
        expect(toasts(root).map(scaleOf)).toEqual([1, 1]);
    });
});
