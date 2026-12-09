import { test, expect } from '@playwright/test';

/** Arranque web básico; los flujos de negocio tendrán sus propias pruebas. */
test('RNF-004 loads the local application without browser errors', async ({ page }) => {
    const errors: string[] = [];
    page.on('pageerror', error => errors.push(error.message));
    page.on('console', message => {
        if (message.type() === 'error') {
            errors.push(message.text());
        }
    });

    const response = await page.goto('/');

    expect(response?.status()).toBe(200);
    await expect(page).toHaveURL(/\/login$/);
    await expect(page).toHaveTitle("Ingresar — Comercial's Valerio");
    await expect(page.locator('body')).toBeVisible();
    expect(await page.locator('link[rel="stylesheet"]').count()).toBeGreaterThan(0);
    expect(errors).toEqual([]);
    await expect(page.getByLabel('Usuario')).toBeVisible();
    await expect(page.getByRole('heading', { name: 'Ingresar' })).toBeVisible();
});

test('RNF-002 exposes the Laravel health response', async ({ request }) => {
    const response = await request.get('/up');

    expect(response.status()).toBe(200);
});

test('RF-001 shows the login form and protects the dashboard', async ({ page }) => {
    await page.goto('/dashboard');
    await expect(page).toHaveURL(/\/login$/);
    await expect(page.getByLabel('Usuario')).toBeVisible();
    await expect(page.getByLabel('Contraseña')).toBeVisible();
    await expect(page.getByRole('button', { name: 'Entrar' })).toBeVisible();
    await expect(page.getByRole('link', { name: 'Metis' })).toBeVisible();
    const password = page.getByLabel('Contraseña');
    await password.fill('clave-de-prueba');
    await page.getByRole('button', { name: 'Mostrar' }).click();
    await expect(password).toHaveAttribute('type', 'text');
    await expect(page.getByRole('button', { name: 'Ocultar' })).toHaveAttribute('aria-pressed', 'true');
    await page.getByRole('button', { name: 'Ocultar' }).click();
    await expect(password).toHaveAttribute('type', 'password');
});

test('RNF-004 conserva el tema Metis tras recargar el login', async ({ page }) => {
    await page.emulateMedia({ colorScheme: 'light' });
    await page.goto('/login');
    const document = page.locator('html');
    await expect(document).toHaveAttribute('data-bs-theme', 'light');
    await page.getByRole('button', { name: 'Activar tema oscuro' }).click();
    await expect(document).toHaveAttribute('data-bs-theme', 'dark');
    await page.reload();
    await expect(document).toHaveAttribute('data-bs-theme', 'dark');
    await page.getByRole('button', { name: 'Activar tema claro' }).click();
    await expect(document).toHaveAttribute('data-bs-theme', 'light');
});
