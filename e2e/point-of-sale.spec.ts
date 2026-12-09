import { expect, test, type Page } from '@playwright/test';

async function signIn(page: Page, user = 'e2e-admin') {
    await page.goto('/login');
    await page.getByLabel('Usuario').fill(user);
    await page.getByLabel('Contraseña').fill('password');
    await page.getByRole('button', { name: 'Entrar' }).click();
    await expect(page).toHaveURL(/\/dashboard$/);
    await expect(page.locator('[data-stock-chart] .apexcharts-canvas')).toBeVisible();
}

test('RNF-004 prepara un borrador con cliente, tallas, presentaciones y pagos de prueba', async ({ page }) => {
    test.setTimeout(60_000);
    const errors: string[] = [];
    page.on('pageerror', error => errors.push(error.message));

    await signIn(page);
    await page.goto('/sales?metis_demo=1');
    await page.getByRole('link', { name: 'Nueva venta' }).click();
    await expect(page).toHaveURL(/\/sales\/create\?metis_demo=1$/);
    await expect(page.getByRole('heading', { name: 'Punto de venta' })).toBeVisible();
    await expect(page.getByText('El carrito está vacío')).toBeVisible();
    await expect(page.getByLabel('Cliente', { exact: true }).locator('option:checked')).toHaveText('Cliente genérico');

    const products = page.getByRole('region', { name: 'Productos', exact: true });
    await page.getByRole('button', { name: /Abarrotes.*productos/ }).click();
    await expect(products.getByRole('button', { name: /^Polo de algodón/ })).toHaveCount(0);
    await page.getByRole('button', { name: /Todas.*productos/ }).click();
    await page.getByLabel('Buscar producto').fill('azucar');
    await expect(products.getByRole('button', { name: /^Azúcar rubia/ })).toBeVisible();
    await expect(products.getByRole('button', { name: /^Aceite/ })).toHaveCount(0);
    await page.getByLabel('Modalidad de producto').selectOption('Clothing');
    await expect(page.getByText('Los filtros actuales no encuentran productos.')).toBeVisible();
    await page.getByRole('button', { name: 'Limpiar filtros' }).click();

    await products.getByRole('button', { name: /^Arroz de 1 kg/ }).click();
    const riceQuantity = page.getByRole('spinbutton', { name: /^Cantidad de Arroz de 1 kg/ });
    await page.getByRole('button', { name: 'Aumentar cantidad de Arroz de 1 kg' }).click();
    await expect(riceQuantity).toHaveValue('2');
    await riceQuantity.fill('999');
    await riceQuantity.press('Tab');
    await expect(riceQuantity).toHaveValue('2');
    await expect(page.getByText('Ingresa una cantidad entera dentro del stock disponible.')).toHaveCount(1);

    await products.getByRole('button', { name: /^Polo de algodón/ }).click();
    const size = page.getByRole('dialog', { name: 'Elige una talla' });
    await expect(size.getByLabel('Variante')).toBeFocused();
    await size.getByLabel('Variante').selectOption(await size.getByRole('option', { name: /Talla M ·/ }).getAttribute('value') ?? '');
    await size.getByRole('button', { name: 'Agregar al borrador' }).click();
    const cart = page.getByRole('region', { name: 'Carrito', exact: true });
    await expect(cart.getByText(/Talla M · S\//)).toBeVisible();

    await products.getByRole('button', { name: /^Quinua/ }).click();
    const packaging = page.getByRole('dialog', { name: 'Elige una presentación' });
    await packaging.getByLabel('Variante').selectOption(await packaging.getByRole('option', { name: /0\.5 kg ·/ }).getAttribute('value') ?? '');
    await packaging.getByRole('button', { name: 'Agregar al borrador' }).click();
    await expect(cart.getByText(/0\.5 kg · S\//)).toBeVisible();
    await expect(page.locator('.pos-grand-total')).toContainText(/40\.10/);

    await page.getByLabel('Cliente', { exact: true }).selectOption({ label: 'Rosa [Prueba] Mendoza' });
    await page.getByRole('button', { name: 'Efectivo', exact: true }).click();
    await page.getByRole('button', { name: 'Yape', exact: true }).click();
    await page.getByLabel('Importe en Efectivo').fill('10');
    await expect(page.getByText(/Por asignar.*30\.10/)).toBeVisible();
    await page.getByLabel('Importe en Yape').fill('30.10');
    await expect(page.getByText('Importes asignados al total')).toBeVisible();

    await page.getByRole('button', { name: 'Revisar', exact: true }).click();
    const review = page.getByRole('dialog', { name: 'Revisar borrador' });
    await expect(review.getByText('Rosa [Prueba] Mendoza')).toBeVisible();
    await expect(review.getByRole('button', { name: 'Finalizar venta' })).toBeDisabled();
    await page.keyboard.press('Escape');
    await expect(review).toBeHidden();

    await page.getByRole('button', { name: 'Suspender' }).click();
    await expect(page.getByText('El carrito está vacío')).toBeVisible();
    await page.getByRole('button', { name: 'Recuperar borrador' }).click();
    await expect(page.getByLabel('Importe en Yape')).toHaveValue(/^30\.10?$/);
    await page.getByRole('button', { name: /^Quitar Quinua/ }).click();
    await expect(page.locator('.pos-grand-total')).toContainText(/32\.10/);
    await page.getByRole('button', { name: 'Descartar', exact: true }).click();
    const discard = page.getByRole('dialog', { name: '¿Descartar el borrador?' });
    await expect(discard.getByRole('button', { name: 'Seguir editando' })).toBeFocused();
    await discard.getByRole('button', { name: 'Descartar borrador' }).click();
    await expect(page.getByText('El carrito está vacío')).toBeVisible();

    await products.getByRole('button', { name: /^Arroz de 1 kg/ }).click();
    await page.reload();
    await expect(page.getByText('El carrito está vacío')).toBeVisible();
    expect(errors).toEqual([]);
});

test('RNF-004 mantiene el POS aislado y adapta el desplazamiento al ancho', async ({ page }) => {
    await signIn(page, 'e2e-employee');
    expect((await page.request.get('/sales/create')).status()).toBe(404);
    expect((await page.request.post('/sales/create?metis_demo=1')).status()).toBe(405);

    await page.setViewportSize({ width: 1280, height: 570 });
    await page.goto('/sales/create?metis_demo=1');
    await expect(page.getByRole('heading', { name: 'Punto de venta' })).toBeVisible();
    await expect(page.locator('.pos-product').first()).toBeVisible();
    const panelScroll = await page.evaluate(() => {
        const catalog = document.querySelector<HTMLElement>('.pos-catalog')!;
        const checkout = document.querySelector<HTMLElement>('.pos-checkout-body')!;
        catalog.scrollTop = 90;
        const catalogChanged = catalog.scrollTop > 0 && checkout.scrollTop === 0;
        checkout.scrollTop = 60;
        return [catalogChanged, checkout.scrollTop > 0 && catalog.scrollTop === 90];
    });
    expect(panelScroll).toEqual([true, true]);

    await page.setViewportSize({ width: 390, height: 844 });
    await page.getByRole('link', { name: 'Ver borrador' }).click();
    await expect(page).toHaveURL(/#pos-checkout-title$/);
    await expect(page.getByRole('heading', { name: 'Borrador de venta' })).toBeInViewport();
    expect(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth)).toBe(true);
    const theme = await page.locator('html').getAttribute('data-bs-theme');
    await page.getByRole('button', { name: /Activar tema (oscuro|claro)/ }).click();
    await expect(page.locator('html')).toHaveAttribute('data-bs-theme', theme === 'light' ? 'dark' : 'light');
});
