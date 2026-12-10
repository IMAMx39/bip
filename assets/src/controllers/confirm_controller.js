import { Controller } from '@hotwired/stimulus';
import { confirm } from '../dialog.js';
import { label } from '../labels.js';

/**
 * Demande une confirmation avant de suivre un lien, cliquer un bouton ou envoyer un formulaire.
 *
 *     <form method="post" action="…"
 *           data-controller="imamx95--bip--confirm"
 *           data-imamx95--bip--confirm-title-value="Supprimer le client ?"
 *           data-imamx95--bip--confirm-message-value="Cette action est irréversible."
 *           data-imamx95--bip--confirm-danger-value="true">
 */
export default class extends Controller {
    static values = {
        // Vides par défaut : les libellés traduits de {{ bip_toaster() }} s'appliquent
        title: String,
        message: String,
        confirmLabel: String,
        cancelLabel: String,
        danger: Boolean,
    };

    connect() {
        this.confirmed = false;
        this.isForm = this.element instanceof HTMLFormElement;
        this.handler = (event) => this.intercept(event);
        this.element.addEventListener(this.isForm ? 'submit' : 'click', this.handler, true);
    }

    disconnect() {
        this.element.removeEventListener(this.isForm ? 'submit' : 'click', this.handler, true);
    }

    async intercept(event) {
        if (this.confirmed) {
            this.confirmed = false; // laisse passer cette fois-ci
            return;
        }

        event.preventDefault();
        event.stopImmediatePropagation();

        const submitter = this.isForm ? event.submitter ?? null : null;
        const ok = await confirm({
            title: this.titleValue || label('confirmTitle'),
            message: this.messageValue,
            confirmLabel: this.confirmLabelValue || label('confirm'),
            cancelLabel: this.cancelLabelValue || label('cancel'),
            danger: this.dangerValue,
            trigger: submitter ?? this.element,
        });

        if (!ok) return;

        this.confirmed = true;
        if (this.isForm) {
            this.element.requestSubmit(submitter);
        } else {
            this.element.click();
        }
    }
}
