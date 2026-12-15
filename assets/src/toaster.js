import { Spring } from './spring.js';
import { icon } from './icons.js';
import { label, setLabels } from './labels.js';
import { configureFeedback, feedback } from './feedback.js';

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
 *   progress?: number|null,
 *   sound?: boolean,
 *   vibrate?: boolean,
 * }} ToastData
 * @typedef {{
 *   position?: string,
 *   maxVisible?: number,
 *   durations?: Partial<Record<ToastType, number|null>>,
 *   gap?: number,
 *   stack?: 'expanded'|'collapsed',
 *   spring?: {stiffness?: number, damping?: number},
 *   labels?: Partial<import('./labels.js').Labels>,
 *   feedback?: import('./feedback.js').FeedbackOptions,
 * }} ToasterOptions
 */

export const TYPES = ['success', 'error', 'warning', 'info', 'loading'];

export const DEFAULT_OPTIONS = Object.freeze({
    position: 'bottom-right',
    maxVisible: 5,
    durations: { success: 4000, info: 4000, warning: 6000, error: 8000, loading: null },
    gap: 10,
    stack: 'expanded',
    spring: {},
});

/** Collapsed stack: offset between two toasts, shrinking per rank, number of toasts peeking out. */
const PEEK = 14;
const SHRINK = 0.05;
const PEEKING = 3;
/** Maximum time (in frames) spent watching a container that left the page: about 2 s. */
const ROOT_WAIT_FRAMES = 120;

let uid = 0;

/**
 * Stack of spring-animated toasts, without dependencies. Knows nothing about Stimulus or Symfony.
 */
export class Toaster {
    /**
     * @param {HTMLElement} root
     * @param {ToasterOptions} [options]
     */
    constructor(root, options = {}) {
        this.root = root;
        this.toasts = [];
        /** @type {ToastData[]} toasts received while the container was out of the page */
        this.deferred = [];
        this.expanded = false;
        /** Tab in the background: the timers wait for the user to come back. */
        this.pageHidden = document.hidden === true;
        this.configure(options);

        // A toast that arrives in a hidden tab (Mercure, end of an export…) must not expire without being seen
        document.addEventListener('visibilitychange', () => {
            this.pageHidden = document.hidden === true;
            this.toasts.forEach((t) => (this.pageHidden ? this.pause(t) : this.resume(t)));
        });

        // Collapsed stack: unfolds on hover or when the keyboard focus enters it
        root.addEventListener('mouseenter', () => this.expand());
        root.addEventListener('mouseleave', () => this.collapse());
        root.addEventListener('focusin', () => this.expand());
        root.addEventListener('focusout', (event) => {
            if (!root.contains(event.relatedTarget)) this.collapse();
        });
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
        if (options.feedback !== undefined) {
            configureFeedback(options.feedback);
        }
        this.root.dataset.position = this.options.position;
        this.root.classList.add('bip-toaster');
        this.root.classList.toggle('bip-toaster--collapsible', this.collapsible);

        if (!this.collapsible && this.expanded) {
            this.collapse(true);
        }
        if (this.toasts?.length) {
            this.layout();
        }
    }

    /** Stack folded in "collapsed" mode: only one full toast, the others peek out behind it. */
    get collapsible() {
        return this.options.stack === 'collapsed';
    }

    /**
     * Shows a toast, or morphs the one with the same id in place.
     * @param {ToastData} data
     * @returns {string} the toast id
     */
    show(data) {
        const normalized = normalize(data);

        // Container out of the page (Turbo moves it during a render): nothing can be measured there,
        // the toast would be created with a height of zero. It waits for the container to come back.
        if (!this.root.isConnected) {
            const index = this.deferred.findIndex((d) => d.id === normalized.id);
            this.deferred.splice(index === -1 ? this.deferred.length : index, index === -1 ? 0 : 1, normalized);
            this.waitForRoot();
            return normalized.id;
        }
        this.flushDeferred();

        const existing = this.toasts.find((t) => t.id === normalized.id);

        if (existing && isSameToast(existing.data, normalized)) {
            this.schedule(existing); // already displayed as is (reminder sent again on each page…): keep it
        } else if (existing && isProgressUpdate(existing.data, normalized)) {
            this.setProgress(existing.id, normalized.progress);
        } else if (existing) {
            const typeChanged = existing.data.type !== normalized.type;
            this.morph(existing, normalized);
            if (typeChanged) feedback(normalized.type, normalized);
        } else {
            this.create(normalized);
        }

        return normalized.id;
    }

    /** @param {string} id */
    dismiss(id) {
        this.deferred = this.deferred.filter((d) => d.id !== id);
        const toast = this.toasts.find((t) => t.id === id);
        if (toast) {
            this.remove(toast);
        }
    }

    clear() {
        this.deferred = [];
        [...this.toasts].forEach((t) => this.remove(t));
    }

