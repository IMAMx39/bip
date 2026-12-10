import { Spring } from './spring.js';
import { label } from './labels.js';

/**
 * Anime un <dialog class="bip-dialog"> natif :
 *   <dialog class="bip-dialog">
 *     <div class="bip-dialog__scrim" data-bip-dismiss></div>
 *     <div class="bip-dialog__panel">…</div>
 *   </dialog>
 *
 * Ouverture par ressort depuis l'élément déclencheur, Échap et clic sur le fond pour fermer,
 * focus piégé par le navigateur (showModal).
 */
export class AnimatedDialog {
    /**
     * @param {HTMLDialogElement} dialog
     * @param {{stiffness?: number, damping?: number}} [spring]
     */
    constructor(dialog, spring = { stiffness: 320, damping: 26 }) {
        this.dialog = dialog;
        this.panel = dialog.querySelector('.bip-dialog__panel');
        this.scrim = dialog.querySelector('.bip-dialog__scrim');
        this.origin = { x: 0, y: 0 };
        this.returnValue = null;

        if (!this.panel) {
            throw new Error('Bip : un .bip-dialog doit contenir un .bip-dialog__panel.');
        }

        this.progress = new Spring(0, (value) => this.paint(value), spring);

        this.onCancel = (event) => {
            event.preventDefault(); // Échap : on anime la fermeture au lieu de couper net
            this.close();
        };
        this.onClick = (event) => {
            if (event.target.closest('[data-bip-dismiss]')) {
                this.close(event.target.closest('[data-bip-dismiss]').dataset.bipDismiss || null);
            }
        };

        dialog.addEventListener('cancel', this.onCancel);
        dialog.addEventListener('click', this.onClick);
    }

    get isOpen() {
        return this.dialog.open && this.progress.target === 1;
    }

    /** @param {Element|null} [trigger] élément d'où part l'animation */
    open(trigger = null) {
        this.returnValue = null;
        this.origin = originOf(trigger);
        this.progress.onRest = null;

        if (!this.dialog.open) {
            this.dialog.showModal();
        }

        this.dialog.dispatchEvent(new CustomEvent('bip:dialog:open', { bubbles: true }));
        this.progress.set(1);
    }

    /** @param {string|null} [returnValue] */
    close(returnValue = null) {
        if (!this.dialog.open) return;
        this.returnValue = returnValue;

        this.progress.onRest = (value) => {
            if (value !== 0) return;
            this.dialog.close(returnValue ?? '');
            this.dialog.dispatchEvent(new CustomEvent('bip:dialog:close', { bubbles: true, detail: { returnValue } }));
        };
        this.progress.set(0);
    }

    paint(value) {
        const rest = 1 - value;
        this.panel.style.transform = `translate(${this.origin.x * rest}px, ${this.origin.y * rest}px) scale(${0.5 + 0.5 * value})`;
        this.panel.style.opacity = String(Math.max(0, Math.min(1, value * 1.4)));
        if (this.scrim) {
            this.scrim.style.opacity = String(Math.max(0, Math.min(1, value)));
        }
    }

    destroy() {
        this.progress.stop();
        this.dialog.removeEventListener('cancel', this.onCancel);
        this.dialog.removeEventListener('click', this.onClick);
    }
}

function originOf(trigger) {
    if (!trigger || typeof trigger.getBoundingClientRect !== 'function') {
        return { x: 0, y: 0 };
    }
    const rect = trigger.getBoundingClientRect();
    return {
        x: rect.left + rect.width / 2 - window.innerWidth / 2,
        y: rect.top + rect.height / 2 - window.innerHeight / 2,
    };
}

let titleId = 0;

/**
 * Remplace window.confirm() par un dialogue animé. Résout true si l'utilisateur confirme.
 *
 * @param {{
 *   title: string,
 *   message?: string,
 *   confirmLabel?: string,
 *   cancelLabel?: string,
 *   danger?: boolean,
 *   trigger?: Element|null,
 * }} options
 * @returns {Promise<boolean>}
 */
export function confirm(options) {
    const {
        title,
        message = '',
        confirmLabel = label('confirm'),
        cancelLabel = label('cancel'),
        danger = false,
        trigger = null,
    } = options;

    const dialog = document.createElement('dialog');
    const id = `bip-confirm-title-${++titleId}`;
    dialog.className = 'bip-dialog';
    dialog.setAttribute('aria-labelledby', id);

    const scrim = document.createElement('div');
    scrim.className = 'bip-dialog__scrim';
    scrim.dataset.bipDismiss = 'cancel';

    const panel = document.createElement('div');
    panel.className = 'bip-dialog__panel';

    const heading = document.createElement('h2');
    heading.className = 'bip-dialog__title';
    heading.id = id;
    heading.textContent = title;
    panel.append(heading);

    if (message) {
        const text = document.createElement('p');
        text.className = 'bip-dialog__text';
        text.textContent = message;
        panel.append(text);
    }

    const footer = document.createElement('div');
    footer.className = 'bip-dialog__footer';

    const cancel = document.createElement('button');
    cancel.type = 'button';
    cancel.className = 'bip-button';
    cancel.textContent = cancelLabel;
    cancel.dataset.bipDismiss = 'cancel';

    const ok = document.createElement('button');
    ok.type = 'button';
    ok.className = `bip-button ${danger ? 'bip-button--danger' : 'bip-button--primary'}`;
    ok.textContent = confirmLabel;
    ok.dataset.bipDismiss = 'confirm';

    footer.append(cancel, ok);
    panel.append(footer);
    dialog.append(scrim, panel);
    document.body.append(dialog);

    const animated = new AnimatedDialog(dialog);

    return new Promise((resolve) => {
        dialog.addEventListener('bip:dialog:close', (event) => {
            resolve(event.detail.returnValue === 'confirm');
            animated.destroy();
            dialog.remove();
        }, { once: true });

        animated.open(trigger);
        (danger ? cancel : ok).focus();
    });
}
