import { randomUUID } from 'node:crypto';
import { expect, test } from '@playwright/test';

test('RF-014 a RF-016 y RF-045 administran categorías y parámetros', async ({ page }) => {
    test.setTimeout(90_000);
    const name = 'Alimentos ' + randomUUID().slice(0, 8);
    const renamed = name + ' frescos';

    await page.goto('/login');
    await page.getByLabel('Usuario').fill('e2e-admin');
    await page.getByLabel('Contraseña').fill('password');
    await page.getByRole('button', { name: 'Entrar' }).click();
    await expect(page).toHaveURL(/\/dashboard$/);

    await page.goto('/admin/categories');
    await page.getByRole('link', { name: 'Nueva categoría' }).click();
    await page.getByLabel('Nombre', { exact: true }).fill(name);
    await page.getByLabel('Agregar imagen').setInputFiles('public/catalog-media/references/polo-algodon.jpg');
    await expect(page.getByRole('img', { name: 'Vista previa de la imagen' })).toBeVisible();
    await page.getByRole('button', { name: 'Guardar categoría' }).click();
    await page.getByRole('link', { name: 'Editar ' + name }).click();
    await expect(page.getByRole('img', { name: 'Imagen actual' })).toBeVisible();
    await page.getByLabel('Nombre', { exact: true }).fill(renamed);
    await page.getByLabel('Cambiar imagen').setInputFiles('public/brand/yape-logo.png');
    await expect(page.getByRole('img', { name: 'Vista previa de la imagen' })).toBeVisible();
    await page.getByRole('button', { name: 'Guardar categoría' }).click();
    await page.getByRole('link', { name: 'Desactivar ' + renamed }).click();
    await page.getByRole('button', { name: 'Desactivar categoría' }).click();
    await expect(page.getByRole('row', { name: new RegExp(renamed) })).toContainText('Inactiva');
    await page.getByRole('link', { name: 'Reactivar ' + renamed }).click();
    await page.getByRole('button', { name: 'Reactivar categoría' }).click();
    await expect(page.getByRole('row', { name: new RegExp(renamed) })).toContainText('Activa');

    await page.goto('/admin/settings');
    const lockDuration = page.getByLabel('Duración del bloqueo (minutos)');
    await lockDuration.fill('7');
    await page.getByRole('button', { name: 'Guardar cambios' }).click();
    await expect(page.getByRole('main').getByRole('status')).toHaveText('Parámetros actualizados.');
    await page.reload();
    await expect(lockDuration).toHaveValue('7');
});
