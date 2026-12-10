import { Spring } from './spring.js';
import { icon } from './icons.js';
import { label, setLabels } from './labels.js';

/**
 * @typedef {'success'|'error'|'warning'|'info'|'loading'} ToastType
 * @typedef {{label: string, url?: string, method?: 'GET'|'POST', token?: string, onClick?: () => void}} ToastAction
 * @typedef {{
 *   type?: ToastType,
 *   title: string,
 *   description?: string,
 *   id?: string,
 *   duration?: number|null,
 *   actions?: ToastAction[],
 * }} ToastData
 * @typedef {{
 *   position?: string,
 *   maxVisible?: number,
 *   durations?: Partial<Record<ToastType, number|null>>,
 *   gap?: number,
 *   spring?: {stiffness?: number, damping?: number},
 *   labels?: Partial<import('./labels.js').Labels>,
 * }} ToasterOptions
 */

export const TYPES = ['success', 'error', 'warning', 'info', 'loading'];

export const DEFAULT_OPTIONS = Object.freeze({
    position: 'bottom-right',
    maxVisible: 5,
    durations: { success: 4000, info: 4000, warning: 6000, error: 8000, loading: null },
    gap: 10,
    spring: {},
});

let uid = 0;

/**
 * Pile de toasts animés par ressorts, sans dépendance. Ne connaît ni Stimulus ni Symfony.
 */
export class Toaster {
    /**
     * @param {HTMLElement} root
     * @param {ToasterOptions} [options]
     */
    constructor(root, options = {}) {
        this.root = root;
        this.toasts = [];
        this.configure(options);
    }

    /** @param {ToasterOptions} options */
    configure(options) {
        this.options = {
            ...DEFAULT_OPTIONS,
            ...options,
            durations: { ...DEFAULT_OPTIONS.durations, ...(options.durations ?? {}) },
            spring: { ...DEFAULT_OPTIONS.spring, ...(options.spring ?? {}) },
        };
        setLabels(options.labels);
        this.root.dataset.position = this.options.position;
        this.root.classList.add('bip-toaster');
    }

    /**
     * Affiche un toast, ou transforme sur place celui qui a le même id.
     * @param {ToastData} data
     * @returns {string} l'id du toast
     */
    show(data) {
        const normalized = normalize(data);
        const existing = this.toasts.find((t) => t.id === normalized.id);

        if (existing) {
            this.morph(existing, normalized);
        } else {
            this.create(normalized);
        }

        return normalized.id;
    }

    /** @param {string} id */
    dismiss(id) {
        const toast = this.toasts.find((t) => t.id === id);
        if (toast) {
            this.remove(toast);
        }
    }

    clear() {
        [...this.toasts].forEach((t) => this.remove(t));
    }

    // --- interne ---------------------------------------------------------

    create(data) {
        const el = document.createElement('div');
        const toast = { id: data.id, el, data, timer: null, remaining: 0, startedAt: 0, leaving: false };
        const spring = this.options.spring;

        this.render(toast, data);
        this.root.append(el);

        toast.y = new Spring(0, () => this.paint(toast), spring);
        toast.appear = new Spring(0, () => this.paint(toast), spring);
        toast.width = new Spring(el.offsetWidth, (v) => { el.style.width = `${v}px`; }, spring);
        toast.height = new Spring(el.offsetHeight, (v) => { el.style.height = `${v}px`; }, spring);

        el.addEventListener('mouseenter', () => this.pause(toast));
        el.addEventListener('mouseleave', () => this.resume(toast));
        el.addEventListener('focusin', () => this.pause(toast));
        el.addEventListener('focusout', () => this.resume(toast));

        this.toasts.unshift(toast);
        this.paint(toast);
        toast.appear.set(1);
        this.layout();
        this.schedule(toast);

        while (this.toasts.length > this.options.maxVisible) {
            this.remove(this.toasts[this.toasts.length - 1]);
        }
    }

    morph(toast, data) {
        const { el } = toast;

        // FLIP : taille finale mesurée sans contrainte, puis animation depuis la taille actuelle
        el.style.width = '';
        el.style.height = '';
        this.render(toast, data);
        el.classList.add('bip-toast--swapping');
        const width = el.offsetWidth;
        const height = el.offsetHeight;
        el.style.width = `${toast.width.value}px`;
        el.style.height = `${toast.height.value}px`;
        requestAnimationFrame(() => el.classList.remove('bip-toast--swapping'));

        toast.width.set(width);
        toast.height.set(height);
        this.layout();
        this.schedule(toast);
    }

    remove(toast) {
        if (toast.leaving) return;
        toast.leaving = true;
        clearTimeout(toast.timer);
        this.toasts = this.toasts.filter((t) => t !== toast);
        this.layout();

        toast.appear.onRest = (value) => {
            if (value !== 0) return;
            [toast.y, toast.width, toast.height].forEach((s) => s.stop());
            toast.el.remove();
        };
        toast.appear.set(0);
    }

