import { Controller } from '@hotwired/stimulus';
import { Toaster } from '../toaster.js';
import { confirm } from '../dialog.js';
import { label } from '../labels.js';
import { installAutoErrors } from '../auto_errors.js';
import { installConfirmAttributes } from '../confirm_attributes.js';
import { syncMercure } from '../mercure.js';
import { setActiveToaster, toast, watchPayloads } from '../index.js';

/**
 * Set by {{ bip_toaster() }} on the toast container.
 *
 * The container is data-turbo-permanent: Turbo moves it from one page to the next,
 * which disconnects then reconnects this controller. The Toaster instance is therefore
 * kept on the element so that visible toasts are not lost.
 *
 * Turbo also keeps the attributes of the old container: without precaution, the options
 * rendered for the new page (Mercure subscription of the user, translated labels…)
 * would be ignored. They are therefore copied before each Turbo render (see onBeforeRender).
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
        installConfirmAttributes(); // data-bip-confirm, with or without Turbo

        setActiveToaster(this.element.bipToaster);
        this.element.bipToaster.flushDeferred(); // toasts received while Turbo was moving the container
        watchPayloads();
        this.applyOptions();
    }

    optionsValueChanged() {
        // First call before connect(): connect() applies the options
        if (!this.element.bipToaster) return;

        this.element.bipToaster.configure(this.optionsValue);
        this.applyOptions();
    }

    /** Global settings of the page: Turbo confirmation, automatic errors, Mercure subscription. */
    applyOptions() {
        if (this.optionsValue.turboConfirm) {
            installTurboConfirm();
        }

        installAutoErrors(this.optionsValue.autoErrors, toast);
        syncMercure(this.element, this.optionsValue.mercure, toast);
    }
}

/** Containers connected at least once (data-turbo-permanent: they survive navigations). */
const toasters = new Set();
let renderSyncInstalled = false;

function installRenderSync() {
    if (renderSyncInstalled) return;
    document.addEventListener('turbo:before-render', onBeforeRender);
    renderSyncInstalled = true;
}

/** For tests only. */
export function resetRenderSync() {
    document.removeEventListener('turbo:before-render', onBeforeRender);
    renderSyncInstalled = false;
    toasters.clear();
}

/**
 * Before Turbo replaces the page: copies the options rendered for the new page to the
 * permanent container. Stimulus notices it and calls optionsValueChanged(). If the new page
 * has no container, the Mercure subscription is closed (it must not outlive the page).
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
            // Logout, or another account: the toasts of the previous user may be private
            const topic = mercureTopic(element.getAttribute(attribute));
            if (topic !== null && topic !== mercureTopic(options)) {
                element.bipToaster?.clear();
            }
            element.setAttribute(attribute, options);
            // Right away: Turbo inserts the new page, and its toasts, before Stimulus calls
            // optionsValueChanged() (which then applies the rest: Mercure, errors…).
            try {
                element.bipToaster?.configure(JSON.parse(options));
            } catch {
                // unreadable options: optionsValueChanged() will handle them
            }
        }
    }
}

/** Private topic of the user of a page, null without a user (or without Mercure). */
function mercureTopic(options) {
    try {
        return JSON.parse(options)?.mercure?.topic ?? null;
    } catch {
        return null;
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
