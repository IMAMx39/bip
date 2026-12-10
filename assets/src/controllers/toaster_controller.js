import { Controller } from '@hotwired/stimulus';
import { Toaster } from '../toaster.js';
import { confirm } from '../dialog.js';
import { label } from '../labels.js';
import { installAutoErrors } from '../auto_errors.js';
import { syncMercure } from '../mercure.js';
import { setActiveToaster, toast, watchPayloads } from '../index.js';

/**
 * Posé par {{ bip_toaster() }} sur le conteneur des toasts.
 *
 * Le conteneur est data-turbo-permanent : Turbo le déplace d'une page à l'autre,
 * ce qui déconnecte puis reconnecte ce contrôleur. L'instance de Toaster est donc
 * gardée sur l'élément pour que les toasts en cours ne soient pas perdus.
 */
export default class extends Controller {
    static values = { options: Object };

    connect() {
        if (!this.element.bipToaster) {
            this.element.bipToaster = new Toaster(this.element, this.optionsValue);
        }

        setActiveToaster(this.element.bipToaster);
        watchPayloads();

        if (this.optionsValue.turboConfirm) {
            installTurboConfirm();
        }

        installAutoErrors(this.optionsValue.autoErrors, toast);
        syncMercure(this.element, this.optionsValue.mercure, toast);
    }

    optionsValueChanged() {
        this.element.bipToaster?.configure(this.optionsValue);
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
