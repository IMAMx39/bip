import { expect, test } from '@playwright/test';
import { confirmDialog, expectSamePage, forbidNativeDialogs, markPage, open, toast, toasts } from './helpers.js';

test.beforeEach(({ page }) => forbidNativeDialogs(page));

/** Compte les envois POST vers une route. */
function countPosts(page, path) {
    const counter = { value: 0 };
    page.on('request', (request) => {
        if (request.method() === 'POST' && new URL(request.url()).pathname === path) counter.value++;
    });
    return counter;
}

test.describe('data-turbo-confirm', () => {
    test('utilise le dialogue Bip au lieu de confirm()', async ({ page }) => {
        await open(page, '/fr/');
        const posts = countPosts(page, '/fr/supprimer');

        await page.click('#turbo-confirm');
        await expect(confirmDialog(page)).toContainText('Supprimer ce devis ?');
        await expect(confirmDialog(page).locator('[data-bip-dismiss="confirm"].bip-button--danger')).toBeVisible();

        await confirmDialog(page).locator('[data-bip-dismiss="cancel"].bip-button').click();
        await expect(confirmDialog(page)).toHaveCount(0);
        expect(posts.value).toBe(0);

        await page.click('#turbo-confirm');
        await confirmDialog(page).locator('[data-bip-dismiss="confirm"].bip-button').click();
        await expect(toast(page, 'Devis supprimé')).toBeVisible();
        expect(posts.value).toBe(1);
    });
});

test.describe('data-bip-confirm', () => {
    test('confirme un formulaire avec Turbo, et ne l\'envoie qu\'une fois', async ({ page }) => {
        await open(page, '/fr/');
        await markPage(page);
        const posts = countPosts(page, '/fr/supprimer');

        await page.click('#bip-confirm');
        await expect(confirmDialog(page)).toContainText('Supprimer le client ?');
        const ok = confirmDialog(page).locator('[data-bip-dismiss="confirm"].bip-button');
        await expect(ok).toHaveText('Supprimer');
        await expect(ok).toHaveClass(/bip-button--danger/);
        expect(posts.value).toBe(0);

        await ok.click();
        await expect(toast(page, 'Devis supprimé')).toBeVisible();
        await expect(toasts(page)).toHaveCount(1);
        expect(posts.value).toBe(1);
        await expectSamePage(page);
    });

    test('n\'envoie rien si on annule', async ({ page }) => {
        await open(page, '/fr/');
        const posts = countPosts(page, '/fr/supprimer');

        await page.click('#bip-confirm');
        await page.keyboard.press('Escape');

        await expect(confirmDialog(page)).toHaveCount(0);
        await page.waitForTimeout(300);
        expect(posts.value).toBe(0);
        await expect(toasts(page)).toHaveCount(0);
    });

    test('confirme un lien, suivi ensuite par Turbo', async ({ page }) => {
        await open(page, '/fr/');
        await markPage(page);

        await page.click('#bip-confirm-link');
        await expect(confirmDialog(page)).toContainText('Quitter la page ?');
        await expect(page.locator('h1')).toHaveText('Accueil');

        await confirmDialog(page).locator('[data-bip-dismiss="confirm"].bip-button').click();
        await expect(page.locator('h1')).toHaveText('Autre page');
        await expectSamePage(page);
    });

    test('fonctionne encore après une navigation Turbo', async ({ page }) => {
        await open(page, '/fr/');
        await page.click('#nav-other');
        await expect(page.locator('h1')).toHaveText('Autre page');
        await page.click('#nav-home');
        await expect(page.locator('h1')).toHaveText('Accueil');
        // Turbo affiche d'abord la page qu'il a en cache (aperçu), puis la remplace par la réponse
        // du serveur : un clic pendant l'aperçu ouvrirait un dialogue aussitôt effacé
        await expect(page.locator('html')).not.toHaveAttribute('data-turbo-preview');

        await page.click('#bip-confirm');
        await expect(confirmDialog(page)).toContainText('Supprimer le client ?');
    });
});