    /**
     * Updates the progress bar of a toast (0 to 100) without showing it again.
     * null removes the bar.
     *
     * @param {string} id
     * @param {number|null} value
     */
    setProgress(id, value) {
        const toast = this.toasts.find((t) => t.id === id);
        if (!toast) return;

        const progress = clampProgress(value);
        if (progress === null || toast.progressBar === null) {
            // the bar appears or disappears: the height changes, so go through morph
            this.morph(toast, { ...toast.data, progress });
            return;
        }

        toast.data = { ...toast.data, progress };
        paintProgress(toast.progressBar, progress);
    }

    /** Unfolds the stack ("collapsed" mode) and pauses the timers. */
    expand() {
        if (!this.collapsible || this.expanded) return;
        this.expanded = true;
        this.root.classList.add('bip-toaster--expanded');
        this.toasts.forEach((t) => this.pause(t));
        this.layout();
    }

    /** Folds the stack and restarts the timers. */
    collapse(force = false) {
        if (!this.expanded || (!force && !this.collapsible)) return;
        this.expanded = false;
        this.root.classList.remove('bip-toaster--expanded');
        this.root.style.height = '';
        this.toasts.forEach((t) => this.resume(t));
        this.layout();
    }

    /** Shows the toasts queued while the container was out of the page. */
    flushDeferred() {
        if (!this.root.isConnected || this.deferred.length === 0) return;
        const queue = this.deferred;
        this.deferred = [];
        queue.forEach((data) => this.show(data));
    }

    // --- internal --------------------------------------------------------

    /** Waits for the container to come back into the page (the Stimulus controller also calls flushDeferred()). */
    waitForRoot() {
        if (this.waiting) return;
        this.waiting = true;
        let frames = 0;
        const check = () => {
            if (this.root.isConnected || ++frames > ROOT_WAIT_FRAMES) {
                this.waiting = false;
                this.flushDeferred();
                return;
            }
            requestAnimationFrame(check);
        };
        requestAnimationFrame(check);
    }

    create(data) {
        const el = document.createElement('div');
        const toast = { id: data.id, el, data, timer: null, remaining: 0, startedAt: 0, paused: false, hovered: false, leaving: false, progressBar: null };
        const spring = this.options.spring;

        this.render(toast, data);
        this.root.append(el);

        toast.natural = el.offsetHeight;
        toast.y = new Spring(0, () => this.paint(toast), spring);
        toast.appear = new Spring(0, () => this.paint(toast), spring);
        toast.depth = new Spring(0, () => this.paint(toast), spring);
        toast.width = new Spring(el.offsetWidth, (v) => { el.style.width = `${v}px`; }, spring);
        toast.height = new Spring(el.offsetHeight, (v) => { el.style.height = `${v}px`; }, spring);

        el.addEventListener('mouseenter', () => {
            toast.hovered = true;
            this.pause(toast);
        });
        el.addEventListener('mouseleave', () => {
            toast.hovered = false;
            this.resume(toast);
        });
        el.addEventListener('focusin', () => this.pause(toast));
        el.addEventListener('focusout', () => this.resume(toast));

        this.toasts.unshift(toast);
        this.paint(toast);
        toast.appear.set(1);
        this.layout();
        this.schedule(toast);
        feedback(data.type, data);

        while (this.toasts.length > this.options.maxVisible) {
            this.remove(this.toasts[this.toasts.length - 1]);
        }
    }

    morph(toast, data) {
        const { el } = toast;

        // FLIP: final size measured without constraints, then animation from the current size
        el.style.width = '';
        el.style.height = '';
        this.render(toast, data);
        el.classList.add('bip-toast--swapping');
        // offsetWidth is rounded: without this pixel, a real width of 270.1px becomes 270 and the text wraps
        const width = el.offsetWidth + 1;
        const height = el.offsetHeight;
        el.style.width = `${toast.width.value}px`;
        el.style.height = `${toast.height.value}px`;
        requestAnimationFrame(() => el.classList.remove('bip-toast--swapping'));

        toast.width.set(width);
        toast.natural = height;
        this.layout();
        this.schedule(toast);
    }

    remove(toast) {
        if (toast.leaving) return;
        toast.leaving = true;
        clearTimeout(toast.timer);
        this.toasts = this.toasts.filter((t) => t !== toast);
        if (this.toasts.length === 0) {
            this.collapse();
        }
        this.layout();

        toast.appear.onRest = (value) => {
            if (value !== 0) return;
            [toast.y, toast.width, toast.height, toast.depth].forEach((s) => s.stop());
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

        toast.progressBar = null;
        if (data.progress !== null) {
            const track = document.createElement('div');
            track.className = 'bip-toast__progress';
            track.setAttribute('role', 'progressbar');
            track.setAttribute('aria-valuemin', '0');
            track.setAttribute('aria-valuemax', '100');
            track.setAttribute('aria-label', data.title);
            const bar = document.createElement('span');
            bar.className = 'bip-toast__progress-bar';
            track.append(bar);
            body.append(track);
            toast.progressBar = track;
            paintProgress(track, data.progress);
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
            // Turbo prefetches links on hover: an action may take effect as soon as it is requested
            // ("Exit" of a switch_user), so it must only be requested on click.
            link.dataset.turboPrefetch = 'false';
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
     * POST action: small form (handled by Turbo if it is installed), CSRF token in _token.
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
                event.preventDefault(); // double click: submit only once
                return;
            }
            // After the submission: removing the form during the event would cancel the native submission
            setTimeout(() => {
                button.disabled = true;
                this.remove(toast);
            }, 0);
        });

