import { expect, test, type Page } from '@playwright/test';

async function signIn(page: Page, dashboardPath = '/dashboard') {
    await page.goto(dashboardPath === '/dashboard' ? '/login' : dashboardPath);
    await page.getByLabel('Usuario').fill('e2e-admin');
    await page.getByLabel('Contraseña').fill('password');
    await page.getByRole('button', { name: 'Entrar' }).click();
    await expect(page).toHaveURL(url => url.pathname + url.search === dashboardPath);
    if (dashboardPath === '/dashboard') {
        await expect(page.getByText('Clientes registrados')).toBeVisible();
        await expect(page.locator('[data-stock-chart] .apexcharts-canvas')).toBeVisible();
    }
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
    const detailLink = table.getByRole('button', { name: 'Ver detalle de VT-002' });
    await detailLink.click();
    const dialog = page.getByRole('dialog', { name: 'Detalle de demostración' });
    await expect(dialog.getByText('VT-002').first()).toBeVisible();
    await dialog.getByRole('button', { name: 'Cerrar', exact: true }).last().click();
    await expect(dialog).toBeHidden();
    await expect(detailLink).toBeFocused();
    await page.getByRole('searchbox', { name: 'Buscar venta o cliente' }).fill('VT-999');
    await expect(table.getByText('Sin coincidencias en los datos de prueba.')).toBeVisible();
    await page.getByRole('button', { name: 'Limpiar', exact: true }).click();
    await expect(table.getByText('VT-001')).toBeVisible();
});

test('RNF-004 usa la cuadrícula de Metis y conserva los límites de la demostración', async ({ page }) => {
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
    await page.getByRole('button', { name: 'Detalle de Aceite vegetal', exact: true }).click();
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

    expect((await page.goto('/sales'))?.status()).toBe(200);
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
    await signIn(page, '/dashboard?metis_demo=1');
    for (const [route, charts] of [
        ['/dashboard', 4], ['/customers', 0], ['/products', 2], ['/inventory', 2],
        ['/sales', 2], ['/orders', 2], ['/admin/employees', 2], ['/admin/categories', 0],
        ['/admin/products', 2], ['/admin/inventory/movements', 0], ['/admin/access-log', 0],
        ['/admin/reports/daily', 4], ['/admin/reports/monthly', 4], ['/admin/reports/rotation', 4],
        ['/admin/settings', 0],
    ] as const) {
        if (route !== '/dashboard') await page.goto(route + '?metis_demo=1');
        await expect(page.getByText('Demostración local.')).toBeVisible();
        if (route === '/admin/settings') {
            await expect(page.locator('#access-settings [x-cloak]')).toHaveCount(0);
        } else if (!charts) {
            await expect(page.getByRole('region', { name: /de demostración$/ })).toBeVisible();
        }
        await expect(page.locator('.apexcharts-canvas'), route).toHaveCount(charts);
        if (route === '/dashboard') {
            const categories = page.locator('#salesByCategoryChart').getByRole('listitem');
            await expect(categories).toHaveCount(5);
            await expect(categories.first()).toHaveText(/Utensilios\s*S\/\s*460\.00/);
            await expect(categories.last()).toHaveText(/Bebidas\s*S\/\s*108\.00/);
        }
        const layout = await page.evaluate(() => ({
            overflow: document.documentElement.scrollWidth > innerWidth,
            invalidSvg: [...document.querySelectorAll('.apexcharts-canvas svg *')].some(element =>
                [...element.attributes].some(attribute => /\b(NaN|Infinity)\b/.test(attribute.value))),
        }));
        expect(layout, route).toEqual({ overflow: false, invalidSvg: false });
        expect(errors, route).toEqual([]);
    }
});
