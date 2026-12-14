import { Controller } from '@hotwired/stimulus';
import { Toaster } from '../toaster.js';
import { confirm } from '../dialog.js';
import { label } from '../labels.js';
import { installAutoErrors } from '../auto_errors.js';
import { installConfirmAttributes } from '../confirm_attributes.js';
import { syncMercure } from '../mercure.js';
import { setActiveToaster, toast, watchPayloads } from '../index.js';

/**
 * Posé par {{ bip_toaster() }} sur le conteneur des toasts.
 *
 * Le conteneur est data-turbo-permanent : Turbo le déplace d'une page à l'autre,
 * ce qui déconnecte puis reconnecte ce contrôleur. L'instance de Toaster est donc
 * gardée sur l'élément pour que les toasts en cours ne soient pas perdus.
 *
 * Turbo garde aussi les attributs de l'ancien conteneur : sans précaution, les options
 * rendues pour la nouvelle page (abonnement Mercure de l'utilisateur, libellés traduits…)
 * seraient ignorées. Elles sont donc recopiées avant chaque rendu Turbo (voir onBeforeRender).
 */
export default class extends Controller {
    static values = { options: Object };

    connect() {
        if (!this.element.bipToaster) {
            this.element.bipToaster = new Toaster(this.element, this.optionsValue);
        }

        this.element.bipOptionsAttribute = `data-${this.identifier}-options-value`;
        toasters.add(this.element);
        installRenderSync();
        installConfirmAttributes(); // data-bip-confirm, avec ou sans Turbo

        setActiveToaster(this.element.bipToaster);
        this.element.bipToaster.flushDeferred(); // toasts reçus pendant que Turbo déplaçait le conteneur
        watchPayloads();
        this.applyOptions();
    }

    optionsValueChanged() {
        // Premier appel avant connect() : c'est connect() qui applique les options
        if (!this.element.bipToaster) return;

        this.element.bipToaster.configure(this.optionsValue);
        this.applyOptions();
    }

    /** Réglages globaux de la page : confirmation Turbo, erreurs automatiques, abonnement Mercure. */
    applyOptions() {
        if (this.optionsValue.turboConfirm) {
            installTurboConfirm();
        }

        installAutoErrors(this.optionsValue.autoErrors, toast);
        syncMercure(this.element, this.optionsValue.mercure, toast);
    }
}

/** Conteneurs connectés au moins une fois (data-turbo-permanent : ils survivent aux navigations). */
const toasters = new Set();
let renderSyncInstalled = false;

function installRenderSync() {
    if (renderSyncInstalled) return;
    document.addEventListener('turbo:before-render', onBeforeRender);
    renderSyncInstalled = true;
}

/** Réservé aux tests. */
export function resetRenderSync() {
    document.removeEventListener('turbo:before-render', onBeforeRender);
    renderSyncInstalled = false;
    toasters.clear();
}

/**
 * Avant que Turbo remplace la page : recopie sur le conteneur permanent les options rendues
 * pour la nouvelle page. Stimulus le voit et appelle optionsValueChanged(). Si la nouvelle
 * page n'a pas de conteneur, l'abonnement Mercure est fermé (il ne doit pas survivre à la page).
 */
function onBeforeRender(event) {
    const newBody = event.detail?.newBody;
    if (!newBody) return;

    for (const element of toasters) {
        if (!element.isConnected) {
            toasters.delete(element);
            continue;
        }

        const next = element.id ? newBody.querySelector(`[id="${element.id.replace(/["\\]/g, '\\$&')}"]`) : null;
        if (!next) {
            syncMercure(element, false, toast);
            toasters.delete(element);
            continue;
        }

        const attribute = element.bipOptionsAttribute;
        const options = next.getAttribute(attribute);
        if (options !== null && options !== element.getAttribute(attribute)) {
            element.setAttribute(attribute, options);
            // Tout de suite : Turbo insère la nouvelle page, et ses toasts, avant que Stimulus
            // n'appelle optionsValueChanged() (qui applique ensuite le reste : Mercure, erreurs…).
            try {
                element.bipToaster?.configure(JSON.parse(options));
            } catch {
                // options illisibles : optionsValueChanged() s'en chargera
            }
        }
    }
}

let turboConfirmInstalled = false;

function installTurboConfirm() {
    const Turbo = window.Turbo;
    if (turboConfirmInstalled || !Turbo) return;

    const method = (message, element, submitter) => confirm({
        title: message,
        message: element?.dataset?.turboConfirmMessage ?? '',
        confirmLabel: element?.dataset?.turboConfirmLabel ?? label('confirm'),
        danger: element?.dataset?.turboConfirmDanger !== undefined,
        trigger: submitter ?? element ?? null,
    });

    if (Turbo.config?.forms) {
        Turbo.config.forms.confirm = method; // Turbo 8.0.13+
    } else if (typeof Turbo.setConfirmMethod === 'function') {
        Turbo.setConfirmMethod(method);
    } else {
        return;
    }

    turboConfirmInstalled = true;
}
