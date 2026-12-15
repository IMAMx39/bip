/**
 * Subscription to the toasts published by ToastPublisher (Mercure), on the private topic of the user.
 *
 * The connection is kept on the toast container (data-turbo-permanent): it survives Turbo
 * navigations and is only reopened if the hub or the topic changes (another user).
 *
 * @param {HTMLElement & {bipMercure?: {url: string, source: EventSource}}} element
 * @param {{hub: string, topic: string, protocol?: string}|false|null|undefined} config
 * @param {(data: object) => unknown} show
 */
export function syncMercure(element, config, show) {
    const url = config ? subscriptionUrl(config) : null;
    if (element.bipMercure?.url === url) return;

    element.bipMercure?.source.close();
    delete element.bipMercure;
    if (!url || typeof EventSource === 'undefined') return;

    const source = new EventSource(url, { withCredentials: true });
    source.addEventListener('message', (event) => {
        try {
            const data = JSON.parse(event.data);
            (Array.isArray(data) ? data : [data]).forEach((item) => show(item));
        } catch (error) {
            console.error('Bip: invalid Mercure toast', error);
        }
    });
    element.bipMercure = { url, source };
}

/**
 * A Mercure 1.0 hub expects match=; a 0.x hub expects topic=. Mixing both is refused (400).
 */
function subscriptionUrl({ hub, topic, protocol }) {
    const url = new URL(hub, window.location.href);
    url.searchParams.append(protocol === '1.0' ? 'match' : 'topic', topic);
    return url.toString();
}
