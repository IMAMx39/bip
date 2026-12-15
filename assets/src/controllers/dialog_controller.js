import { Controller } from '@hotwired/stimulus';
import { AnimatedDialog } from '../dialog.js';

/**
 * Set by <twig:Bip:Dialog> on a <dialog class="bip-dialog">.
 *
 * Open it from anywhere in the page:
 *     <button type="button" data-bip-open="new-contact">New contact</button>
 *
 * Or from the dialog: data-action="imamx95--bip--dialog#open" / "#close".
 * Open from the start if open-value is true (e.g. form displayed again with errors).
 */
export default class extends Controller {
    static values = { open: Boolean };

    connect() {
        this.animated = new AnimatedDialog(this.element);
        this.onDocumentClick = (event) => {
            const trigger = event.target.closest?.('[data-bip-open]');
            if (trigger && trigger.dataset.bipOpen === this.element.id) {
                event.preventDefault();
                this.animated.open(trigger);
            }
        };
        document.addEventListener('click', this.onDocumentClick);

        if (this.openValue) {
            this.animated.open();
        }
    }

    disconnect() {
        document.removeEventListener('click', this.onDocumentClick);
        this.animated.destroy();
        if (this.element.open) {
            this.element.close();
        }
    }

    open(event) {
        this.animated.open(event?.currentTarget ?? null);
    }

    close(event) {
        this.animated.close(event?.params?.returnValue ?? null);
    }
}