    render(toast, data) {
        const { el } = toast;
        toast.data = data;

        el.className = `bip-toast bip-toast--${data.type}`;
        el.setAttribute('role', data.type === 'error' ? 'alert' : 'status');
        el.dataset.id = data.id;
        el.replaceChildren();

        const badge = document.createElement('span');
        badge.className = 'bip-toast__icon';
        badge.append(icon(data.type));

        const body = document.createElement('div');
        body.className = 'bip-toast__body';

        const title = document.createElement('p');
        title.className = 'bip-toast__title';
        title.textContent = data.title;
        body.append(title);

        if (data.description) {
            const description = document.createElement('p');
            description.className = 'bip-toast__description';
            description.textContent = data.description;
            body.append(description);
        }

        if (data.actions.length > 0) {
            const actions = document.createElement('div');
            actions.className = 'bip-toast__actions';
            data.actions.forEach((action, index) => actions.append(this.renderAction(toast, action, index)));
            body.append(actions);
        }

        const close = document.createElement('button');
        close.type = 'button';
        close.className = 'bip-toast__close';
        close.setAttribute('aria-label', label('close'));
        close.append(icon('close'));
        close.addEventListener('click', () => this.remove(toast));

        el.append(badge, body, close);
    }

    renderAction(toast, action, index) {
        const primary = index === 0 ? ' bip-toast__action--primary' : '';

        if (action.url && isSafeUrl(action.url) && String(action.method).toUpperCase() === 'POST') {
            return this.renderPostAction(toast, action, primary);
        }

        if (action.url && isSafeUrl(action.url)) {
            const link = document.createElement('a');
            link.className = `bip-toast__action${primary}`;
            link.href = action.url;
            link.textContent = action.label;
            link.addEventListener('click', () => this.remove(toast));
            return link;
        }

        const button = document.createElement('button');
        button.type = 'button';
        button.className = `bip-toast__action${primary}`;
        button.textContent = action.label;
        button.addEventListener('click', () => {
            action.onClick?.();
            this.remove(toast);
        });
        return button;
    }

    /**
     * Action POST : petit formulaire (Turbo l'intercepte s'il est présent), jeton CSRF dans _token.
     */
    renderPostAction(toast, action, primary) {
        const form = document.createElement('form');
        form.method = 'post';
        form.action = action.url;
        form.className = 'bip-toast__action-form';

        if (action.token) {
            const token = document.createElement('input');
            token.type = 'hidden';
            token.name = '_token';
            token.value = action.token;
            form.append(token);
        }

        const button = document.createElement('button');
        button.type = 'submit';
        button.className = `bip-toast__action${primary}`;
        button.textContent = action.label;
        form.append(button);

        form.addEventListener('submit', (event) => {
            if (button.disabled) {
                event.preventDefault(); // double clic : un seul envoi
                return;
            }
            // Après l'envoi : retirer le formulaire pendant l'événement annulerait l'envoi natif
            setTimeout(() => {
                button.disabled = true;
                this.remove(toast);
            }, 0);
        });

        return form;
    }

    layout() {
        let offset = 0;
        for (const toast of this.toasts) {
            toast.y.set(offset);
            offset += toast.height.target + this.options.gap;
        }
    }

    paint(toast) {
        const fromTop = this.options.position.startsWith('top');
        const direction = fromTop ? 1 : -1;
        const appear = toast.appear.value;
        const y = direction * toast.y.value - direction * (1 - appear) * 28;

        toast.el.style.transform = `translateY(${y}px) scale(${0.9 + 0.1 * appear})`;
        toast.el.style.opacity = String(Math.max(0, Math.min(1, appear)));
    }

    duration(toast) {
        const { duration, type } = toast.data;
        return duration === undefined ? this.options.durations[type] ?? null : duration;
    }

    schedule(toast) {
        clearTimeout(toast.timer);
        toast.timer = null;
        const duration = this.duration(toast);
        if (duration === null) return;

        toast.remaining = duration;
        toast.startedAt = Date.now();
        toast.timer = setTimeout(() => this.remove(toast), duration);
    }

    pause(toast) {
        if (toast.timer === null) return;
        clearTimeout(toast.timer);
        toast.timer = null;
        toast.remaining -= Date.now() - toast.startedAt;
        toast.paused = true;
    }

    resume(toast) {
        if (!toast.paused || toast.leaving) return;
        toast.paused = false;
        toast.startedAt = Date.now();
        toast.timer = setTimeout(() => this.remove(toast), Math.max(1000, toast.remaining));
    }
}

/** @param {ToastData} data */
export function normalize(data) {
    if (!data || typeof data.title !== 'string' || data.title.trim() === '') {
        throw new TypeError('Bip : un toast a besoin d\'un titre (title).');
    }

    return {
        type: TYPES.includes(data.type) ? data.type : 'info',
        title: data.title,
        description: typeof data.description === 'string' ? data.description : '',
        id: data.id ? String(data.id) : `bip-${++uid}`,
        duration: data.duration,
        actions: Array.isArray(data.actions) ? data.actions.filter((a) => a && typeof a.label === 'string') : [],
    };
}

function isSafeUrl(url) {
    return !/^\s*(javascript|data|vbscript):/i.test(String(url));
}
