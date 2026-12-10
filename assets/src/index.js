import { Toaster } from './toaster.js';
import { resetLabels } from './labels.js';

export { Spring, DEFAULT_SPRING, prefersReducedMotion } from './spring.js';
export { Toaster, normalize, TYPES, DEFAULT_OPTIONS } from './toaster.js';
export { AnimatedDialog, confirm } from './dialog.js';
export { setLabels, label, DEFAULT_LABELS } from './labels.js';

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
}
