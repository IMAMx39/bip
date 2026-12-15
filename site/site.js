import { Toaster, AnimatedDialog, confirm, prompt, setActiveToaster, setLabels, toast } from './assets/src/index.js';

// Shared by the English page (/) and the French page (/fr/): the texts follow <html lang>
const TEXTS = {
    en: {
        positionChanged: 'Position changed',
        soundOn: ['Sound is on', 'Try the Error and Warning buttons.'],
        copied: 'Copied to the clipboard',
        copyFailed: ['Unable to copy', 'Select the command by hand.'],
        samples: {
            success: ['Order saved', 'PO-2026-0412 · 3 lines'],
            error: ['Synchronization failed', 'The terminal did not respond.'],
            warning: ['Low stock', '4 units of ART-1188 left.'],
            info: ['New version available', ''],
        },
        saving: 'Saving…',
        invoice: ['Invoice INV-2026-118 validated', 'Sent to billing@example.com', 'Open'],
        importing: ['Importing products…', '240 products'],
        imported: '240 products imported',
        deleted: ['3 lines deleted', 'Undo', 'Lines restored'],
        validate: { title: 'Validate the invoice?', message: 'It can no longer be edited.', confirmLabel: 'Validate' },
        validated: 'Invoice validated',
        remove: { title: 'Delete this customer?', message: 'Their 42 quotes will be deleted.', confirmLabel: 'Delete' },
        removed: 'Customer deleted',
        kept: 'Deletion cancelled',
        refuse: { title: 'Refuse the quote', label: 'Reason for refusal', placeholder: 'E.g. price too high', confirmLabel: 'Refuse' },
        refused: 'Quote refused',
        contactCreated: 'Contact created',
        welcome: ['Loading Bip…', 'Welcome to Bip', 'Click the buttons of the demo.', 'See the demo'],
    },
    fr: {
        labels: { close: 'Fermer', dismiss: 'Masquer', confirm: 'Confirmer', cancel: 'Annuler', confirmTitle: 'Confirmer ?', required: 'Ce champ est obligatoire.' },
        positionChanged: 'Position modifiée',
        soundOn: ['Son activé', 'Essayez les boutons Erreur et Avertissement.'],
        copied: 'Copié dans le presse-papiers',
        copyFailed: ['Copie impossible', 'Sélectionnez la commande à la main.'],
        samples: {
            success: ['Commande enregistrée', 'BC-2026-0412 · 3 lignes'],
            error: ['Synchronisation échouée', 'Le terminal n\'a pas répondu.'],
            warning: ['Stock bas', 'Il reste 4 unités de ART-1188.'],
            info: ['Nouvelle version disponible', ''],
        },
        saving: 'Enregistrement…',
        invoice: ['Facture FA-2026-118 validée', 'Envoyée à compta@client.fr', 'Ouvrir'],
        importing: ['Import des articles…', '240 articles'],
        imported: '240 articles importés',
        deleted: ['3 lignes supprimées', 'Annuler', 'Lignes restaurées'],
        validate: { title: 'Valider la facture ?', message: 'Elle ne pourra plus être modifiée.', confirmLabel: 'Valider' },
        validated: 'Facture validée',
        remove: { title: 'Supprimer le client ?', message: 'Ses 42 devis seront supprimés.', confirmLabel: 'Supprimer' },
        removed: 'Client supprimé',
        kept: 'Suppression annulée',
        refuse: { title: 'Refuser le devis', label: 'Motif du refus', placeholder: 'Ex. : prix trop élevé', confirmLabel: 'Refuser' },
        refused: 'Devis refusé',
        contactCreated: 'Contact créé',
        welcome: ['Chargement de Bip…', 'Bienvenue sur Bip', 'Cliquez sur les boutons de la démo.', 'Voir la démo'],
    },
};
const t = TEXTS[document.documentElement.lang] ?? TEXTS.en;
if (t.labels) setLabels(t.labels); // English is the default language of the bundle

const $ = (selector) => document.querySelector(selector);

// --- Toaster and settings -----------------------------------------------------
const toaster = new Toaster($('#bip-toaster'));
setActiveToaster(toaster);

const settings = { position: 'bottom-right', stack: 'expanded', feedback: { sound: false, vibrate: false }, spring: { stiffness: 380, damping: 30 } };
// Equivalent configuration, displayed under the settings
const renderYaml = () => {
    const on = settings.feedback.sound;
    $('#settings-yaml code').textContent = [
        'bip:',
        `    position: ${settings.position}`,
        `    stack: ${settings.stack}`,
        '    feedback:',
        `        sound: ${on}`,
        `        vibrate: ${on}`,
        '    spring:',
        `        stiffness: ${settings.spring.stiffness}`,
        `        damping: ${settings.spring.damping}`,
    ].join('\n');
};
const applySettings = () => {
    toaster.configure(settings);
    renderYaml();
};
renderYaml();

