import { expect, test, type Page } from '@playwright/test';

async function signIn(page: Page) {
    await page.goto('/login');
    await page.getByLabel('Usuario').fill('e2e-admin');
    await page.getByLabel('Contraseña').fill('password');
    await page.getByRole('button', { name: 'Entrar' }).click();
    await expect(page).toHaveURL(/\/dashboard$/);
    await expect(page.getByText('Clientes registrados')).toBeVisible();
}

test('RNF-004 muestra los gráficos y las interacciones de la tabla de ventas', async ({ page }, testInfo) => {
    test.setTimeout(60_000);
    if (testInfo.project.name === 'tablet') await page.setViewportSize({ width: 390, height: 844 });
    await signIn(page);
    await page.goto('/sales?metis_demo=1');
    await expect(page.getByText('Demostración local.')).toBeVisible();
    const area = page.locator('.apexcharts-area-series path.apexcharts-area');
    await expect(area.first()).toBeAttached();
    await expect(page.locator('.apexcharts-yaxis-title').filter({ hasText: 'Importe (S/)' })).toBeAttached();
    await expect(page.getByText('83%', { exact: true })).toBeVisible();
    const pointsBefore = await area.first().getAttribute('d');
    const period = page.getByRole('button', { name: '30 días' });
    await period.click();
    await expect(period).toHaveAttribute('aria-pressed', 'true');
    await expect(area.first()).not.toHaveAttribute('d', pointsBefore ?? '');

    const table = page.getByRole('table', { name: 'Ventas', exact: true });
    await expect(table.getByText('VT-001')).toBeVisible();
    await page.getByRole('button', { name: 'Siguiente' }).click();
    await expect(table.getByText('VT-007')).toBeVisible();
    await page.getByLabel('Estado', { exact: true }).selectOption('cancelled');
    await expect(table.getByText('VT-002')).toBeVisible();
    await expect(table.getByText('VT-001')).toHaveCount(0);
    await table.getByRole('checkbox', { name: 'Seleccionar página' }).check();
    await expect(page.getByText('4 seleccionados')).toBeVisible();
    await table.getByRole('button', { name: 'Acciones de VT-002' }).click();
    await table.getByRole('button', { name: 'Ver detalle' }).click();
    const dialog = page.getByRole('dialog', { name: 'Detalle de demostración' });
    await expect(dialog.getByText('VT-002').first()).toBeVisible();
    await dialog.getByRole('button', { name: 'Cerrar', exact: true }).last().click();
    await expect(dialog).toBeHidden();
});

test('RNF-004 usa la cuadrícula de Metis y conserva el borrador solo en memoria', async ({ page }) => {
    test.setTimeout(75_000);
    await signIn(page);
    await page.goto('/products?metis_demo=1');
    const grid = page.getByRole('button', { name: 'Cuadrícula' });
    await grid.click();
    await expect(grid).toHaveAttribute('aria-pressed', 'true');
    await expect(page.locator('.file-grid .file-item')).toHaveCount(6);
    await page.getByLabel('Orden de la cuadrícula').selectOption('1');
    await expect(page.locator('.file-grid .file-item').first()).toHaveAccessibleName('Detalle de Agua de mesa');
    await page.getByLabel('Orden de la cuadrícula').selectOption('0');
    await page.getByRole('button', { name: 'Detalle de Aceite vegetal' }).click();
    await expect(page.getByRole('dialog').getByText('Aceite vegetal')).toBeVisible();
    await page.getByRole('dialog').getByRole('button', { name: 'Cerrar', exact: true }).last().click();
    await expect(page.getByRole('dialog')).toBeHidden();

    await page.goto('/admin/products?metis_demo=1');
    await page.getByRole('button', { name: 'Nuevo producto' }).click();
    const form = page.getByRole('dialog', { name: 'Nuevo producto' });
    await form.getByLabel('Nombre', { exact: true }).fill('Producto de práctica');
    await form.getByLabel('Categoría').selectOption('Víveres');
    await form.getByLabel('Precio base').fill('12.50');
    await form.getByRole('button', { name: 'Validar muestra' }).click();
    await expect(form.getByText('Muestra validada en esta pantalla.')).toBeVisible();

    await page.goto('/sales?metis_demo=1');
    await page.getByRole('link', { name: 'Nueva venta' }).click();
    await expect(page).toHaveURL(/\/sales\/create\?metis_demo=1$/);
    await page.getByRole('button', { name: 'Agregar producto' }).click();
    const product = page.getByRole('dialog', { name: 'Agregar producto' });
    await product.getByLabel('Producto de prueba').selectOption('PR-001');
    await product.getByLabel('Cantidad de prueba').fill('2');
    await product.getByRole('button', { name: 'Agregar a la muestra' }).click();
    await expect(page.getByRole('row', { name: /Arroz extra.*10/ })).toBeVisible();
    await page.getByRole('button', { name: 'Revisar simulación' }).click();
    await expect(page.getByText(/Simulación completada/)).toBeVisible();
    await page.reload();
    await expect(page.getByRole('button', { name: 'Revisar simulación' })).toBeDisabled();
    expect((await page.goto('/sales'))?.status()).toBe(404);
    await expect(page.getByText('Demostración local.')).toHaveCount(0);
    await expect(page.getByText('VT-001')).toHaveCount(0);
});

test('RNF-004 monta las muestras sin errores JavaScript, NaN ni desbordamientos', async ({ page }, testInfo) => {
    test.setTimeout(100_000);
    if (testInfo.project.name === 'tablet') await page.setViewportSize({ width: 390, height: 844 });
    const errors: string[] = [];
    page.on('pageerror', error => errors.push(error.message));
    page.on('console', message => { if (message.type() === 'error') errors.push(message.text()); });
    await page.emulateMedia({ colorScheme: 'dark', reducedMotion: 'reduce' });
    await signIn(page);
    for (const [route, charts] of [
        ['/dashboard', 5], ['/customers', 0], ['/products', 2], ['/inventory', 2],
        ['/sales', 2], ['/orders', 2], ['/admin/employees', 2], ['/admin/categories', 0],
        ['/admin/products', 2], ['/admin/inventory/movements', 0], ['/admin/access-log', 0],
        ['/admin/reports/daily', 4], ['/admin/reports/monthly', 4], ['/admin/reports/rotation', 4],
        ['/admin/settings', 0],
    ] as const) {
        await page.goto(route + '?metis_demo=1');
        await expect(page.getByText('Demostración local.')).toBeVisible();
        if (route === '/admin/settings') {
            await expect(page.locator('#access-settings [x-cloak]')).toHaveCount(0);
        } else if (!charts) {
            await expect(page.getByRole('region', { name: /de demostración$/ })).toBeVisible();
        }
        await expect(page.locator('.apexcharts-canvas'), route).toHaveCount(charts);
        const layout = await page.evaluate(() => ({
            overflow: document.documentElement.scrollWidth > innerWidth,
            invalidSvg: [...document.querySelectorAll('.apexcharts-canvas svg *')].some(element =>
                [...element.attributes].some(attribute => /\b(NaN|Infinity)\b/.test(attribute.value))),
        }));
        expect(layout, route).toEqual({ overflow: false, invalidSvg: false });
        expect(errors, route).toEqual([]);
    }
});
