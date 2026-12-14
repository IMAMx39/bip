import { expect } from '@playwright/test';

export const toasts = (page) => page.locator('.bip-toast');
export const toast = (page, text) => page.locator('.bip-toast', { hasText: text });
export const confirmDialog = (page) => page.locator('dialog.bip-dialog[open]');

/**
 * Pose un marqueur sur window : il disparaît si la page est rechargée en entier.
 * Sert à vérifier qu'une navigation est bien passée par Turbo.
 */
export async function markPage(page) {
    await page.evaluate(() => { window.bipE2eMarker = true; });
}

export async function expectSamePage(page) {
    expect(await page.evaluate(() => window.bipE2eMarker === true)).toBe(true);
}

/** Ouvre une page et attend que le toaster soit connecté par Stimulus. */
export async function open(page, path) {
    await page.goto(path);
    await page.waitForFunction(() => document.querySelector('.bip-toaster')?.bipToaster !== undefined);
}

/** Refuse toute boîte native (confirm(), alert()…) : Bip doit les remplacer. */
export function forbidNativeDialogs(page) {
    page.on('dialog', (dialog) => {
        throw new Error(`Boîte native inattendue : ${dialog.type()} « ${dialog.message()} »`);
    });
}
