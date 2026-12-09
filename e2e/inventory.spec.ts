import { expect, test } from '@playwright/test';

test('RF-027 y RNF-004 muestran el panel real y registran una entrada fraccionable desde Metis', async ({ page }, testInfo) => {
    test.setTimeout(90_000);
    if (testInfo.project.name === 'tablet') {
        await page.setViewportSize({ width: 390, height: 844 });
    }

    await page.goto('/login');
    await page.getByLabel('Usuario').fill('e2e-admin');
    await page.getByLabel('Contraseña').fill('password');
    await page.getByRole('button', { name: 'Entrar' }).click();
    await expect(page).toHaveURL(/\/dashboard$/);
    await expect(page.getByRole('heading', { name: 'Productos por modalidad' })).toBeVisible();
    await expect(page.locator('[data-stock-chart] .apexcharts-canvas')).toBeVisible();
    await expect(page.locator('body')).not.toHaveAttribute('data-metis-demo');

    await page.getByRole('link', { name: 'Ver inventario', exact: true }).click();
    await page.getByRole('link', { name: 'Ingresar stock de [Prueba] Quinua', exact: true }).click();
    await page.getByLabel('Presentación', { exact: true }).selectOption({ label: '0.2500 kg' });
    await page.getByLabel('Número de presentaciones').fill('4');
    await expect(page.getByText('Equivale a 1 kg.')).toBeVisible();
    await page.getByRole('button', { name: 'Registrar ingreso' }).click();
    await expect(page.getByText('Ingreso de stock registrado.')).toBeVisible();

    await page.getByRole('main').getByRole('link', { name: 'Ver movimientos', exact: true }).click();
    await page.getByLabel('Producto', { exact: true }).selectOption({ label: '[Prueba] Quinua' });
    await page.getByLabel('Tipo', { exact: true }).selectOption({ label: 'Entrada' });
    await page.getByRole('button', { name: 'Filtrar' }).click();
    await expect(page.getByRole('table')).toContainText('[Prueba] Quinua');
    await expect(page.getByRole('table')).not.toContainText('Tela de algodón');
    expect(await page.evaluate(() => document.documentElement.scrollWidth > innerWidth)).toBe(false);
});
