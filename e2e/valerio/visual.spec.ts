import { expect, test } from '@playwright/test';

test.beforeEach(async ({ page }, testInfo) => {
    test.skip(testInfo.project.name !== 'visual-chromium', 'Usa el proyecto de comparaciones visuales.');
    await page.goto('/login');
    await page.getByLabel('Usuario').fill('e2e-admin');
    await page.getByLabel('Contraseña').fill('password');
    await page.getByRole('button', { name: 'Entrar' }).click();
    await expect(page).toHaveURL(/\/dashboard$/);
    await expect(page.locator('[data-stock-chart] .apexcharts-canvas')).toBeVisible();
    await page.goto('/sales/create?metis_demo=1');
    await expect(page.getByRole('button', { name: 'Agregar Arroz de 1 kg', exact: true })).toBeVisible();
    await page.evaluate(() => document.fonts.ready);
});

test('RNF-004 compara caja de escritorio en claro y oscuro', async ({ page }) => {
    await page.getByRole('button', { name: 'Agregar Arroz de 1 kg', exact: true }).click();
    await page.getByRole('button', { name: 'Agregar Quinua', exact: true }).click();
    await page.getByRole('dialog', { name: 'Elige una presentación' }).getByRole('button', { name: 'Agregar a la venta' }).click();
    await page.getByRole('button', { name: 'Efectivo', exact: true }).click();
    await page.locator('.pos-catalog').evaluate(panel => panel.scrollTop = 0);
    await page.mouse.move(1, 1);
    await expect(page).toHaveScreenshot('valerio-pos-light.png', { animations: 'disabled', caret: 'hide' });

    await page.getByRole('button', { name: 'Activar tema oscuro' }).click();
    await expect(page.locator('html')).toHaveAttribute('data-bs-theme', 'dark');
    await page.mouse.move(1, 1);
    await expect(page).toHaveScreenshot('valerio-pos-dark.png', { animations: 'disabled', caret: 'hide' });
});

test('RNF-004 compara caja en una columna', async ({ page }) => {
    await page.setViewportSize({ width: 390, height: 844 });
    await expect(page).toHaveScreenshot('valerio-pos-mobile.png', { animations: 'disabled', caret: 'hide', fullPage: true });
});
