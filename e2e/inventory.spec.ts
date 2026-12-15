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
    await page.getByLabel('Presentación', { exact: true }).selectOption({ label: '0,25 kg' });
    await page.getByLabel('Número de presentaciones').fill('4');
    await expect(page.getByText('Equivale a 1 kg.')).toBeVisible();
    await page.getByRole('button', { name: 'Registrar ingreso' }).click();
    await expect(page.getByText('Ingreso de stock registrado.')).toBeVisible();

    await page.getByRole('main').getByRole('link', { name: 'Ver movimientos', exact: true }).click();
    await page.getByLabel('Producto', { exact: true }).selectOption({ label: '[Prueba] Quinua' });
    await page.getByLabel('Tipo', { exact: true }).selectOption({ label: 'Entrada' });
    await expect(page).toHaveURL(url => url.searchParams.has('product') && url.searchParams.get('type') === 'Entry');
    await expect(page.getByRole('table')).toContainText('[Prueba] Quinua');
    await expect(page.getByRole('table')).not.toContainText('Tela de algodón');
    expect(await page.evaluate(() => document.documentElement.scrollWidth > innerWidth)).toBe(false);

    await page.goto('/admin/inventory/alerts');
    const alertSearch = page.getByRole('searchbox', { name: 'Buscar producto' });
    const alertStatus = page.getByLabel('Estado', { exact: true });
    const alerts = page.getByRole('table', { name: 'Registro de alertas' });
    const pendingProduct = await alerts.getByRole('row').filter({ hasText: 'Pendiente' }).first().getByRole('rowheader').textContent() ?? '';
    await alertSearch.fill(pendingProduct);
    await alertStatus.selectOption('pending');
    await expect(page).toHaveURL(url => url.searchParams.get('q') === pendingProduct && url.searchParams.get('status') === 'pending');
    await expect(alerts.getByRole('row')).toHaveCount(2);
    await expect(alerts.getByRole('rowheader')).toHaveText(pendingProduct);
    await page.getByRole('link', { name: 'Limpiar', exact: true }).click();
    await expect(page).toHaveURL(/\/admin\/inventory\/alerts$/);
    await expect(alertSearch).toHaveValue('');
    await expect(alertStatus).toHaveValue('');
});
