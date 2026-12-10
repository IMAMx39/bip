import { Controller } from '@hotwired/stimulus';
import { Spring } from '../spring.js';

/**
 * Posé par <twig:Bip:Alert dismissible> : masque l'alerte en la repliant par ressort.
 */
export default class extends Controller {
    dismiss() {
        const el = this.element;
        const height = el.offsetHeight;
        el.style.overflow = 'hidden';

        const spring = new Spring(1, (value) => {
            const v = Math.max(0, value);
            el.style.opacity = String(v);
            el.style.height = `${height * v}px`;
            el.style.marginBlock = '0px';
            el.style.paddingBlock = `${16 * v}px`;
        });
        spring.onRest = (value) => {
            if (value === 0) {
                el.dispatchEvent(new CustomEvent('bip:alert:dismissed', { bubbles: true }));
                el.remove();
            }
        };
        spring.set(0);
    }
}
