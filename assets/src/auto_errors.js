import { label } from './labels.js';

/**
 * Toasts d'erreur automatiques pour Turbo et la connexion réseau.
 *
 * - Réponse 5xx à un formulaire ou une frame Turbo : « Une erreur est survenue. »
 * - 401 : « Votre session a expiré », avec un bouton « Se reconnecter » si loginUrl est fourni.
 * - 403 : « Vous n'avez pas l'autorisation. »
 * - Requête Turbo impossible (réseau) : « Connexion au serveur impossible. »
 * - Passage hors ligne puis retour en ligne : toast persistant, transformé à la reconnexion.
 *
 * Les navigations de page (Turbo Drive) et les préchargements de liens sont ignorés pour les
 * erreurs HTTP : la page d'erreur s'affiche déjà, ou rien n'a été demandé par l'utilisateur.
 *
 * Pour un formulaire ou une frame, Turbo remplacerait la page par la page d'erreur renvoyée par
 * le serveur, et le toast avec elle. Avec keepPage, Bip annule ce rendu : l'utilisateur garde
 * sa page et ses saisies. exceptionPage laisse passer la page d'exception d'une 5xx (mode debug).
 *
 * @typedef {{
 *   serverError?: boolean,
 *   network?: boolean,
 *   forbidden?: boolean,
 *   sessionExpired?: boolean,
 *   loginUrl?: string|null,
 *   offline?: boolean,
 *   keepPage?: boolean,
 *   exceptionPage?: boolean,
 * }} AutoErrorsOptions
 */

const OFFLINE_ID = 'bip-offline';

/** @type {AutoErrorsOptions|null} */
let options = null;
/** @type {((data: object) => unknown)|null} */
let show = null;
let installed = false;

/**
 * @param {AutoErrorsOptions|false|null|undefined} config
 * @param {(data: object) => unknown} toast fonction d'affichage
 */
export function installAutoErrors(config, toast) {
    options = config ? { ...config } : null;
    show = toast;
    if (installed || !options) return;

    document.addEventListener('turbo:before-fetch-response', onFetchResponse);
    document.addEventListener('turbo:fetch-request-error', onFetchError);
    window.addEventListener('offline', onOffline);
    window.addEventListener('online', onOnline);
    installed = true;
}

/** Réservé aux tests. */
export function uninstallAutoErrors() {
    document.removeEventListener('turbo:before-fetch-response', onFetchResponse);
    document.removeEventListener('turbo:fetch-request-error', onFetchError);
    window.removeEventListener('offline', onOffline);
    window.removeEventListener('online', onOnline);
    options = null;
    show = null;
    installed = false;
}

function isUserRequest(target) {
    return target instanceof HTMLFormElement || (target instanceof Element && target.localName === 'turbo-frame');
}

function onFetchResponse(event) {
    if (!options || !isUserRequest(event.target)) return;

    const status = event.detail?.fetchResponse?.statusCode ?? event.detail?.fetchResponse?.response?.status;
    if (typeof status !== 'number') return;

    if (status >= 500 && options.serverError) {
        show?.({ type: 'error', id: 'bip-server-error', title: label('serverError') });
        if (!options.exceptionPage) keepPage(event);
    } else if (status === 401 && options.sessionExpired) {
        show?.({
            type: 'warning',
            id: 'bip-session-expired',
            title: label('sessionExpired'),
            duration: null,
            actions: options.loginUrl ? [{ label: label('login'), url: options.loginUrl }] : [],
        });
        keepPage(event);
    } else if (status === 403 && options.forbidden) {
        show?.({ type: 'error', id: 'bip-forbidden', title: label('forbidden') });
        keepPage(event);
    }
}

/** Empêche Turbo de remplacer la page par la page d'erreur : le toast reste visible. */
function keepPage(event) {
    if (options?.keepPage) event.preventDefault();
}

function onFetchError(event) {
    if (!options?.network) return;
    if (event.target instanceof HTMLAnchorElement) return; // préchargement au survol d'un lien

    show?.({ type: 'error', id: 'bip-network-error', title: label('networkError') });
}

function onOffline() {
    if (!options?.offline) return;
    show?.({ type: 'warning', id: OFFLINE_ID, title: label('offline'), duration: null });
}

function onOnline() {
    if (!options?.offline) return;
    show?.({ type: 'success', id: OFFLINE_ID, title: label('online') });
}
