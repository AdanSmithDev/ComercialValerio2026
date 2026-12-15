import { randomUUID } from 'node:crypto';
import { expect, test } from '@playwright/test';

test('RF-018, RF-023 y RF-024 registran tallas, filtran en vivo y muestran el detalle', async ({ page }, testInfo) => {
    test.setTimeout(90_000);
    if (testInfo.project.name === 'tablet') {
        await page.setViewportSize({ width: 390, height: 844 });
    }
    const suffix = randomUUID().slice(0, 8);
    const category = 'Vestimenta ' + suffix;
    const name = 'Pólo ' + suffix;

    await page.goto('/login');
    await page.getByLabel('Usuario').fill('e2e-admin');
    await page.getByLabel('Contraseña').fill('password');
    await page.getByRole('button', { name: 'Entrar' }).click();
    await expect(page).toHaveURL(/\/dashboard$/);

    await page.goto('/admin/categories/create');
    await page.getByLabel('Nombre', { exact: true }).fill(category);
    await page.getByRole('button', { name: 'Guardar categoría' }).click();
    await page.getByRole('main').getByRole('link', { name: 'Administrar productos', exact: true }).click();
    await page.getByRole('link', { name: 'Nuevo producto' }).click();
    await page.getByRole('link', { name: 'Vestimenta', exact: true }).click();
    await page.getByLabel('Nombre', { exact: true }).fill(name);
    await page.getByLabel('Categoría', { exact: true }).selectOption({ label: category });
    await page.getByLabel('Precio estándar').fill('12.50');
    await page.getByLabel('Agregar imagen').setInputFiles('public/catalog-media/references/polo-algodon.jpg');
    await expect(page.getByRole('img', { name: 'Vista previa de la imagen' })).toBeVisible();
    await page.getByLabel('Talla', { exact: true }).fill('M');
    await page.getByLabel('Stock de la talla').fill('3');
    await page.getByRole('button', { name: 'Agregar talla' }).click();
    await page.getByLabel('Talla', { exact: true }).nth(1).fill('L');
    await page.getByLabel('Stock de la talla').nth(1).fill('2');
    await page.getByRole('button', { name: 'Guardar producto' }).click();
    await expect(page.getByRole('heading', { level: 1, name })).toBeVisible();
    const details = page.getByRole('region', { name: 'Ficha del producto' });
    await expect(details).toContainText('5 unidades');
    const photo = details.getByRole('img', { name });
    await expect.poll(() => photo.evaluate((image: HTMLImageElement) => image.naturalWidth)).toBeGreaterThan(0);
    const firstImage = await photo.getAttribute('src');
    const actions = details.getByRole('group', { name: 'Acciones del producto' });
    await expect(actions.getByRole('link')).toHaveText(['Editar producto', 'Desactivar producto', 'Eliminar producto']);
    await expect(page.getByRole('table', { name: 'Tallas' })).toContainText('M');

    await actions.getByRole('link', { name: 'Editar producto' }).click();
    await expect(page.getByRole('img', { name: 'Imagen actual' })).toBeVisible();
    await page.getByLabel('Cambiar imagen').setInputFiles('public/catalog-media/references/polo-trabajo.jpg');
    await expect(page.getByRole('img', { name: 'Vista previa de la imagen' })).toBeVisible();
    await page.getByRole('button', { name: 'Guardar producto' }).click();
    await expect(photo).toBeVisible();
    await expect(photo).not.toHaveAttribute('src', firstImage ?? '');
    await expect.poll(() => photo.evaluate((image: HTMLImageElement) => image.naturalWidth)).toBeGreaterThan(0);

    await page.goto('/products');
    await page.getByLabel('Categoría', { exact: true }).selectOption({ label: category });
    await page.getByLabel('Modalidad', { exact: true }).selectOption({ label: 'Vestimenta' });
    await page.getByLabel('Buscar producto').fill('no existe ' + suffix);
    await expect(page.getByText('No se encontraron productos con estos filtros.')).toBeVisible();
    await page.getByLabel('Buscar producto').fill('POLO ' + suffix);
    await page.getByRole('link', { name: 'Ver detalle de ' + name }).click();
    await expect(page.getByRole('heading', { level: 1, name })).toBeVisible();
    expect(await page.evaluate(() => document.documentElement.scrollWidth > innerWidth)).toBe(false);
});
