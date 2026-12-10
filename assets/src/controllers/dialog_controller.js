import { Controller } from '@hotwired/stimulus';
import { AnimatedDialog } from '../dialog.js';

/**
 * Posé par <twig:Bip:Dialog> sur un <dialog class="bip-dialog">.
 *
 * Ouvrir depuis n'importe où dans la page :
 *     <button type="button" data-bip-open="new-contact">Nouveau contact</button>
 *
 * Ou depuis le dialogue : data-action="imamx95--bip--dialog#open" / "#close".
 * Ouvert d'office si open-value vaut true (ex. formulaire réaffiché avec des erreurs).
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
