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
    await expect(page.getByRole('heading', { name: 'Venta', exact: true })).toBeVisible();
    await expect(page.getByText('Aún no hay productos')).toBeVisible();
    const customerPicker = page.getByRole('button', { name: /Seleccionar cliente/ });
    await expect(customerPicker).toContainText('Cliente genérico');

    const products = page.getByRole('region', { name: 'Catálogo de productos', exact: true });
    await products.getByRole('button', { name: 'Tarjetas', exact: true }).click();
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
    await size.getByRole('button', { name: 'Agregar a la venta' }).click();
    const cart = page.getByRole('region', { name: 'Detalle de venta', exact: true });
    await expect(cart.getByText(/Talla M · S\//)).toBeVisible();

    await products.getByRole('button', { name: /^Quinua/ }).click();
    const packaging = page.getByRole('dialog', { name: 'Elige una presentación' });
    await packaging.getByLabel('Variante').selectOption(await packaging.getByRole('option', { name: /0,5 kg ·/ }).getAttribute('value') ?? '');
    await packaging.getByRole('button', { name: 'Agregar a la venta' }).click();
    await expect(cart.getByText(/0,5 kg · S\//)).toBeVisible();
    await expect(page.locator('.pos-grand-total')).toContainText(/40\.10/);

    await customerPicker.click();
    await page.getByRole('combobox', { name: 'Nombre, DNI o teléfono' }).fill('99184001');
    await page.getByRole('option', { name: /Rosa \[Prueba\] Mendoza/ }).click();
    await page.getByRole('button', { name: 'Efectivo', exact: true }).click();
    await page.getByRole('button', { name: 'Yape', exact: true }).click();
    await page.getByLabel('Importe en Efectivo').fill('10');
    await expect(page.getByText(/Por asignar.*30\.10/)).toBeVisible();
    await page.getByLabel('Importe en Yape').fill('30.10');
    await expect(page.getByText('Importes asignados al total')).toBeVisible();

    await page.getByRole('button', { name: 'Revisar venta', exact: true }).click();
    const review = page.getByRole('dialog', { name: 'Revisar venta' });
    await expect(review.getByText('Rosa [Prueba] Mendoza')).toBeVisible();
    await expect(review.getByRole('button', { name: 'Finalizar venta' })).toBeDisabled();
    await page.keyboard.press('Escape');
    await expect(review).toBeHidden();

    await page.getByRole('button', { name: 'Suspender venta' }).click();
    await expect(page.getByText('Aún no hay productos')).toBeVisible();
    await page.getByRole('button', { name: 'Recuperar venta' }).click();
    await expect(customerPicker).toContainText('Rosa [Prueba] Mendoza');
    await expect(page.getByLabel('Importe en Yape')).toHaveValue(/^30\.10?$/);
    await page.getByRole('button', { name: /^Quitar Quinua/ }).click();
    await expect(page.locator('.pos-grand-total')).toContainText(/32\.10/);
    await page.getByRole('button', { name: 'Descartar venta', exact: true }).click();
    const discard = page.getByRole('dialog', { name: '¿Descartar la venta?' });
    await expect(discard.getByRole('button', { name: 'Seguir editando' })).toBeFocused();
    await discard.getByRole('button', { name: 'Descartar venta' }).click();
    await expect(page.getByText('Aún no hay productos')).toBeVisible();

    await products.getByRole('button', { name: /^Arroz de 1 kg/ }).click();
    await page.reload();
    await expect(page.getByText('Aún no hay productos')).toBeVisible();
    expect(errors).toEqual([]);
});

test('RNF-004 adapta el desplazamiento al ancho y conserva el modo muestra', async ({ page }) => {
    await signIn(page, 'e2e-employee');
    expect((await page.request.get('/sales/create')).status()).toBe(200);
    expect((await page.request.post('/sales/create?metis_demo=1')).status()).toBe(405);

    await page.setViewportSize({ width: 1280, height: 570 });
    await page.goto('/sales/create?metis_demo=1');
    await expect(page.getByRole('heading', { name: 'Venta', exact: true })).toBeVisible();
    await expect(page.locator('.pos-product-row').first()).toBeVisible();
    const draftHeading = page.locator('.pos-checkout-heading');
    await expect(draftHeading).toContainText('0 artículos');
    expect(await draftHeading.evaluate(header => {
        const bounds = header.getBoundingClientRect();
        const text = header.querySelector('h2')!.parentElement!.getBoundingClientRect();
        return text.top >= bounds.top && text.bottom <= bounds.bottom;
    })).toBe(true);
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
    await page.getByRole('link', { name: 'Ver venta' }).click();
    await expect(page).toHaveURL(/#pos-checkout-title$/);
    await expect(page.getByRole('heading', { name: 'Venta en curso' })).toBeInViewport();
    expect(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth)).toBe(true);
    const theme = await page.locator('html').getAttribute('data-bs-theme');
    await page.getByRole('button', { name: /Activar tema (oscuro|claro)/ }).click();
    await expect(page.locator('html')).toHaveAttribute('data-bs-theme', theme === 'light' ? 'dark' : 'light');
});

test('RF-030 RF-048 RF-033 cobra una venta operativa y la cancela desde el detalle', async ({ page }) => {
    await signIn(page, 'e2e-employee');
    await page.getByRole('link', { name: 'Caja', exact: true }).click();
    await page.getByRole('region', { name: 'Catálogo de productos', exact: true }).getByRole('button', { name: /Arroz de 1 kg/ }).click();
    await page.getByRole('button', { name: 'Efectivo', exact: true }).click();
    await page.getByRole('button', { name: 'Revisar venta', exact: true }).click();
    await page.getByRole('button', { name: 'Finalizar venta', exact: true }).click();
    await expect(page).toHaveURL(/\/sales\/\d+$/);
    await expect(page.getByRole('heading', { name: /Venta #\d+/ })).toBeVisible();
    await expect(page.getByText('Efectivo', { exact: true })).toBeVisible();
    const saleUrl = page.url();
    await expect(page.getByRole('group', { name: 'Comprobante de la venta' }).getByRole('link', { name: 'Comprobante PDF' })).toBeVisible();
    await page.goto('/dashboard');
    await expect(page.locator('#salesByCategoryChart').getByRole('listitem').filter({ hasText: '[Prueba] Abarrotes' })).toContainText('S/');
    await page.goto(saleUrl);
    await page.getByRole('link', { name: 'Cancelar venta', exact: true }).click();
    await page.getByLabel('Motivo de cancelación').fill('Comprobación E2E');
    await page.getByRole('button', { name: 'Confirmar cancelación' }).click();
    await expect(page.getByRole('main').getByRole('status')).toContainText('Stock devuelto.');
    await expect(page.getByRole('link', { name: 'Cancelar venta' })).toHaveCount(0);
});

test('RNF-004 sincroniza categorías, busca códigos y clientes y recuerda la vista del catálogo', async ({ page }) => {
    await signIn(page);
    await page.goto('/sales/create?metis_demo=1');
    const catalog = page.getByRole('region', { name: 'Catálogo de productos', exact: true });
    const list = catalog.getByRole('button', { name: 'Lista', exact: true });
    const cards = catalog.getByRole('button', { name: 'Tarjetas', exact: true });
    await expect(list).toHaveAttribute('aria-pressed', 'true');
    await expect(page.locator('.admin-sidebar')).toBeHidden();
    const rice = catalog.locator('.pos-product-row').filter({ has: page.getByRole('button', { name: 'Agregar Arroz de 1 kg' }) });
    const code = (await rice.getByText(/^Código #/).innerText()).replace('Código ', '');
    const search = page.getByRole('searchbox', { name: 'Buscar producto' });
    await search.fill(code);
    await expect(catalog.locator('.pos-product-row')).toHaveCount(1);
    await expect(rice).toBeVisible();
    await search.clear();

    const categoryPicker = page.getByRole('button', { name: /Buscar categoría/ });
    await categoryPicker.click();
    const categorySearch = page.getByRole('combobox', { name: 'Nombre de la categoría' });
    await expect(categorySearch).toBeFocused();
    await categorySearch.fill('vesti');
    await categorySearch.press('Enter');
    await expect(categoryPicker).toBeFocused();
    await expect(categoryPicker).toContainText('Vestimenta');
    await expect(page.getByRole('button', { name: 'Vestimenta 1 producto', exact: true })).toHaveAttribute('aria-pressed', 'true');
    await expect(catalog.getByRole('button', { name: 'Agregar Polo de algodón' })).toBeVisible();
    await expect(rice).toHaveCount(0);
    await page.getByRole('button', { name: /Todas.*productos/ }).click();
    await expect(categoryPicker).toContainText('Todas');

    await cards.click();
    await page.reload();
    await expect(cards).toHaveAttribute('aria-pressed', 'true');
    await expect(catalog.getByRole('button', { name: /^Arroz de 1 kg/ })).toBeVisible();
    await list.click();
    await expect(rice).toBeVisible();

    const customerPicker = page.getByRole('button', { name: /Seleccionar cliente/ });
    await customerPicker.click();
    const customerSearch = page.getByRole('combobox', { name: 'Nombre, DNI o teléfono' });
    await customerSearch.fill('Mendoza');
    const rosa = page.getByRole('option', { name: /Rosa \[Prueba\] Mendoza/ });
    await expect(rosa).toBeVisible();
    await customerSearch.fill('987 654-321');
    await expect(rosa).toBeVisible();
    await expect(page.getByRole('listbox', { name: 'Seleccionar cliente' }).getByRole('option')).toHaveCount(1);
    await rosa.click();
    await expect(customerPicker).toContainText('Rosa [Prueba] Mendoza');
    await customerPicker.click();
    await page.getByRole('option', { name: 'Cliente genérico', exact: true }).click();
    await expect(customerPicker).toContainText('Cliente genérico');
    await expect(page.getByRole('button', { name: 'Transferencia', exact: true }).locator('.pos-payment-label')).toHaveCSS('white-space', 'nowrap');
});
