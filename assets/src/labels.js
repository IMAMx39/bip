/**
 * Libellés de l'interface (boutons Fermer, Annuler…).
 *
 * Avec Symfony, {{ bip_toaster() }} les fournit déjà traduits dans la langue de la page.
 * Sans Symfony : setLabels({ close: 'Fermer', cancel: 'Annuler', … }).
 *
 * @typedef {{
 *   close: string,
 *   dismiss: string,
 *   confirm: string,
 *   cancel: string,
 *   confirmTitle: string,
 *   notifications: string,
 *   serverError: string,
 *   networkError: string,
 *   sessionExpired: string,
 *   login: string,
 *   forbidden: string,
 *   offline: string,
 *   online: string,
 *   required: string,
 * }} Labels
 */

/** @type {Readonly<Labels>} */
export const DEFAULT_LABELS = Object.freeze({
    close: 'Close',
    dismiss: 'Dismiss',
    confirm: 'Confirm',
    cancel: 'Cancel',
    confirmTitle: 'Confirm?',
    notifications: 'Notifications',
    serverError: 'Something went wrong. Please try again.',
    networkError: 'Unable to reach the server.',
    sessionExpired: 'Your session has expired.',
    login: 'Log in again',
    forbidden: 'You are not allowed to do this.',
    offline: 'You are offline.',
    online: 'Back online.',
    required: 'This field is required.',
});

/** @type {Labels} */
const current = { ...DEFAULT_LABELS };

/** @param {Partial<Labels>|null|undefined} labels */
export function setLabels(labels) {
    for (const [name, value] of Object.entries(labels ?? {})) {
        if (name in DEFAULT_LABELS && typeof value === 'string' && value !== '') {
            current[name] = value;
        }
    }
}

/** @param {keyof Labels} name */
export function label(name) {
    return current[name] ?? DEFAULT_LABELS[name];
}

/** Réservé aux tests. */
export function resetLabels() {
    Object.assign(current, DEFAULT_LABELS);
}
