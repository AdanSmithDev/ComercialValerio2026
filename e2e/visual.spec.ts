import { expect, test } from '@playwright/test';

test('RNF-004 conserva la pantalla de acceso Metis', async ({ page }) => {
    await page.goto('/login');
    await expect(page.getByRole('heading', { name: 'Ingresar' })).toBeVisible();
    await page.evaluate(() => document.fonts.ready);
    await expect(page).toHaveScreenshot('login-light.png', {
        animations: 'disabled', caret: 'hide', fullPage: true,
    });
});

test('RNF-004 conserva el panel Metis con datos E2E', async ({ page }) => {
    await page.goto('/login');
    await page.getByLabel('Usuario').fill('e2e-admin');
    await page.getByLabel('Contraseña').fill('password');
    await page.getByRole('button', { name: 'Entrar' }).click();
    await expect(page).toHaveURL(/\/dashboard$/);
    await expect(page.getByText('Clientes registrados')).toBeVisible();
    await expect(page.locator('[data-dashboard-charts] .apexcharts-canvas')).toHaveCount(4);
    await expect(page.getByText('No hay ventas por categoría para este periodo.')).toBeVisible();
    await page.evaluate(() => document.fonts.ready);
    await page.addStyleTag({
        content: '#revenueChart .apexcharts-xaxis-label, #userGrowthChart .apexcharts-xaxis-label { opacity: 0 !important; }',
    });
    await expect(page).toHaveScreenshot('dashboard-light.png', {
        animations: 'disabled', caret: 'hide', fullPage: true,
    });
});