        return form;
    }

    layout() {
        const folded = this.collapsible && !this.expanded;
        const front = this.toasts[0];
        const count = this.toasts.length;
        let offset = 0;

        this.toasts.forEach((toast, index) => {
            // Folded: the toasts behind take the height of the front one and peek out by PEEK px
            const height = folded && index > 0 ? front.natural : toast.natural;
            toast.height.set(height);
            toast.depth.set(folded ? index : 0);
            toast.y.set(folded ? index * PEEK : offset);
            toast.el.style.zIndex = String(count - index);
            toast.el.inert = folded && index >= PEEKING;
            toast.el.toggleAttribute('data-behind', folded && index > 0); // content hidden behind the first one
            offset += height + this.options.gap;
        });

        // Unfolded: the container covers the whole stack so that hover is not lost between two toasts
        this.root.style.height = this.expanded && count > 0 ? `${offset - this.options.gap}px` : '';
    }

    paint(toast) {
        const fromTop = this.options.position.startsWith('top');
        const direction = fromTop ? 1 : -1;
        const appear = toast.appear.value;
        const depth = toast.depth.value;
        const y = direction * toast.y.value - direction * (1 - appear) * 28;
        const scale = (0.9 + 0.1 * appear) * (1 - SHRINK * depth);
        const opacity = Math.min(appear, PEEKING - depth);

        toast.el.style.transform = `translateY(${y}px) scale(${scale})`;
        toast.el.style.opacity = String(Math.max(0, Math.min(1, opacity)));
    }

    duration(toast) {
        const { duration, type } = toast.data;
        return duration === undefined ? this.options.durations[type] ?? null : duration;
    }

    /**
     * Toast the user is looking at, or cannot see: hovered, keyboard focus, unfolded stack, hidden tab.
     * The focus is read from the page: morph() replaces the buttons, and their loss of focus is not always reported.
     */
    isHeld(toast) {
        return toast.hovered || this.expanded || this.pageHidden || toast.el.contains(document.activeElement);
    }

    schedule(toast) {
        clearTimeout(toast.timer);
        toast.timer = null;
        toast.paused = false; // the pause of the previous content no longer applies, especially if the toast becomes persistent
        const duration = this.duration(toast);
        if (duration === null) return;

        toast.remaining = duration;
        if (this.isHeld(toast)) {
            toast.paused = true; // the full duration is kept for resume()
            return;
        }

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
        if (!toast.paused || toast.leaving || this.isHeld(toast)) return;
        toast.paused = false;
        toast.startedAt = Date.now();
        toast.timer = setTimeout(() => this.remove(toast), Math.max(1000, toast.remaining));
    }
}

/** @param {ToastData} data */
export function normalize(data) {
    if (!data || typeof data.title !== 'string' || data.title.trim() === '') {
        throw new TypeError('Bip: a toast needs a title.');
    }

    return {
        type: TYPES.includes(data.type) ? data.type : 'info',
        title: data.title,
        description: typeof data.description === 'string' ? data.description : '',
        id: data.id ? String(data.id) : `bip-${++uid}`,
        duration: data.duration,
        actions: Array.isArray(data.actions) ? data.actions.filter((a) => a && typeof a.label === 'string') : [],
        progress: clampProgress(data.progress),
        sound: typeof data.sound === 'boolean' ? data.sound : undefined,
        vibrate: typeof data.vibrate === 'boolean' ? data.vibrate : undefined,
    };
}

/** @returns {number|null} */
function clampProgress(value) {
    const number = typeof value === 'string' && value.trim() !== '' ? Number(value) : value;
    return typeof number === 'number' && Number.isFinite(number) ? Math.max(0, Math.min(100, number)) : null;
}

function paintProgress(track, progress) {
    track.setAttribute('aria-valuenow', String(Math.round(progress)));
    track.firstElementChild.style.transform = `scaleX(${progress / 100})`;
}

/** Exactly the same toast: nothing to show again. */
function isSameToast(current, next) {
    return current.progress === next.progress
        && current.sound === next.sound
        && current.vibrate === next.vibrate
        && isProgressUpdate({ ...current, progress: 0 }, { ...next, progress: 0 });
}

/** Same toast, only the progress moves: no need to show it again. */
function isProgressUpdate(current, next) {
    return current.progress !== null
        && next.progress !== null
        && current.type === next.type
        && current.title === next.title
        && current.description === next.description
        && current.duration === next.duration
        && JSON.stringify(current.actions) === JSON.stringify(next.actions);
}

/**
 * The protocol is read by the URL parser of the browser: it ignores the tabs, line breaks and
 * control characters ("java\nscript:") that a regular expression on the raw text would let through.
 */
function isSafeUrl(url) {
    try {
        return !['javascript:', 'data:', 'vbscript:'].includes(new URL(String(url), document.baseURI).protocol);
    } catch {
        return false;
    }
}
