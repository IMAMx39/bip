/**
 * Damped spring (mass / stiffness / damping), integrated with a fixed step.
 *
 * Changing the target during the animation keeps the current velocity:
 * an interrupted animation keeps its momentum instead of starting again from zero.
 */

export const DEFAULT_SPRING = Object.freeze({ stiffness: 380, damping: 30, mass: 1 });

const STEP = 1 / 240;
const MAX_FRAME = 0.064;
const REST_VELOCITY = 0.01;
const REST_DISTANCE = 0.01;

export function prefersReducedMotion() {
    return typeof window !== 'undefined'
        && typeof window.matchMedia === 'function'
        && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
}

export class Spring {
    /**
     * @param {number} value
     * @param {(value: number) => void} onUpdate
     * @param {{stiffness?: number, damping?: number, mass?: number}} [config]
     */
    constructor(value, onUpdate, config = {}) {
        this.value = value;
        this.target = value;
        this.velocity = 0;
        this.config = { ...DEFAULT_SPRING, ...config };
        this.onUpdate = onUpdate;
        /** @type {((value: number) => void) | null} */
        this.onRest = null;
        this.frame = null;
        this.lastTime = 0;
        this.tick = this.tick.bind(this);
    }

    get isAnimating() {
        return this.frame !== null;
    }

    /** @param {number} target */
    set(target) {
        this.target = target;

        if (prefersReducedMotion()) {
            this.stop();
            this.jump(target);
            return;
        }

        if (this.frame === null) {
            this.lastTime = performance.now();
            this.frame = requestAnimationFrame(this.tick);
        }
    }

    /** Sets the value immediately, without animation. */
    jump(value) {
        this.value = value;
        this.target = value;
        this.velocity = 0;
        this.onUpdate(value);
        this.onRest?.(value);
    }

    /**
     * Advances the simulation by dt seconds. Returns true when the spring is at rest.
     * Exposed for tests.
     */
    step(dt) {
        const { stiffness, damping, mass } = this.config;
        const steps = Math.max(1, Math.ceil(dt / STEP));
        const h = dt / steps;

        for (let i = 0; i < steps; i++) {
            const force = -stiffness * (this.value - this.target) - damping * this.velocity;
            this.velocity += (force / mass) * h;
            this.value += this.velocity * h;
        }

        return Math.abs(this.velocity) < REST_VELOCITY && Math.abs(this.value - this.target) < REST_DISTANCE;
    }

    tick(now) {
        const dt = Math.min((now - this.lastTime) / 1000, MAX_FRAME);
        this.lastTime = now;
        const atRest = this.step(dt);
        this.onUpdate(this.value);

        if (atRest) {
            this.frame = null;
            this.jump(this.target);
            return;
        }

        this.frame = requestAnimationFrame(this.tick);
    }

    stop() {
        if (this.frame !== null) {
            cancelAnimationFrame(this.frame);
        }
        this.frame = null;
    }
}
