import { label } from './labels.js';

/**
 * Automatic error toasts for Turbo and the network connection.
 *
 * - 5xx response to a Turbo form or frame: "Something went wrong."
 * - 401: "Your session has expired", with a "Log in again" button if loginUrl is provided.
 * - 403: "You are not allowed to do this."
 * - Failed Turbo request (network): "Unable to reach the server."
 * - Going offline, then back online: persistent toast, which morphs when the connection is back.
 *
 * Page navigations (Turbo Drive) and link prefetching are ignored for HTTP errors:
 * the error page is already displayed, or the user did not ask for anything.
 *
 * For a form or a frame, Turbo would replace the page with the error page returned by the
 * server, and the toast with it. With keepPage, Bip cancels this rendering: the user keeps
 * their page and their input. exceptionPage lets the exception page of a 5xx through (debug mode).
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
 * @param {(data: object) => unknown} toast display function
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

/** For tests only. */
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

/** Prevents Turbo from replacing the page with the error page: the toast stays visible. */
function keepPage(event) {
    if (options?.keepPage) event.preventDefault();
}

function onFetchError(event) {
    if (!options?.network) return;
    if (event.target instanceof HTMLAnchorElement) return; // link prefetched on hover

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
