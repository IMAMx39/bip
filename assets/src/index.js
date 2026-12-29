import { Toaster } from './toaster.js';
import { resetLabels } from './labels.js';
import { uninstallAutoErrors } from './auto_errors.js';
import { isMuted, resetFeedback, setMuted } from './feedback.js';

export { Spring, DEFAULT_SPRING, prefersReducedMotion } from './spring.js';
export { Toaster, normalize, TYPES, DEFAULT_OPTIONS } from './toaster.js';
export { AnimatedDialog, confirm, prompt } from './dialog.js';
export { setLabels, label, DEFAULT_LABELS } from './labels.js';
export { configureFeedback, DEFAULT_FEEDBACK } from './feedback.js';

/** @type {Toaster|null} */
let active = null;
/** @type {import('./toaster.js').ToastData[]} */
const pending = [];
let observer = null;
const onWindowToast = (event) => toast(event.detail);

/**
 * Sets the toaster that receives the toasts (called by the Stimulus controller).
 * Toasts sent before it was ready are displayed at that time.
 */
export function setActiveToaster(toaster) {
    active = toaster;
    while (active && pending.length > 0) {
        active.show(pending.shift());
    }
}

export function getActiveToaster() {
    return active;
}

/**
 * Shows a toast from any script:
 *     import { toast } from '@imamx95/bip';
 *     toast({ type: 'success', title: 'Saved' });
 *
 * @param {import('./toaster.js').ToastData} data
 * @returns {string|null} the toast id, or null if it is queued
 */
export function toast(data) {
    if (active) {
        return active.show(data);
    }
    pending.push(data);
    return null;
}

toast.success = (title, extra = {}) => toast({ ...extra, type: 'success', title });
toast.error = (title, extra = {}) => toast({ ...extra, type: 'error', title });
toast.warning = (title, extra = {}) => toast({ ...extra, type: 'warning', title });
toast.info = (title, extra = {}) => toast({ ...extra, type: 'info', title });
toast.loading = (title, extra = {}) => toast({ ...extra, type: 'loading', title });
toast.dismiss = (id) => active?.dismiss(id);
toast.clear = () => active?.clear();

/**
 * Moves the progress bar of a toast forward (0 to 100), without showing it again:
 *
 *     const id = toast.loading('Importing products…', { progress: 0 });
 *     toast.progress(id, 40);
 *
 * null removes the bar.
 */
toast.progress = (id, value) => active?.setProgress(id, value);

/**
 * Mutes (true) or unmutes (false) sound and vibration; the choice is kept in the browser.
 * Without an argument: tells whether they are muted.
 */
toast.mute = (muted) => {
    if (muted !== undefined) setMuted(muted);
    return isMuted();
};

let promiseId = 0;

/**
 * Shows a loading toast while a promise is pending, then morphs it into a success or an error.
 *
 *     await toast.promise(fetch('/export', { method: 'POST' }), {
 *         loading: 'Exporting…',
 *         success: 'Export ready',
 *         error: (e) => ({ title: 'The export failed', description: e.message }),
 *     });
 *
 * Each message is a string, a ToastData object or a function that receives the result (or the error).
 * Without a success / error message, the loading toast simply closes.
 * A fetch() Response whose status is not 2xx counts as an error (httpErrors: false to avoid this).
 * Returns the original promise: the caller keeps its result and its errors.
 *
 * @template T
 * @param {Promise<T>|(() => Promise<T>)} promise
 * @param {{
 *   loading: string|import('./toaster.js').ToastData,
 *   success?: string|Partial<import('./toaster.js').ToastData>|((value: T) => string|Partial<import('./toaster.js').ToastData>),
 *   error?: string|Partial<import('./toaster.js').ToastData>|((error: any) => string|Partial<import('./toaster.js').ToastData>),
 *   id?: string,
 *   httpErrors?: boolean,
 * }} messages
 * @returns {Promise<T>}
 */
toast.promise = (promise, { loading, success, error, id, httpErrors = true } = {}) => {
    const running = typeof promise === 'function' ? promise() : promise;
    const toastId = id ?? `bip-promise-${++promiseId}`;

    toast({ ...asToast(loading), type: 'loading', id: toastId });

    const finish = (message, type, arg) => {
        if (message === undefined || message === null) {
            toast.dismiss(toastId);
            return;
        }
        toast({ type, ...asToast(typeof message === 'function' ? message(arg) : message), id: toastId });
    };

    Promise.resolve(running).then(
        (value) => {
            if (httpErrors && isFailedResponse(value)) {
                finish(error, 'error', value);
            } else {
                finish(success, 'success', value);
            }
        },
        (reason) => finish(error, 'error', reason),
    );

    return running;
};

function asToast(message) {
    return typeof message === 'string' ? { title: message } : { ...message };
}

function isFailedResponse(value) {
    return typeof Response !== 'undefined' && value instanceof Response && !value.ok;
}

/**
 * Reads the <template data-bip-payload="[…]"> elements found in the page or added later
 * (Twig rendering, Turbo Drive navigation, Turbo Stream), displays their toasts, then removes them.
 */
export function watchPayloads(root = document) {
    consumePayloads(root);

    if (observer || typeof MutationObserver === 'undefined') return;

    observer = new MutationObserver((mutations) => {
        for (const mutation of mutations) {
            mutation.addedNodes.forEach((node) => {
                if (node.nodeType === Node.ELEMENT_NODE) consumePayloads(node);
            });
        }
    });
    observer.observe(document.documentElement, { childList: true, subtree: true });

    window.addEventListener('bip:toast', onWindowToast);
    document.addEventListener('turbo:frame-render', onFrameRender);
}

/**
 * Turbo only keeps the frame of the page it receives: the toasts, rendered by {{ bip_toaster() }} at the end
 * of this page and already removed from the session, would be lost. Those of the frame are seen by the observer.
 */
async function onFrameRender({ target, detail }) {
    const html = await detail?.fetchResponse?.responseHTML;
    if (!html?.includes('data-bip-payload')) return;

    const page = new DOMParser().parseFromString(html, 'text/html');
    page.getElementById(target.id)?.remove();
    consumePayloads(page);
}

/** Already read: the observer also reports the templates that a connecting controller has just read. */
const consumed = new WeakSet();

function consumePayloads(node) {
    const templates = node.matches?.('template[data-bip-payload]')
        ? [node]
        : node.querySelectorAll?.('template[data-bip-payload]') ?? [];

    for (const template of templates) {
        if (consumed.has(template)) continue;
        consumed.add(template);

        const raw = template.getAttribute('data-bip-payload');
        template.remove();
        try {
            const data = JSON.parse(raw);
            (Array.isArray(data) ? data : [data]).forEach((item) => toast(item));
        } catch (error) {
            console.error('Bip: invalid toast payload', error);
        }
    }
}

/** For tests only. */
export function resetForTests() {
    observer?.disconnect();
    window.removeEventListener('bip:toast', onWindowToast);
    document.removeEventListener('turbo:frame-render', onFrameRender);
    observer = null;
    active = null;
    pending.length = 0;
    resetLabels();
    resetFeedback();
    uninstallAutoErrors();
}
