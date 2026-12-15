import { expect, test, type Page } from '@playwright/test';

async function signIn(page: Page, username: string) {
    await page.goto('/login');
    await page.getByLabel('Usuario').fill(username);
    await page.getByLabel('Contraseña').fill('password');
    await page.getByRole('button', { name: 'Entrar' }).click();
    await expect(page).toHaveURL(/\/dashboard$/);
    await expect(page.getByText('Clientes registrados')).toBeVisible();
}

async function openModule(page: Page, label: string) {
    const navigation = page.locator('nav[aria-label="Navegación principal"]');
    if (await page.evaluate(() => matchMedia('(max-width: 991.98px)').matches)) {
        await page.getByRole('button', { name: 'Menú lateral' }).click();
    }
    await navigation.getByRole('link', { name: label, exact: true }).click();
    await expect(navigation.locator('a[aria-current="page"]')).toHaveAttribute('aria-label', label);
}

test('RNF-004 el administrador navega solo por las funciones disponibles', async ({ page }, testInfo) => {
    test.setTimeout(90_000);
    if (testInfo.project.name === 'tablet') {
        await page.setViewportSize({ width: 390, height: 844 });
    }
    const consoleErrors: string[] = [];
    page.on('pageerror', error => consoleErrors.push(error.message));
    page.on('console', message => {
        if (message.type() === 'error') consoleErrors.push(message.text());
    });

    await signIn(page, 'e2e-admin');
    await expect(page.locator('[data-stock-chart] .apexcharts-canvas')).toBeVisible();
    await expect(page.locator('[data-dashboard-charts] .apexcharts-canvas')).toHaveCount(4);
    await expect(page.getByRole('heading', { name: 'Ventas por categoría (30 días)' })).toBeVisible();
    const revenueDates = page.locator('#revenueChart .apexcharts-xaxis-label');
    await expect(revenueDates.first()).toBeVisible();
    const firstDate = await revenueDates.first().textContent();
    const monthPeriod = page.getByRole('button', { name: 'Últimos 30 días', exact: true });
    await monthPeriod.click();
    await expect(monthPeriod).toHaveAttribute('aria-pressed', 'true');
    await expect(revenueDates.first()).not.toHaveText(firstDate ?? '');
    await expect(page.locator('[data-search-navigation] a')).toHaveCount(14);
    await expect(page.getByRole('button', { name: 'Notificaciones' })).toHaveCount(0);

    const activity = page.getByRole('region', { name: 'Actividad comercial' });
    const activityPeriod = activity.getByLabel('Periodo', { exact: true });
    await activityPeriod.selectOption('30');
    await expect(page).toHaveURL(/\/dashboard\?days=30$/);
    await expect(activity.locator('[data-table-filter-status]')).toHaveText('Resultados actualizados.');
    await activity.getByRole('link', { name: 'Limpiar', exact: true }).click();
    await expect(page).toHaveURL(/\/dashboard$/);
    await expect(activityPeriod).toHaveValue('7');

    const modules = [
        ['Clientes', '/customers'],
        ['Productos', '/products'],
        ['Inventario', '/inventory'],
        ['Ventas', '/sales'],
        ['Pedidos', '/orders'],
        ['Empleados', '/admin/employees'],
        ['Categorías', '/admin/categories'],
        ['Administrar productos', '/admin/products'],
        ['Movimientos de inventario', '/admin/inventory/movements'],
        ['Alertas de stock', '/admin/inventory/alerts'],
        ['Bitácora', '/admin/access-log'],
        ['Parámetros', '/admin/settings'],
        ['Dashboard', '/dashboard'],
    ] as const;

    for (const [name, path] of modules) {
        await openModule(page, name);
        await expect(page).toHaveURL(url => url.pathname === path);
        await expect(page.getByRole('heading', { level: 1, name })).toBeVisible();
        if (path === '/dashboard') {
            await expect(page.locator('[data-stock-chart] .apexcharts-canvas')).toBeVisible();
        }
        if (path !== '/dashboard') {
            await expect(page.locator('.apexcharts-canvas'), path).toHaveCount(0);
        }
        expect(await page.evaluate(() => document.documentElement.scrollWidth > innerWidth), path).toBe(false);
        if (path === '/admin/employees') {
            await expect(page.getByRole('link', { name: 'Nuevo empleado' })).toBeVisible();
        }
    }

    await page.getByRole('link', { name: 'Nuevo cliente' }).click();
    await expect(page).toHaveURL(/\/customers\/create$/);
    await expect(page.getByRole('heading', { level: 1, name: 'Nuevo cliente' })).toBeVisible();
    expect((await page.request.get('/sales')).status()).toBe(200);
    expect((await page.request.get('/admin/reports/daily')).status()).toBe(200);
    expect(consoleErrors).toEqual([]);
});

