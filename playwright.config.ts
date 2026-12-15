import { randomBytes } from 'node:crypto';
import { defineConfig, devices } from '@playwright/test';

const port = 8765;
const baseURL = `http://127.0.0.1:${port}`;

/**
 * RNF-004: cada ejecución inicia su propio Laravel y lo cierra al terminar.
 * La clave efímera y los drivers de prueba evitan depender de servicios locales.
 * El servidor de pruebas crea una SQLite temporal con cuentas de prueba.
 */
export default defineConfig({
    testDir: './e2e',
    testIgnore: 'visual.spec.ts',
    fullyParallel: true,
    forbidOnly: !!process.env.CI,
    retries: process.env.CI ? 2 : 0,
    workers: process.env.CI ? 1 : undefined,
    reporter: [['list'], ['html', { open: 'never' }]],
    use: {
        baseURL,
        trace: 'retain-on-failure',
        screenshot: 'only-on-failure',
    },
    projects: [
        { name: 'chromium', use: { ...devices['Desktop Chrome'] } },
        { name: 'firefox', use: { ...devices['Desktop Firefox'] } },
        { name: 'webkit', use: { ...devices['Desktop Safari'] } },
        { name: 'tablet', use: { ...devices['iPad (gen 7)'], browserName: 'chromium' } },
    ],
    webServer: {
        command: `node e2e/support/serve.mjs ${port}`,
        url: `${baseURL}/up`,
        reuseExistingServer: false,
        timeout: 60_000,
        env: {
            APP_ENV: 'testing',
            APP_NAME: "Comercial's Valerio",
            APP_DEBUG: 'false',
            METIS_DEMO: 'true',
            APP_KEY: `base64:${randomBytes(32).toString('base64')}`,
            APP_URL: baseURL,
            CACHE_STORE: 'array',
            QUEUE_CONNECTION: 'sync',
            MAIL_MAILER: 'array',
        },
    },
});
