import { Toaster, AnimatedDialog, confirm, prompt, setActiveToaster, setLabels, toast } from './assets/src/index.js';

setLabels({ close: 'Fermer', dismiss: 'Masquer', confirm: 'Confirmer', cancel: 'Annuler', confirmTitle: 'Confirmer ?', required: 'Ce champ est obligatoire.' });

const $ = (selector) => document.querySelector(selector);

// --- Toaster et réglages ------------------------------------------------------
const toaster = new Toaster($('#bip-toaster'));
setActiveToaster(toaster);

const settings = { position: 'bottom-right', stack: 'expanded', feedback: { sound: false, vibrate: false }, spring: { stiffness: 380, damping: 30 } };
// Configuration équivalente, affichée sous les réglages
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
    toast.info('Position modifiée', { description: e.target.selectedOptions[0].textContent });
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
    if (on) toast.success('Son activé', { description: 'Essayez les boutons Erreur et Avertissement.' });
});

for (const key of ['stiffness', 'damping']) {
    $(`#${key}`).addEventListener('input', (e) => {
        settings.spring[key] = Number(e.target.value);
        $(`#${key}-out`).textContent = e.target.value;
        applySettings();
    });
}

// --- Thème --------------------------------------------------------------------
$('#theme').addEventListener('click', () => {
    const next = document.documentElement.dataset.theme === 'dark' ? 'light' : 'dark';
    document.documentElement.dataset.theme = next;
    localStorage.setItem('bip-theme', next);
});

// --- Copier la commande -------------------------------------------------------
document.querySelectorAll('[data-copy]').forEach((button) => button.addEventListener('click', async () => {
    try {
        await navigator.clipboard.writeText(button.dataset.copy);
        toast.success('Copié dans le presse-papiers', { id: 'copy', description: button.dataset.copy });
    } catch {
        toast.error('Copie impossible', { id: 'copy', description: 'Sélectionnez la commande à la main.' });
    }
}));

// --- Toasts -------------------------------------------------------------------
const samples = {
    success: ['Commande enregistrée', 'BC-2026-0412 · 3 lignes'],
    error: ['Synchronisation échouée', 'Le terminal n\'a pas répondu.'],
    warning: ['Stock bas', 'Il reste 4 unités de ART-1188.'],
    info: ['Nouvelle version disponible', ''],
};

document.querySelectorAll('[data-type]').forEach((button) => button.addEventListener('click', () => {
    const [title, description] = samples[button.dataset.type];
    toast({ type: button.dataset.type, title, description });
}));

const wait = (ms) => new Promise((resolve) => setTimeout(resolve, ms));

$('#morph').addEventListener('click', () => toast.promise(wait(1400), {
    loading: 'Enregistrement…',
    success: {
        title: 'Facture FA-2026-118 validée',
        description: 'Envoyée à compta@client.fr',
        actions: [{ label: 'Ouvrir', url: '#demo' }],
    },
}));

$('#progress').addEventListener('click', () => {
    const id = toast.loading('Import des articles…', { progress: 0, description: '240 articles' });
    let percent = 0;
    const timer = setInterval(() => {
        percent += 10;
        if (percent < 100) {
            toast.progress(id, percent);
            return;
        }
        clearInterval(timer);
        toast.success('240 articles importés', { id });
    }, 250);
});

$('#undo').addEventListener('click', () => toast.info('3 lignes supprimées', {
    actions: [{ label: 'Annuler', onClick: () => toast.success('Lignes restaurées') }],
}));

$('#burst').addEventListener('click', () => {
    const types = ['success', 'info', 'warning', 'error', 'success', 'info'];
    types.forEach((type, i) => setTimeout(() => {
        const [title, description] = samples[type];
        toast({ type, title, description });
    }, i * 120));
});

$('#clear').addEventListener('click', () => toast.clear());

// --- Dialogues ----------------------------------------------------------------
$('#confirm').addEventListener('click', async (e) => {
    const ok = await confirm({
        title: 'Valider la facture ?',
        message: 'Elle ne pourra plus être modifiée.',
        confirmLabel: 'Valider',
        trigger: e.currentTarget,
    });
    if (ok) toast.success('Facture validée');
});

$('#danger').addEventListener('click', async (e) => {
    const ok = await confirm({
        title: 'Supprimer le client ?',
        message: 'Ses 42 devis seront supprimés.',
        confirmLabel: 'Supprimer',
        danger: true,
        trigger: e.currentTarget,
    });
    toast.info(ok ? 'Client supprimé' : 'Suppression annulée');
});

$('#prompt').addEventListener('click', async (e) => {
    const reason = await prompt({
        title: 'Refuser le devis',
        label: 'Motif du refus',
        placeholder: 'Ex. : prix trop élevé',
        required: true,
        multiline: true,
        confirmLabel: 'Refuser',
        trigger: e.currentTarget,
    });
    if (reason !== null) toast.info('Devis refusé', { description: reason });
});

const contact = new AnimatedDialog($('#contact'));
$('#open-dialog').addEventListener('click', (e) => contact.open(e.currentTarget));
$('#contact').addEventListener('bip:dialog:close', (e) => {
    if (e.detail.returnValue === 'save') toast.success('Contact créé');
});

// --- Onglets de code ----------------------------------------------------------
document.querySelectorAll('[data-tab]').forEach((tab) => tab.addEventListener('click', () => {
    document.querySelectorAll('[data-tab]').forEach((t) => t.setAttribute('aria-selected', String(t === tab)));
    document.querySelectorAll('[data-panel]').forEach((p) => { p.hidden = p.dataset.panel !== tab.dataset.tab; });
}));

// --- Accueil ------------------------------------------------------------------
setTimeout(() => {
    const id = toast.loading('Chargement de Bip…', { id: 'welcome' });
    setTimeout(() => toast.success('Bienvenue sur Bip', {
        id,
        description: 'Cliquez sur les boutons de la démo.',
        actions: [{ label: 'Voir la démo', url: 'https://bip-lab.up.railway.app/' }],
    }), 1100);
}, 500);
