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
 * Désigne le toaster qui reçoit les toasts (appelé par le contrôleur Stimulus).
 * Les toasts envoyés avant son arrivée sont affichés à ce moment-là.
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
 * Affiche un toast depuis n'importe quel script :
 *     import { toast } from '@imamx95/bip';
 *     toast({ type: 'success', title: 'Enregistré' });
 *
 * @param {import('./toaster.js').ToastData} data
 * @returns {string|null} l'id du toast, ou null s'il est mis en attente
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
 * Fait avancer la barre de progression d'un toast (0 à 100), sans le réafficher :
 *
 *     const id = toast.loading('Import des articles…', { progress: 0 });
 *     toast.progress(id, 40);
 *
 * null retire la barre.
 */
toast.progress = (id, value) => active?.setProgress(id, value);

/**
 * Coupe (true) ou rétablit (false) son et vibration ; le choix est gardé dans le navigateur.
 * Sans argument : indique si c'est coupé.
 */
toast.mute = (muted) => {
    if (muted !== undefined) setMuted(muted);
    return isMuted();
};

let promiseId = 0;

/**
 * Affiche un toast de chargement le temps d'une promesse, puis le transforme en succès ou en erreur.
 *
 *     await toast.promise(fetch('/export', { method: 'POST' }), {
 *         loading: 'Export en cours…',
 *         success: 'Export prêt',
 *         error: (e) => ({ title: "L'export a échoué", description: e.message }),
 *     });
 *
 * Chaque message est une chaîne, un objet ToastData ou une fonction qui reçoit le résultat (ou l'erreur).
 * Sans message success / error, le toast de chargement se ferme simplement.
 * Une Response de fetch() dont le statut n'est pas 2xx compte comme une erreur (httpErrors: false pour l'éviter).
 * Renvoie la promesse d'origine : son résultat et ses erreurs restent à l'appelant.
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
 * Lit les <template data-bip-payload="[…]"> présents dans la page ou ajoutés plus tard
 * (rendu Twig, navigation Turbo Drive, Turbo Stream), affiche leurs toasts puis les supprime.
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
}

function consumePayloads(node) {
    const templates = node.matches?.('template[data-bip-payload]')
        ? [node]
        : node.querySelectorAll?.('template[data-bip-payload]') ?? [];

    for (const template of templates) {
        const raw = template.getAttribute('data-bip-payload');
        template.remove();
        try {
            const data = JSON.parse(raw);
            (Array.isArray(data) ? data : [data]).forEach((item) => toast(item));
        } catch (error) {
            console.error('Bip : payload de toast invalide', error);
        }
    }
}

/** Réservé aux tests. */
export function resetForTests() {
    observer?.disconnect();
    window.removeEventListener('bip:toast', onWindowToast);
    observer = null;
    active = null;
    pending.length = 0;
    resetLabels();
    resetFeedback();
    uninstallAutoErrors();
}
