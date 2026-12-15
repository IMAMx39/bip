/**
 * Interface labels (Close button, Cancel…).
 *
 * With Symfony, {{ bip_toaster() }} provides them already translated in the language of the page.
 * Without Symfony: setLabels({ close: 'Schließen', cancel: 'Abbrechen', … }).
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

/** For tests only. */
export function resetLabels() {
    Object.assign(current, DEFAULT_LABELS);
}
