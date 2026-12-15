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
        this.closing = false;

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
        this.closing = false;
        this.origin = originOf(trigger);
        this.progress.onRest = null;

        if (!this.dialog.open) {
            this.dialog.showModal();
        }

        this.dialog.dispatchEvent(new CustomEvent('bip:dialog:open', { bubbles: true }));
        this.progress.set(1);
    }

    /**
     * Pendant l'animation de fermeture, les appels suivants sont ignorés : la première réponse compte
     * (Échap juste après « Confirmer » ne doit pas annuler).
     *
     * @param {string|null} [returnValue]
     */
    close(returnValue = null) {
        if (!this.dialog.open || this.closing) return;
        this.closing = true;
        this.returnValue = returnValue;

        this.progress.onRest = (value) => {
            if (value !== 0) return;
            this.closing = false;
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
 * Coquille commune de confirm() et prompt() : <dialog>, fond, panneau, titre et message.
 */
function createShell(title, message) {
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

    dialog.append(scrim, panel);

    return { dialog, panel };
}

function button(text, className, dismiss = null) {
    const el = document.createElement('button');
    el.type = dismiss === null ? 'submit' : 'button';
    el.className = className;
    el.textContent = text;
    if (dismiss !== null) {
        el.dataset.bipDismiss = dismiss;
    }
    return el;
}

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

    const { dialog, panel } = createShell(title, message);

    const footer = document.createElement('div');
    footer.className = 'bip-dialog__footer';

    const cancel = button(cancelLabel, 'bip-button', 'cancel');
    const ok = button(confirmLabel, `bip-button ${danger ? 'bip-button--danger' : 'bip-button--primary'}`, 'confirm');

    footer.append(cancel, ok);
    panel.append(footer);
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

let fieldId = 0;

/**
 * Remplace window.prompt() par un dialogue animé avec un champ de saisie.
 * Résout la valeur saisie, ou null si l'utilisateur annule.
 *
 *     const motif = await prompt({ title: 'Motif du refus', required: true, multiline: true });
 *     if (motif === null) return;
 *
 * validate(valeur) renvoie un message d'erreur, ou rien si la valeur convient.
 *
 * @param {{
 *   title: string,
 *   message?: string,
 *   label?: string,
 *   value?: string,
 *   placeholder?: string,
 *   type?: 'text'|'email'|'number'|'password'|'search'|'tel'|'url'|'date',
 *   multiline?: boolean,
 *   required?: boolean,
 *   maxLength?: number,
 *   validate?: ((value: string) => string|null|undefined|false),
 *   confirmLabel?: string,
 *   cancelLabel?: string,
 *   trigger?: Element|null,
 * }} options
 * @returns {Promise<string|null>}
 */
export function prompt(options) {
    const {
        title,
        message = '',
        label: fieldLabel = '',
        value = '',
        placeholder = '',
        type = 'text',
        multiline = false,
        required = false,
        maxLength = null,
        validate = null,
        confirmLabel = label('confirm'),
        cancelLabel = label('cancel'),
        trigger = null,
    } = options;

    const { dialog, panel } = createShell(title, message);
    const id = `bip-prompt-field-${++fieldId}`;

    const form = document.createElement('form');
    form.className = 'bip-dialog__form';
    form.noValidate = true; // messages d'erreur affichés dans le dialogue, pas en bulle

    const field = document.createElement('div');
    field.className = 'bip-field';

    if (fieldLabel) {
        const labelEl = document.createElement('label');
        labelEl.className = 'bip-field__label';
        labelEl.htmlFor = id;
        labelEl.textContent = fieldLabel;
        field.append(labelEl);
    }

    const input = document.createElement(multiline ? 'textarea' : 'input');
    input.id = id;
    input.className = 'bip-field__input';
    input.name = 'value';
    if (!multiline) {
        input.type = type;
    } else {
        input.rows = 4;
    }
    input.value = value;
    input.placeholder = placeholder;
    input.required = required;
    if (maxLength !== null) {
        input.maxLength = maxLength;
    }
    if (!fieldLabel) {
        input.setAttribute('aria-labelledby', dialog.getAttribute('aria-labelledby'));
    }

    const error = document.createElement('p');
    error.className = 'bip-field__error';
    error.id = `${id}-error`;
    error.hidden = true;

    field.append(input, error);

    const footer = document.createElement('div');
    footer.className = 'bip-dialog__footer';
    footer.append(
        button(cancelLabel, 'bip-button', 'cancel'),
        button(confirmLabel, 'bip-button bip-button--primary'),
    );

    form.append(field, footer);
    panel.append(form);
    document.body.append(dialog);

    const showError = (text) => {
        error.textContent = text ?? '';
        error.hidden = !text;
        if (text) {
            input.setAttribute('aria-invalid', 'true');
            input.setAttribute('aria-describedby', error.id);
        } else {
            input.removeAttribute('aria-invalid');
            input.removeAttribute('aria-describedby');
        }
    };

    const animated = new AnimatedDialog(dialog);

    return new Promise((resolve) => {
        form.addEventListener('submit', (event) => {
            event.preventDefault();
            if (!animated.isOpen) return;

            const problem = validationError(input) || (validate ? validate(input.value) : null);
            if (problem) {
                showError(problem);
                input.focus();
                return;
            }

            showError(null);
            animated.close('confirm');
        });

        input.addEventListener('input', () => {
            if (!error.hidden) showError(null);
        });

        // Entrée dans un champ multiligne : retour à la ligne ; Ctrl/Cmd + Entrée valide
        if (multiline) {
            input.addEventListener('keydown', (event) => {
                if (event.key === 'Enter' && (event.ctrlKey || event.metaKey)) {
                    event.preventDefault();
                    form.requestSubmit();
                }
            });
        }

        dialog.addEventListener('bip:dialog:close', (event) => {
            resolve(event.detail.returnValue === 'confirm' ? input.value : null);
            animated.destroy();
            dialog.remove();
        }, { once: true });

        animated.open(trigger);
        input.focus();
        input.select?.();
    });
}

function validationError(input) {
    if (input.required && input.value.trim() === '') {
        return label('required');
    }
    if (typeof input.checkValidity === 'function' && !input.checkValidity()) {
        return input.validationMessage || label('required');
    }
    return null;
}
