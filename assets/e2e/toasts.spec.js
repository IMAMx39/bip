import { expect, test } from '@playwright/test';
import { expectSamePage, markPage, open, toast, toasts } from './helpers.js';
import { KEEP_PAGE_URL } from '../playwright.config.js';

test.describe('toasts', () => {
    test('les toasts et les flashes en session s\'affichent après une redirection Turbo', async ({ page }) => {
        await open(page, '/fr/');
        await markPage(page);

        await page.click('#save');

        await expect(toast(page, 'Facture validée')).toBeVisible();
        await expect(toast(page, 'Facture validée')).toContainText('Envoyée à compta@client.fr');
        await expect(toast(page, 'Stock bas')).toBeVisible();
        await expect(toast(page, 'Stock bas')).toHaveClass(/bip-toast--warning/);
        await expectSamePage(page);
    });

    test('un formulaire dans un Turbo Frame affiche ses toasts, une seule fois', async ({ page }) => {
        await open(page, '/fr/');
        await markPage(page);

        await page.click('#frame-save');

        await expect(toast(page, 'Facture validée')).toHaveCount(1);
        await expect(toast(page, 'Stock bas')).toHaveCount(1);
        await page.click('#nav-other'); // déjà lus : la page suivante ne les répète pas
        await expect(page).toHaveURL(/autre/);
        await expect(toasts(page)).toHaveCount(2);
        await expectSamePage(page);
    });

    test('un toast reçu pendant un rendu Turbo a sa hauteur normale', async ({ page }) => {
        await open(page, '/fr/');
        await page.click('#save');

        const el = toast(page, 'Facture validée');
        await expect(el).toBeVisible();
        await expect.poll(async () => (await el.boundingBox())?.height ?? 0).toBeGreaterThan(40);
    });

    test('un toast en cours survit à une navigation Turbo Drive', async ({ page }) => {
        await open(page, '/fr/');
        await markPage(page);

        await page.click('[data-e2e="persistent"]');
        await expect(toast(page, 'Reste affiché')).toBeVisible();

        await page.click('#nav-other');
        await expect(page.locator('h1')).toHaveText('Autre page');
        await expect(toast(page, 'Reste affiché')).toBeVisible();
        await expectSamePage(page);
    });

    test('un toast de chargement se transforme sur place en succès', async ({ page }) => {
        await open(page, '/fr/');

        await page.click('[data-e2e="morph"]');
        await expect(toast(page, 'Génération du PDF…')).toBeVisible();
        await expect(toasts(page)).toHaveCount(1);

        await expect(toast(page, 'PDF prêt')).toBeVisible();
        await expect(toast(page, 'PDF prêt')).toHaveClass(/bip-toast--success/);
        await expect(toasts(page)).toHaveCount(1);
    });

    test('un toast transformé a la même taille que le même toast affiché directement', async ({ page }) => {
        await page.emulateMedia({ reducedMotion: 'reduce' }); // tailles finales posées sans animation
        await open(page, '/fr/');

        // Plusieurs textes : la largeur d'un texte est rarement un nombre entier de pixels
        const sizes = await page.evaluate((titles) => titles.map((title, i) => {
            const show = (data) => window.dispatchEvent(new CustomEvent('bip:toast', { detail: { duration: null, ...data } }));
            const linesHeight = (id) => document.querySelector(`.bip-toast[data-id="${id}"] .bip-toast__body`).offsetHeight;
            const data = { type: 'success', title, actions: [{ label: 'Ouvrir', url: '/' }] };

            show({ ...data, id: `direct-${i}` });
            show({ id: `morph-${i}`, type: 'loading', title: '…' });
            show({ ...data, id: `morph-${i}` });

            return { title, direct: linesHeight(`direct-${i}`), morph: linesHeight(`morph-${i}`) };
        }), ['PDF prêt', 'Facture validée', 'Commande enregistrée', 'Export prêt à télécharger', 'Stock bas', 'Nouvelle version disponible', 'Import terminé', 'Lignes restaurées']);

        for (const { title, direct, morph } of sizes) {
            expect(morph, title).toBe(direct);
        }
    });

    test('une réponse Turbo Stream affiche un toast sans changer de page', async ({ page }) => {
        await open(page, '/fr/');
        await markPage(page);

        await page.click('#stream');

        await expect(toast(page, 'Ajouté au panier')).toBeVisible();
        await expect(page).toHaveURL(/\/fr\/$/);
        await expectSamePage(page);
    });

    test('après un changement de langue, le premier toast a les libellés de la nouvelle page', async ({ page }) => {
        await open(page, '/fr/');
        await markPage(page);

        await page.click('#nav-english');

        await expect(page).toHaveURL(/\/en\/$/);
        await expect(toast(page, 'Flash').locator('.bip-toast__close')).toHaveAttribute('aria-label', 'Close');
        await expectSamePage(page);
    });

    test('les liens d\'action des toasts ne sont pas préchargés au survol', async ({ page }) => {
        await open(page, '/fr/');
        const requested = [];
        page.on('request', (request) => requested.push(new URL(request.url()).pathname));

        // Contrôle : un lien ordinaire est bien préchargé par Turbo au survol
        await page.hover('#nav-other');
        await expect.poll(() => requested.includes('/fr/autre')).toBe(true);

        await page.click('#nav-action');
        const action = toast(page, 'Vous agissez en tant que Paul').getByRole('link', { name: 'Quitter' });
        await expect(action).toBeVisible();

        await action.hover();
        await page.waitForTimeout(500);
        expect(requested).not.toContain('/fr/cible-action');
    });

    for (const [status, message] of [[401, 'Votre session a expiré'], [403, 'Vous n\'avez pas l\'autorisation']]) {
        test(`une erreur ${status} en HTML sur un formulaire garde la page et affiche un toast`, async ({ page }) => {
            await open(page, '/fr/');
            await markPage(page);

            await page.fill(`#note-${status}`, 'saisie à garder');
            await page.click(`#error-${status}`);

            await expect(toasts(page).filter({ hasText: message })).toBeVisible();
            await expect(page.locator('h1')).toHaveText('Accueil');
            await expect(page.locator(`#note-${status}`)).toHaveValue('saisie à garder');
            await expectSamePage(page);
        });
    }

    test('en mode debug, une erreur 500 laisse Turbo afficher la page d\'exception', async ({ page }) => {
        await open(page, '/fr/');

        await page.click('#error-500');

        await expect(page.locator('h1')).toHaveText('Page d\'erreur 500');
    });

    test('avec keep_page: true (production), une erreur 500 garde la page et affiche un toast', async ({ page }) => {
        await open(page, `${KEEP_PAGE_URL}/fr/`);
        await markPage(page);

        await page.fill('#note-500', 'saisie à garder');
        await page.click('#error-500');

        await expect(toasts(page).filter({ hasText: 'Une erreur est survenue' })).toBeVisible();
        await expect(page.locator('h1')).toHaveText('Accueil');
        await expect(page.locator('#note-500')).toHaveValue('saisie à garder');
        await expectSamePage(page);
    });
});
