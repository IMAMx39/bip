/**
 * Abonnement aux toasts publiés par ToastPublisher (Mercure), sur le topic privé de l'utilisateur.
 *
 * La connexion est gardée sur le conteneur des toasts (data-turbo-permanent) : elle survit aux
 * navigations Turbo et n'est rouverte que si le hub ou le topic changent (changement d'utilisateur).
 *
 * @param {HTMLElement & {bipMercure?: {url: string, source: EventSource}}} element
 * @param {{hub: string, topic: string}|false|null|undefined} config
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
            console.error('Bip : toast Mercure invalide', error);
        }
    });
    element.bipMercure = { url, source };
}

function subscriptionUrl({ hub, topic }) {
    const url = new URL(hub, window.location.href);
    url.searchParams.append('topic', topic);
    return url.toString();
}
