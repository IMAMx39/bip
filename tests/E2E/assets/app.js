// Point d'entrée de l'application de bout en bout. Les contrôleurs sont enregistrés à la main
// sous les mêmes identifiants que ceux que StimulusBundle leur donne dans un projet.
import '@hotwired/turbo';
import { Application } from '@hotwired/stimulus';
import { toast } from '@imamx95/bip';
import '@imamx95/bip/styles/bip.css';
import ToasterController from '@imamx95/bip/controllers/toaster_controller.js';
import DialogController from '@imamx95/bip/controllers/dialog_controller.js';
import ConfirmController from '@imamx95/bip/controllers/confirm_controller.js';
import AlertController from '@imamx95/bip/controllers/alert_controller.js';

const app = Application.start();
app.register('imamx95--bip--toaster', ToasterController);
app.register('imamx95--bip--dialog', DialogController);
app.register('imamx95--bip--confirm', ConfirmController);
app.register('imamx95--bip--alert', AlertController);

// Délégation : les boutons survivent aux rendus Turbo
document.addEventListener('click', (event) => {
    const target = event.target.closest('[data-e2e]');
    if (!target) return;

    if (target.dataset.e2e === 'morph') {
        toast.loading('Génération du PDF…', { id: 'pdf' });
        setTimeout(() => toast.success('PDF prêt', { id: 'pdf' }), 400);
    }
    if (target.dataset.e2e === 'persistent') {
        toast.info('Reste affiché', { duration: null });
    }
});
