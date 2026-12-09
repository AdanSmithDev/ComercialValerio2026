import { randomInt } from 'node:crypto';
import { expect, test } from '@playwright/test';

test('RF-010..013 registra, busca, edita y cambia estado de un cliente', async ({ page }) => {
    test.setTimeout(90_000);
    const dni = String(randomInt(10_000_000, 100_000_000));

    await page.goto('/login');
    await page.getByLabel('Usuario').fill('e2e-employee');
    await page.getByLabel('Contraseña').fill('password');
    await page.getByRole('button', { name: 'Entrar' }).click();
    await expect(page).toHaveURL(/\/dashboard$/);
    await page.goto('/customers');
    await page.getByRole('link', { name: 'Nuevo cliente' }).click();
    await page.getByLabel('Nombres').fill('Lucía');
    await page.getByLabel('Apellidos').fill('Valerio');
    await page.getByLabel('DNI').fill(dni);
    await page.getByLabel('Teléfono (opcional)').fill('300 123 4567');
    await page.getByLabel('Dirección').fill('Calle 10');
    await page.getByRole('button', { name: 'Guardar cliente' }).click();
    await expect(page).toHaveURL(/\/customers$/);
    await expect(page.getByRole('table')).toContainText(dni);

    await page.getByLabel('Buscar por nombre, teléfono o DNI').fill(dni);
    await page.getByRole('button', { name: 'Filtrar' }).click();
    const row = page.getByRole('row', { name: new RegExp(dni) });
    await expect(row).toContainText('Lucía Valerio');
    await expect(row).toContainText('3001234567');
    await row.getByRole('link', { name: 'Editar' }).click();
    await page.getByLabel('Dirección').fill('Calle 20');
    await page.getByRole('button', { name: 'Guardar cliente' }).click();
    await expect(page.getByRole('row', { name: new RegExp(dni) })).toContainText('Calle 20');

    await page.getByRole('row', { name: new RegExp(dni) }).getByRole('link', { name: 'Desactivar' }).click();
    await expect(page.getByText('Su información y su historial se conservarán.')).toBeVisible();
    await page.getByRole('button', { name: 'Confirmar desactivación' }).click();
    await expect(page.getByRole('row', { name: new RegExp(dni) })).toContainText('Inactivo');
    await page.getByRole('row', { name: new RegExp(dni) }).getByRole('link', { name: 'Reactivar' }).click();
    await page.getByRole('button', { name: 'Confirmar reactivación' }).click();
    await expect(page.getByRole('row', { name: new RegExp(dni) })).toContainText('Activo');

    await page.goto('/customers/create');
    await page.getByLabel('Nombres').fill('Otra');
    await page.getByLabel('Apellidos').fill('Persona');
    await page.getByLabel('DNI').fill(dni);
    await page.getByLabel('Dirección').fill('Calle 30');
    await page.getByRole('button', { name: 'Guardar cliente' }).click();
    await expect(page.getByText('Revise los campos marcados antes de guardar.')).toBeVisible();
    await expect(page.getByLabel('DNI')).toBeFocused();
});
