import { Controller } from '@hotwired/stimulus';
import { confirm } from '../dialog.js';
import { label } from '../labels.js';

/**
 * Asks for a confirmation before following a link, clicking a button or submitting a form.
 *
 *     <form method="post" action="…"
 *           data-controller="imamx95--bip--confirm"
 *           data-imamx95--bip--confirm-title-value="Delete this customer?"
 *           data-imamx95--bip--confirm-message-value="This cannot be undone."
 *           data-imamx95--bip--confirm-danger-value="true">
 */
export default class extends Controller {
    static values = {
        // Empty by default: the translated labels of {{ bip_toaster() }} apply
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
            this.confirmed = false; // let it through this time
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