test('RNF-004 el buscador navega y el tema se conserva entre módulos', async ({ page, browserName }) => {
    await page.setViewportSize({ width: 1280, height: 850 });
    await page.emulateMedia({ colorScheme: 'light' });
    await signIn(page, 'e2e-admin');

    const toggle = page.getByRole('button', { name: 'Menú lateral' });
    await expect(toggle).toHaveAttribute('aria-expanded', 'true');
    await toggle.click();
    await expect(toggle).toHaveAttribute('aria-expanded', 'false');

    await page.getByRole('button', { name: 'Activar tema oscuro' }).click();
    const search = page.getByRole('searchbox', { name: 'Buscar sección' });
    await search.fill('facturacion');
    await expect(page.getByText('No se encontró esa sección.')).toBeVisible();
    await search.fill('bitacora');
    await page.getByRole('navigation', { name: 'Barra principal' }).getByRole('link', { name: /Bitácora/ }).click();
    await expect(page).toHaveURL(/\/admin\/access-log$/);
    await expect(page.locator('html')).toHaveAttribute('data-bs-theme', 'dark');
    await expect(toggle).toHaveAttribute('aria-expanded', 'false');

    if (browserName === 'chromium' && await page.evaluate(() => document.fullscreenEnabled)) {
        const fullscreen = page.getByRole('button', { name: 'Pantalla completa' });
        await expect(fullscreen).toHaveAttribute('data-fullscreen-ready', 'true');
        await fullscreen.click();
        await expect.poll(() => page.evaluate(() => Boolean(document.fullscreenElement))).toBe(true);
        await fullscreen.click();
        await expect.poll(() => page.evaluate(() => Boolean(document.fullscreenElement))).toBe(false);
    }
});

test('RF-005 filtros de bitácora y consulta paginada de empleados', async ({ page }) => {
    test.setTimeout(60_000);
    await signIn(page, 'e2e-admin');
    await openModule(page, 'Empleados');
    const search = page.getByLabel('Buscar por nombre, teléfono, DNI o usuario');
    const status = page.getByLabel('Estado', { exact: true });
    const resultCount = page.locator('[data-table-filter-count]');
    await status.selectOption('active');
    await expect(page).toHaveURL(url => url.searchParams.get('status') === 'active');
    await page.getByRole('link', { name: 'Página 2', exact: true }).click();
    await expect(page).toHaveURL(url => url.searchParams.get('status') === 'active' && url.searchParams.get('page') === '2');
    await expect(resultCount).toHaveText(/16–\d+ de \d+ resultados/);
    await page.goBack();
    await expect(resultCount).toHaveText(/1–15 de \d+ resultados/);
    await page.getByRole('link', { name: 'Página 2', exact: true }).click();
    await expect(page).toHaveURL(/[?&]page=2/);
    await search.fill('e2e-employee');
    await expect(page.getByRole('table')).toContainText('Empleado E2E');
    await expect(resultCount).toHaveText('1–1 de 1 resultados');
    await expect(page).toHaveURL(url => url.searchParams.get('status') === 'active' && !url.searchParams.has('page'));
    await expect(search).toBeFocused();
    await page.getByRole('link', { name: 'Limpiar', exact: true }).click();
    await expect(page).toHaveURL(/\/admin\/employees$/);
    await expect(search).toHaveValue('');
    await expect(status).toHaveValue('');
    await openModule(page, 'Bitácora');
    await page.getByLabel('Resultado', { exact: true }).selectOption('success');
    await expect(page).toHaveURL(url => url.searchParams.get('result') === 'success');
    await expect(page.getByRole('table')).toContainText('e2e-admin');
    await page.getByLabel('Desde', { exact: true }).fill('2000-01-02');
    await expect(page).toHaveURL(url => url.searchParams.get('from') === '2000-01-02');
    const appliedUrl = page.url();
    await page.getByLabel('Hasta', { exact: true }).fill('2000-01-01');
    await expect(page.getByRole('alert')).not.toBeEmpty();
    await expect(page).toHaveURL(appliedUrl);
    await expect(page.getByRole('table')).toContainText('e2e-admin');
    await page.getByRole('link', { name: 'Limpiar', exact: true }).click();
    await expect(page).toHaveURL(/\/admin\/access-log$/);
    await expect(page.getByRole('alert')).toHaveCount(0);
});

test('RF-047 actualiza el reporte mensual, el gráfico y el periodo del PDF', async ({ page }) => {
    await signIn(page, 'e2e-admin');
    await page.goto('/admin/reports/monthly');
    const month = page.getByLabel('Mes', { exact: true });
    const defaultMonth = await month.inputValue();
    const chartLabels = page.locator('[data-activity-chart] .apexcharts-xaxis-label');
    await expect(chartLabels.first()).toBeAttached();
    const oldLabels = await chartLabels.allTextContents();
    await month.evaluate((field: HTMLInputElement) => {
        field.value = '2020-02';
        field.dispatchEvent(new Event('change', { bubbles: true }));
    });
    await expect(page).toHaveURL(/[?&]month=2020-02/);
    const exportMonth = page.locator('form[method="post"] input[name="month"]');
    await expect(exportMonth).toHaveValue('2020-02');
    await expect(page.getByRole('table', { name: 'Actividad por día' })).toContainText('2020-02-29');
    await expect.poll(() => chartLabels.allTextContents()).not.toEqual(oldLabels);
    await page.getByRole('link', { name: 'Limpiar', exact: true }).click();
    await expect(page).toHaveURL(/\/admin\/reports\/monthly$/);
    await expect(exportMonth).toHaveValue(defaultMonth);
    await expect(month).toHaveValue(defaultMonth);
});

test('RF-002 el empleado puede usar clientes y Laravel protege administración', async ({ page }) => {
    await signIn(page, 'e2e-employee');
    await expect(page.locator('[data-search-navigation] a')).toHaveCount(6);
    await openModule(page, 'Clientes');
    await expect(page.getByRole('heading', { level: 1, name: 'Clientes' })).toBeVisible();
    expect((await page.goto('/admin/settings'))?.status()).toBe(403);
    expect((await page.goto('/orders'))?.status()).toBe(200);
    expect((await page.goto('/admin/reports/daily'))?.status()).toBe(403);
});