$('#position').addEventListener('change', (e) => {
    toast.clear();
    settings.position = e.target.value;
    applySettings();
    toast.info(t.positionChanged, { description: e.target.selectedOptions[0].textContent });
});

$('#stack').addEventListener('change', (e) => {
    settings.stack = e.target.value;
    applySettings();
    if (settings.stack === 'collapsed') {
        $('#burst').click();
    }
});

$('#feedback').addEventListener('change', (e) => {
    const on = e.target.value === 'on';
    settings.feedback = { sound: on, vibrate: on };
    applySettings();
    if (on) toast.success(t.soundOn[0], { description: t.soundOn[1] });
});

for (const key of ['stiffness', 'damping']) {
    $(`#${key}`).addEventListener('input', (e) => {
        settings.spring[key] = Number(e.target.value);
        $(`#${key}-out`).textContent = e.target.value;
        applySettings();
    });
}

// --- Theme --------------------------------------------------------------------
$('#theme').addEventListener('click', () => {
    const next = document.documentElement.dataset.theme === 'dark' ? 'light' : 'dark';
    document.documentElement.dataset.theme = next;
    localStorage.setItem('bip-theme', next);
});

// --- Copy the command ---------------------------------------------------------
document.querySelectorAll('[data-copy]').forEach((button) => button.addEventListener('click', async () => {
    try {
        await navigator.clipboard.writeText(button.dataset.copy);
        toast.success(t.copied, { id: 'copy', description: button.dataset.copy });
    } catch {
        toast.error(t.copyFailed[0], { id: 'copy', description: t.copyFailed[1] });
    }
}));

// --- Toasts -------------------------------------------------------------------
document.querySelectorAll('[data-type]').forEach((button) => button.addEventListener('click', () => {
    const [title, description] = t.samples[button.dataset.type];
    toast({ type: button.dataset.type, title, description });
}));

const wait = (ms) => new Promise((resolve) => setTimeout(resolve, ms));

$('#morph').addEventListener('click', () => toast.promise(wait(1400), {
    loading: t.saving,
    success: {
        title: t.invoice[0],
        description: t.invoice[1],
        actions: [{ label: t.invoice[2], url: '#demo' }],
    },
}));

$('#progress').addEventListener('click', () => {
    const id = toast.loading(t.importing[0], { progress: 0, description: t.importing[1] });
    let percent = 0;
    const timer = setInterval(() => {
        percent += 10;
        if (percent < 100) {
            toast.progress(id, percent);
            return;
        }
        clearInterval(timer);
        toast.success(t.imported, { id });
    }, 250);
});

$('#undo').addEventListener('click', () => toast.info(t.deleted[0], {
    actions: [{ label: t.deleted[1], onClick: () => toast.success(t.deleted[2]) }],
}));

$('#burst').addEventListener('click', () => {
    const types = ['success', 'info', 'warning', 'error', 'success', 'info'];
    types.forEach((type, i) => setTimeout(() => {
        const [title, description] = t.samples[type];
        toast({ type, title, description });
    }, i * 120));
});

$('#clear').addEventListener('click', () => toast.clear());

// --- Dialogs ------------------------------------------------------------------
$('#confirm').addEventListener('click', async (e) => {
    const ok = await confirm({
        ...t.validate,
        trigger: e.currentTarget,
    });
    if (ok) toast.success(t.validated);
});

$('#danger').addEventListener('click', async (e) => {
    const ok = await confirm({
        ...t.remove,
        danger: true,
        trigger: e.currentTarget,
    });
    toast.info(ok ? t.removed : t.kept);
});

$('#prompt').addEventListener('click', async (e) => {
    const reason = await prompt({
        ...t.refuse,
        required: true,
        multiline: true,
        trigger: e.currentTarget,
    });
    if (reason !== null) toast.info(t.refused, { description: reason });
});

const contact = new AnimatedDialog($('#contact'));
$('#open-dialog').addEventListener('click', (e) => contact.open(e.currentTarget));
$('#contact').addEventListener('bip:dialog:close', (e) => {
    if (e.detail.returnValue === 'save') toast.success(t.contactCreated);
});

// --- Code tabs ----------------------------------------------------------------
document.querySelectorAll('[data-tab]').forEach((tab) => tab.addEventListener('click', () => {
    document.querySelectorAll('[data-tab]').forEach((other) => other.setAttribute('aria-selected', String(other === tab)));
    document.querySelectorAll('[data-panel]').forEach((p) => { p.hidden = p.dataset.panel !== tab.dataset.tab; });
}));

// --- Welcome ------------------------------------------------------------------
setTimeout(() => {
    const id = toast.loading(t.welcome[0], { id: 'welcome' });
    setTimeout(() => toast.success(t.welcome[1], {
        id,
        description: t.welcome[2],
        actions: [{ label: t.welcome[3], url: 'https://bip-lab.up.railway.app/' }],
    }), 1100);
}, 500);
