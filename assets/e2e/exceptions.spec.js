import { expect, test } from '@playwright/test';
import { expectSamePage, markPage, open, toast } from './helpers.js';

test.describe('exceptions métier', () => {
    test('un formulaire Turbo garde la page et sa saisie, et affiche le toast', async ({ page }) => {
        await open(page, '/fr/');
        await markPage(page);
        await page.fill('#quantity', '5');

        await page.click('#order');

        await expect(toast(page, 'Plus que 2 articles en stock.')).toBeVisible();
        await expect(toast(page, 'Plus que 2 articles en stock.')).toHaveClass(/bip-toast--warning/);
        await expect(page.locator('#quantity')).toHaveValue('5');
        await expectSamePage(page);
    });

    test('un formulaire sans Turbo revient sur la page précédente avec le toast', async ({ page }) => {
        await open(page, '/fr/');

        await page.click('#order-classic');

        await expect(page).toHaveURL(/\/fr\/$/);
        await expect(page.locator('h1')).toHaveText('Accueil');
        await expect(toast(page, 'Plus que 2 articles en stock.')).toBeVisible();
    });
});
