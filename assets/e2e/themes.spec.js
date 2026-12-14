import { readFileSync } from 'node:fs';
import { expect, test } from '@playwright/test';
import { open, toast } from './helpers.js';

const theme = (name) => readFileSync(new URL(`../src/styles/bip-${name}.css`, import.meta.url), 'utf8');

/** Affiche un toast persistant et renvoie ses styles calculés. */
async function showToast(page) {
    await page.click('[data-e2e="persistent"]');
    const el = toast(page, 'Reste affiché');
    await expect(el).toBeVisible();

    return el;
}

const style = (el, property) => el.evaluate((node, prop) => getComputedStyle(node)[prop], property);

test.describe('thème Bootstrap', () => {
    test('les toasts reprennent les variables de Bootstrap et son mode sombre', async ({ page }) => {
        await page.emulateMedia({ colorScheme: 'dark' });
        await open(page, '/fr/');
        await page.addStyleTag({ content: `
            :root { --bs-body-bg: #f0f0f0; --bs-body-color: #222222; --bs-border-radius-lg: 3px; }
            [data-bs-theme='dark'] { --bs-body-bg: #111111; --bs-body-color: #eeeeee; }
        ` });
        await page.addStyleTag({ content: theme('bootstrap') });
        const el = await showToast(page);

        // Le système est en sombre, mais la page Bootstrap est claire : le toast aussi
        expect(await style(el, 'backgroundColor')).toBe('rgb(240, 240, 240)');
        expect(await style(el, 'color')).toBe('rgb(34, 34, 34)');
        expect(await style(el, 'borderTopLeftRadius')).toBe('3px');

        await page.evaluate(() => document.documentElement.setAttribute('data-bs-theme', 'dark'));
        expect(await style(el, 'backgroundColor')).toBe('rgb(17, 17, 17)');
        expect(await style(el, 'color')).toBe('rgb(238, 238, 238)');
    });

    test('sans Bootstrap, les valeurs de repli s\'appliquent, et une variable se surcharge simplement', async ({ page }) => {
        await open(page, '/fr/');
        await page.addStyleTag({ content: theme('bootstrap') });
        await page.addStyleTag({ content: '.bip-toaster { --bip-radius: 0px; }' });
        const el = await showToast(page);

        expect(await style(el, 'backgroundColor')).toBe('rgb(255, 255, 255)');
        expect(await style(el, 'color')).toBe('rgb(33, 37, 41)');
        expect(await style(el, 'borderTopLeftRadius')).toBe('0px');
    });
});

test.describe('thème Tailwind', () => {
    test('les toasts reprennent les variables du thème Tailwind', async ({ page }) => {
        await page.emulateMedia({ colorScheme: 'light' });
        await open(page, '/fr/');
        await page.addStyleTag({ content: ':root { --color-white: #fefefe; --radius-xl: 5px; }' });
        await page.addStyleTag({ content: theme('tailwind') });
        const el = await showToast(page);

        expect(await style(el, 'backgroundColor')).toBe('rgb(254, 254, 254)');
        expect(await style(el, 'borderTopLeftRadius')).toBe('5px');

        // Classe dark de Tailwind
        await page.evaluate(() => document.documentElement.classList.add('dark'));
        expect(await style(el, 'backgroundColor')).toBe('rgb(24, 24, 27)');
    });

    test('le mode sombre suit le système, sauf avec la classe light', async ({ page }) => {
        await page.emulateMedia({ colorScheme: 'dark' });
        await open(page, '/fr/');
        await page.addStyleTag({ content: theme('tailwind') });
        const el = await showToast(page);

        expect(await style(el, 'backgroundColor')).toBe('rgb(24, 24, 27)');

        await page.evaluate(() => document.documentElement.classList.add('light'));
        expect(await style(el, 'backgroundColor')).toBe('rgb(255, 255, 255)');
    });
});
