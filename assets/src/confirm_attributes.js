import { confirm } from './dialog.js';
import { label } from './labels.js';

/**
 * Declarative confirmation, without any Stimulus controller or Turbo:
 *
 *     <form method="post" action="…"
 *           data-bip-confirm="Delete this customer?"
 *           data-bip-confirm-message="Their quotes and contacts will be deleted."
 *           data-bip-confirm-label="Delete"
 *           data-bip-confirm-danger>
 *
 * Works on a form, a submit button, a link or any clickable element.
 * The listeners are set only once on window, in the capture phase: they run before Turbo
 * and also cover HTML added later (Turbo Stream, Live Component, JavaScript).
 */

let installed = false;

/** True while a confirmed click or submission is being replayed: it must go through without asking again. */
let replaying = false;

export function installConfirmAttributes() {
    if (installed) return;
    window.addEventListener('click', onClick, true);
    window.addEventListener('submit', onSubmit, true);
    installed = true;
}

/** For tests only. */
export function uninstallConfirmAttributes() {
    window.removeEventListener('click', onClick, true);
    window.removeEventListener('submit', onSubmit, true);
    installed = false;
    replaying = false;
}

function onClick(event) {
    if (replaying || event.defaultPrevented || !(event.target instanceof Element)) return;

    const element = event.target.closest('[data-bip-confirm]');
    // Forms and submit buttons: handled on submit, to also cover Enter and requestSubmit()
    if (!element || element instanceof HTMLFormElement || isSubmitButton(element)) return;

    stop(event);
    ask(element, element).then((ok) => {
        if (ok) replay(() => element.click());
    });
}

function onSubmit(event) {
    if (replaying || event.defaultPrevented) return;

    const form = event.target;
    if (!(form instanceof HTMLFormElement)) return;

    const submitter = event.submitter ?? null;
    const source = submitter?.hasAttribute('data-bip-confirm')
        ? submitter
        : form.hasAttribute('data-bip-confirm') ? form : null;
    if (!source) return;

    stop(event);
    ask(source, submitter ?? form).then((ok) => {
        if (ok) replay(() => form.requestSubmit(submitter));
    });
}

function ask(source, trigger) {
    const data = source.dataset;

    return confirm({
        title: data.bipConfirm || label('confirmTitle'),
        message: data.bipConfirmMessage ?? '',
        confirmLabel: data.bipConfirmLabel || label('confirm'),
        cancelLabel: data.bipConfirmCancelLabel || label('cancel'),
        // Presence of the attribute, like data-turbo-confirm-danger; "false" disables it (handy in Twig)
        danger: data.bipConfirmDanger !== undefined && data.bipConfirmDanger !== 'false',
        trigger,
    });
}

/** The click of click() and the submission of requestSubmit() are synchronous: the flag is enough. */
function replay(action) {
    replaying = true;
    try {
        action();
    } finally {
        replaying = false;
    }
}

function stop(event) {
    event.preventDefault();
    event.stopImmediatePropagation();
}

function isSubmitButton(element) {
    return (element instanceof HTMLButtonElement || element instanceof HTMLInputElement)
        && (element.type === 'submit' || element.type === 'image')
        && element.form !== null;
}
