import { describe, expect, it } from 'vitest';
import { Spring } from '../src/spring.js';

const settle = (spring, maxSeconds = 5) => {
    for (let t = 0; t < maxSeconds; t += 1 / 60) {
        if (spring.step(1 / 60)) return t;
    }
    return Infinity;
};

describe('Spring', () => {
    it('converge vers sa cible', () => {
        const spring = new Spring(0, () => {});
        spring.target = 100;
        const time = settle(spring);
        expect(time).toBeLessThan(2);
        expect(spring.value).toBeCloseTo(100, 1);
    });

    it('garde sa vitesse quand la cible change en cours d\'animation', () => {
        const spring = new Spring(0, () => {});
        spring.target = 100;
        for (let i = 0; i < 6; i++) spring.step(1 / 60);
        const velocity = spring.velocity;
        expect(velocity).toBeGreaterThan(0);

        spring.target = -100; // interruption
        expect(spring.velocity).toBe(velocity);

        // Comparé à un ressort parti du repos depuis la même position,
        // l'élan conservé le fait continuer dans son sens initial juste après l'interruption.
        const fromRest = new Spring(spring.value, () => {});
        fromRest.target = -100;
        const before = spring.value;
        spring.step(1 / 240);
        fromRest.step(1 / 240);
        expect(spring.value).toBeGreaterThan(before);
        expect(spring.value).toBeGreaterThan(fromRest.value);
    });

    it('rebondit plus avec un amortissement faible', () => {
        const overshoot = (damping) => {
            const s = new Spring(0, () => {}, { stiffness: 300, damping });
            s.target = 100;
            let max = 0;
            for (let i = 0; i < 120; i++) { s.step(1 / 60); max = Math.max(max, s.value); }
            return max - 100;
        };
        expect(overshoot(8)).toBeGreaterThan(overshoot(30));
    });

    it('saute directement à la cible si le mouvement est réduit', () => {
        globalThis.reducedMotion = true;
        const values = [];
        const spring = new Spring(0, (v) => values.push(v));
        let rested = null;
        spring.onRest = (v) => { rested = v; };
        spring.set(42);
        expect(values).toEqual([42]);
        expect(rested).toBe(42);
        expect(spring.isAnimating).toBe(false);
    });
});
