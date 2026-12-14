import { defineConfig, devices } from '@playwright/test';

// Tests de bout en bout : une petite application Symfony (tests/E2E) servie par `php -S`,
// avec AssetMapper, Turbo et les contrôleurs Stimulus du bundle, dans un vrai navigateur.
const port = Number(process.env.BIP_E2E_PORT ?? 8123);
/** Second serveur, avec bip.auto_errors.keep_page: true (comportement de production). */
export const KEEP_PAGE_URL = `http://127.0.0.1:${port + 1}`;

export default defineConfig({
    testDir: './e2e',
    fullyParallel: false,
    workers: 1, // une seule application, une seule session PHP par contexte : rien à gagner en parallèle
    forbidOnly: !!process.env.CI,
    retries: process.env.CI ? 1 : 0,
    reporter: process.env.CI ? [['list'], ['html', { open: 'never' }]] : 'list',
    use: {
        baseURL: `http://127.0.0.1:${port}`,
        trace: 'retain-on-failure',
    },
    projects: [{ name: 'chromium', use: { ...devices['Desktop Chrome'] } }],
    webServer: [
        {
            command: `php -S 127.0.0.1:${port} -t ../tests/E2E/public ../tests/E2E/public/index.php`,
            url: `http://127.0.0.1:${port}/fr/`,
            reuseExistingServer: !process.env.CI,
            timeout: 60_000,
        },
        {
            command: `php -S 127.0.0.1:${port + 1} -t ../tests/E2E/public ../tests/E2E/public/index.php`,
            url: `${KEEP_PAGE_URL}/fr/`,
            env: { BIP_E2E_KEEP_PAGE: '1' },
            reuseExistingServer: !process.env.CI,
            timeout: 60_000,
        },
    ],
});
