import { confirm } from './dialog.js';
import { label } from './labels.js';

/**
 * Confirmation déclarative, sans contrôleur Stimulus ni Turbo :
 *
 *     <form method="post" action="…"
 *           data-bip-confirm="Supprimer le client ?"
 *           data-bip-confirm-message="Ses devis et contacts seront supprimés."
 *           data-bip-confirm-label="Supprimer"
 *           data-bip-confirm-danger>
 *
 * Fonctionne sur un formulaire, un bouton d'envoi, un lien ou n'importe quel élément cliquable.
 * Les écouteurs sont posés une seule fois sur window, en capture : ils passent avant Turbo
 * et couvrent aussi le HTML ajouté plus tard (Turbo Stream, Live Component, JavaScript).
 */

let installed = false;

/** Vrai pendant qu'on rejoue un clic ou un envoi confirmé : il doit passer sans redemander. */
let replaying = false;

export function installConfirmAttributes() {
    if (installed) return;
    window.addEventListener('click', onClick, true);
    window.addEventListener('submit', onSubmit, true);
    installed = true;
}

/** Réservé aux tests. */
export function uninstallConfirmAttributes() {
    window.removeEventListener('click', onClick, true);
    window.removeEventListener('submit', onSubmit, true);
    installed = false;
    replaying = false;
}

function onClick(event) {
    if (replaying || event.defaultPrevented || !(event.target instanceof Element)) return;

    const element = event.target.closest('[data-bip-confirm]');
    // Formulaires et boutons d'envoi : traités à l'envoi, pour couvrir aussi Entrée et requestSubmit()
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
        // Présence de l'attribut, comme data-turbo-confirm-danger ; "false" le désactive (pratique en Twig)
        danger: data.bipConfirmDanger !== undefined && data.bipConfirmDanger !== 'false',
        trigger,
    });
}

/** Le clic de click() et l'envoi de requestSubmit() sont synchrones : le drapeau suffit. */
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
